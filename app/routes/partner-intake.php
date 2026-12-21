<?php
declare(strict_types=1);

use Broken\Core\{Auth, Locale, Logger, Request, Response, Security, ValidationException, View};
use Broken\Services\PartnerService;

// Native HTML flow shares the existing service and review queue with the JSON API.
$partnerApplication = static function (Request $request): Response {
    $en = Locale::current() === 'en';
    $copy = static fn(string $uk, string $enText): string => $en ? $enText : $uk;
    $signedIn = Auth::check();
    $values = [];
    $errors = [];
    $status = 200;
    $_SESSION['partner_form_token'] ??= bin2hex(random_bytes(24));

    if ($request->method() === 'POST') {
        if (!$signedIn) {
            return Response::redirect(path_url('/login') . '?next=' . rawurlencode('/partners/application'), 303);
        }
        foreach (['name', 'contact', 'project_name', 'links', 'audience_size', 'description', '_token', '_submission', 'website'] as $field) {
            $input = $request->input($field, '');
            $values[$field] = trim(is_scalar($input) ? (string) $input : '');
        }
        $freshForm = hash_equals((string) $_SESSION['partner_form_token'], $values['_submission']);
        if (!Security::verifyCsrf($values['_token']) || !$freshForm || $values['website'] !== '') {
            $errors['form'] = $copy('Сеанс форми змінився. Перевір дані та спробуй надіслати ще раз.', 'This form session has changed. Review your details and submit again.');
            $status = 419;
        } else {
            $limits = ['name' => [2, 120], 'contact' => [3, 190], 'project_name' => [2, 160], 'description' => [20, 5000], 'links' => [0, 2000], 'audience_size' => [0, 60]];
            foreach ($limits as $field => [$minimum, $maximum]) {
                $length = mb_strlen($values[$field], 'UTF-8');
                if ($length < $minimum || $length > $maximum) {
                    $errors[$field] = $minimum > 0
                        ? $copy("Введи від {$minimum} до {$maximum} символів.", "Enter {$minimum}–{$maximum} characters.")
                        : $copy("Не більше {$maximum} символів.", "Use at most {$maximum} characters.");
                }
            }
            if ($errors !== []) {
                $status = 422;
            } elseif (!Security::rateLimit('partner-apply', 3, 3600)) {
                $errors['form'] = $copy('Забагато заявок за короткий час. Спробуй пізніше або напиши команді.', 'Too many applications in a short time. Try later or contact the team.');
                $status = 429;
            } else {
                try {
                    $application = PartnerService::submitApplication($values, (int) Auth::user()['id'], $request->ip());
                    $_SESSION['partner_received'] = [
                        'id' => (int) $application['id'],
                        'user_id' => (int) Auth::user()['id'],
                        'project_name' => (string) $application['project_name'],
                    ];
                    unset($_SESSION['partner_form_token']);
                    return Response::redirect(path_url('/partners/received'), 303);
                } catch (ValidationException $exception) {
                    foreach ($exception->errors as $message) {
                        $field = explode(':', $message, 2)[0];
                        $errors[array_key_exists($field, $limits) ? $field : 'form'] = $copy('Перевір це поле та спробуй ще раз.', 'Check this field and try again.');
                    }
                    $status = 422;
                } catch (Throwable $exception) {
                    Logger::error('partners.native_application', ['type' => $exception::class]);
                    $errors['form'] = $copy('Не вдалося зберегти заявку. Твої дані залишилися у формі. Спробуй пізніше або напиши команді.', 'We could not save your application. Your entries remain in the form. Try later or contact the team.');
                    $status = 503;
                }
            }
        }
    }
    $html = View::render('partner-application', [
        'title' => $copy('Заявка на партнерство з KRAI', 'Apply for a KRAI partnership'),
        'description' => $copy('Розкажи команді KRAI про спільноту, проєкт і бажаний формат співпраці.', 'Tell the KRAI team about your community, project and proposed collaboration.'),
        'canonicalPath' => '/partners/application', 'pageSlug' => 'partner-application', 'indexable' => false,
        'signedIn' => $signedIn, 'formValues' => $values, 'formErrors' => $errors,
        'submissionToken' => (string) $_SESSION['partner_form_token'],
    ]);
    return Response::raw($html, $status, ['Content-Type' => 'text/html; charset=UTF-8', 'Cache-Control' => 'no-store']);
};
$router->get('/partners/application', $partnerApplication);
$router->post('/partners/application', $partnerApplication);
$router->get('/partners/received', static function (): Response {
    if (!Auth::check()) {
        return Response::redirect(path_url('/login') . '?next=' . rawurlencode('/partners/application'));
    }
    $receipt = $_SESSION['partner_received'] ?? null;
    if (!is_array($receipt) || (int) ($receipt['user_id'] ?? 0) !== (int) Auth::user()['id']) {
        return Response::redirect(path_url('/partners/application'));
    }
    $en = Locale::current() === 'en';
    return Response::raw(View::render('partner-received', [
        'title' => $en ? 'Partnership application received | KRAI' : 'Заявку на партнерство збережено | KRAI',
        'description' => $en ? 'Your private application has been saved in the KRAI team review queue.' : 'Твою приватну заявку збережено в черзі розгляду команди KRAI.',
        'canonicalPath' => '/partners/received', 'pageSlug' => 'partner-received', 'indexable' => false,
        'receipt' => $receipt,
    ]), 200, ['Content-Type' => 'text/html; charset=UTF-8', 'Cache-Control' => 'no-store']);
});
