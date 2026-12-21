<?php

declare(strict_types=1);
declare(strict_types=1);

use Broken\Core\Auth;
use Broken\Core\AdminStore;
use Broken\Core\Config;
use Broken\Core\Database;
use Broken\Core\DiscordOAuth;
use Broken\Core\Locale;
use Broken\Core\Logger;
use Broken\Core\Mailer;
use Broken\Core\MonitoringService;
use Broken\Core\NetworkData;
use Broken\Core\Request;
use Broken\Core\Response;
use Broken\Core\Router;
use Broken\Core\Security;
use Broken\Core\SteamOpenID;
use Broken\Core\TicketIntegration;
use Broken\Core\View;

$authCopy = static fn (string $uk, string $en): string => Locale::current() === 'en' ? $en : $uk;

$authErrorMessage = static function (Throwable $exception) use ($authCopy): string {
    return match ($exception->getMessage()) {
        'auth_invalid' => $authCopy('Невірний email або пароль.', 'Incorrect email or password.'),
        'auth_email_unverified' => $authCopy('Спочатку підтверди email. Перевір вхідні листи.', 'Confirm your email first. Check your inbox.'),
        'auth_banned' => $authCopy('Акаунт заблоковано адміністрацією. Якщо це помилка — напиши на support@krai.network.', 'Your account has been blocked. If this is a mistake, contact support@krai.network.'),
        'auth_invalid_fields' => $authCopy('Перевір email, нікнейм та заповнені поля.', 'Check your email, nickname and the completed fields.'),
        'auth_password_length' => $authCopy('Пароль має містити від 8 до 200 символів.', 'Your password must contain 8 to 200 characters.'),
        'auth_password_mismatch' => $authCopy('Паролі не збігаються.', 'The passwords do not match.'),
        'auth_email_exists' => $authCopy('Акаунт із таким email уже існує.', 'An account with this email already exists.'),
        'auth_token_invalid' => $authCopy('Посилання недійсне або вже прострочене.', 'This link is invalid or has expired.'),
        default => $authCopy('Сервіс авторизації тимчасово недоступний. Спробуй пізніше.', 'Sign-in is temporarily unavailable. Try again later.'),
    };
};

$authRedirect = static function (string $path, string $next): Response {
    $query = $next !== '/profile' ? '?next=' . rawurlencode($next) : '';
    return Response::redirect(path_url($path) . $query);
};

$router->get('/login', static function (Request $request): Response {
        return Response::html(View::render('auth', ['title' => t('pages.login.title'), 'description' => t('pages.login.description'), 'canonicalPath' => '/login', 'pageSlug' => 'login', 'authMode' => 'login', 'authNext' => safe_next_path($request->string('next')), 'indexable' => false]));
});

$router->get('/register', static function (Request $request): Response {
    return Response::html(View::render('auth', ['title' => t('pages.register.title'), 'description' => t('pages.register.description'), 'canonicalPath' => '/register', 'pageSlug' => 'register', 'authMode' => 'register', 'authNext' => safe_next_path($request->string('next')), 'indexable' => false]));
});

$router->get('/forgot-password', static function (Request $request) use ($authCopy): Response {
    return Response::html(View::render('auth', ['title' => $authCopy('Відновлення пароля', 'Password recovery'), 'description' => $authCopy('Підготуймо відновлення доступу до KRAI NETWORK.', 'Recover access to your KRAI NETWORK account.'), 'canonicalPath' => '/forgot-password', 'pageSlug' => 'forgot-password', 'authMode' => 'forgot', 'authNext' => safe_next_path($request->string('next')), 'indexable' => false]));
});

$router->post('/login', static function (Request $request) use ($authErrorMessage, $authRedirect, $authCopy): Response {
    $next = safe_next_path($request->string('next'));
    if (!Security::verifyCsrf($request->string('_token'))) {
        flash('error', (string) t('forms.invalid', 'Перевір заповнені поля.'));
        return $authRedirect('/login', $next);
    }
    if (!Security::rateLimit('auth-login', 5, 300)) {
        flash('info', $authCopy('Спроб забагато. Спробуй ще раз трохи пізніше.', 'Too many attempts. Try again a little later.'));
        return $authRedirect('/login', $next);
    }
    try {
        Auth::loginWithEmail($request->string('email'), (string) $request->input('password', ''), (bool) $request->input('remember', false));
        flash('success', $authCopy('Вхід виконано.', 'You are signed in.'));
        return Response::redirect(path_url($next));
    } catch (Throwable $exception) {
        Logger::error('auth.login', ['message' => $exception->getMessage()]);
        flash('error', $authErrorMessage($exception));
        return $authRedirect('/login', $next);
    }
});

$router->post('/register', static function (Request $request) use ($authErrorMessage, $authRedirect, $authCopy): Response {
    $next = safe_next_path($request->string('next'));
    if (!Security::verifyCsrf($request->string('_token'))) {
        flash('error', (string) t('forms.invalid', 'Перевір заповнені поля.'));
        return $authRedirect('/register', $next);
    }
    if (!(bool) (((array) AdminStore::json('cms.settings', []))['registration_enabled'] ?? true)) {
        flash('info', $authCopy('Реєстрацію тимчасово вимкнено. Приєднуйся до нас у Discord.', 'Registration is temporarily disabled. Join us on Discord.'));
        return $authRedirect('/login', $next);
    }
    if (!Security::rateLimit('auth-register', 3, 900)) {
        flash('info', $authCopy('Спроб забагато. Спробуй ще раз пізніше.', 'Too many attempts. Try again later.'));
        return $authRedirect('/register', $next);
    }
    try {
        $user = Auth::registerWithEmail($request->string('email'), $request->string('nickname'), (string) $request->input('password', ''));
        $token = Auth::issueEmailVerificationToken((int) $user['id']);
        $verificationUrl = url('/verify-email?token=' . rawurlencode($token), Locale::current());
        try {
            Mailer::send(
                (string) $user['email'],
                $authCopy('Підтвердження email — KRAI NETWORK', 'Confirm your email — KRAI NETWORK'),
                $authCopy("Вітаємо в KRAI NETWORK! Відкрий посилання для підтвердження email: {$verificationUrl}\n\nПосилання дійсне 24 години.", "Welcome to KRAI NETWORK! Confirm your email: {$verificationUrl}\n\nThis link is valid for 24 hours."),
                $authCopy('<h1>Вітаємо в KRAI NETWORK!</h1><p>Підтвердь email, щоб завершити реєстрацію.</p><p><a href="' . e($verificationUrl) . '">Підтвердити email</a></p><p>Посилання дійсне 24 години.</p>', '<h1>Welcome to KRAI NETWORK!</h1><p>Confirm your email to finish registration.</p><p><a href="' . e($verificationUrl) . '">Confirm email</a></p><p>This link is valid for 24 hours.</p>'),
            );
            flash('success', $authCopy('Акаунт створено. Перевір email для завершення реєстрації.', 'Account created. Check your email to finish registration.'));
        } catch (Throwable $exception) {
            Logger::error('auth.registration_mail', ['message' => $exception->getMessage()]);
            flash('error', $authCopy('Акаунт створено, але лист підтвердження не вдалося відправити. Спробуй пізніше.', 'Account created, but the confirmation email could not be sent. Try again later.'));
        }
    } catch (Throwable $exception) {
        Logger::error('auth.register', ['message' => $exception->getMessage()]);
        flash('error', $authErrorMessage($exception));
    }
    return $authRedirect('/register', $next);
});

$router->post('/forgot-password', static function (Request $request) use ($authErrorMessage, $authCopy): Response {
    if (!Security::verifyCsrf($request->string('_token'))) {
        flash('error', (string) t('forms.invalid', 'Перевір заповнені поля.'));
        return Response::redirect(path_url('/forgot-password'));
    }
    if (!Security::rateLimit('auth-forgot', 3, 900)) {
        flash('info', $authCopy('Спроб забагато. Спробуй ще раз пізніше.', 'Too many attempts. Try again later.'));
        return Response::redirect(path_url('/forgot-password'));
    }
    try {
        $user = Auth::issuePasswordResetToken($request->string('email'));
        if ($user !== null) {
            $resetUrl = url('/reset-password?token=' . rawurlencode((string) $user['_reset_token']), Locale::current());
            Mailer::send(
                (string) $user['email'],
                $authCopy('Відновлення пароля — KRAI NETWORK', 'Password recovery — KRAI NETWORK'),
                $authCopy("Відкрий посилання для зміни пароля: {$resetUrl}\n\nПосилання дійсне 1 годину.", "Choose a new password: {$resetUrl}\n\nThis link is valid for one hour."),
                $authCopy('<h1>Відновлення пароля</h1><p><a href="' . e($resetUrl) . '">Задати новий пароль</a></p><p>Посилання дійсне 1 годину.</p>', '<h1>Password recovery</h1><p><a href="' . e($resetUrl) . '">Set a new password</a></p><p>This link is valid for one hour.</p>'),
            );
        }
        flash('info', $authCopy('Якщо акаунт із таким email існує, ми надіслали посилання для відновлення.', 'If an account with this email exists, we have sent a recovery link.'));
    } catch (Throwable $exception) {
        Logger::error('auth.forgot', ['message' => $exception->getMessage()]);
        flash('error', $authErrorMessage($exception));
    }
    return Response::redirect(path_url('/forgot-password'));
});

$router->get('/verify-email', static function (Request $request) use ($authCopy): Response {
    if ($request->method() === 'HEAD') {
        return Response::redirect(path_url('/login'));
    }
    try {
        Auth::verifyEmail($request->string('token'));
        flash('success', $authCopy('Email підтверджено. Тепер можна увійти.', 'Email confirmed. You can now sign in.'));
    } catch (Throwable $exception) {
        Logger::error('auth.verify_email', ['message' => $exception->getMessage()]);
        flash('error', $exception->getMessage() === 'auth_token_invalid' ? $authCopy('Посилання недійсне або вже прострочене.', 'This link is invalid or has expired.') : $authCopy('Не вдалося підтвердити email.', 'Your email could not be confirmed.'));
    }
    return Response::redirect(path_url('/login'));
});

$router->get('/reset-password', static function (Request $request) use ($authCopy): Response {
    return Response::html(View::render('auth', ['title' => $authCopy('Новий пароль', 'New password'), 'description' => $authCopy('Задай новий пароль для KRAI NETWORK.', 'Choose a new password for KRAI NETWORK.'), 'canonicalPath' => '/reset-password', 'pageSlug' => 'reset-password', 'authMode' => 'reset', 'authToken' => $request->string('token'), 'indexable' => false]));
});

$router->post('/reset-password', static function (Request $request) use ($authErrorMessage, $authCopy): Response {
    if (!Security::verifyCsrf($request->string('_token')) || !Security::rateLimit('auth-reset', 5, 900)) {
        flash('error', (string) t('forms.invalid', 'Перевір заповнені поля.'));
        return Response::redirect(path_url('/reset-password') . '?token=' . rawurlencode($request->string('token')));
    }
    try {
        if ((string) $request->input('password', '') !== (string) $request->input('password_confirmation', '')) {
            throw new RuntimeException('auth_password_mismatch');
        }
        Auth::resetPassword($request->string('token'), (string) $request->input('password', ''));
        flash('success', $authCopy('Пароль змінено. Тепер можна увійти.', 'Password changed. You can now sign in.'));
        return Response::redirect(path_url('/login'));
    } catch (Throwable $exception) {
        Logger::error('auth.reset', ['message' => $exception->getMessage()]);
        flash('error', $authErrorMessage($exception));
        return Response::redirect(path_url('/reset-password') . '?token=' . rawurlencode($request->string('token')));
    }
});

$router->get('/auth/discord', static function (Request $request) use ($authCopy): Response {
    if ($request->method() === 'HEAD') {
        return Response::redirect(path_url('/login'));
    }
    try {
        $linkUserId = Auth::check() && $request->string('mode') === 'link' ? (int) Auth::user()['id'] : null;
        return Response::redirect(DiscordOAuth::authorizationUrl(safe_next_path($request->string('next')), $linkUserId));
    } catch (Throwable $exception) {
        Logger::error('discord.start', ['message' => $exception->getMessage()]);
        flash('error', $authCopy('OAuth Discord ще не налаштований.', 'Discord sign-in is not configured yet.'));
        return Response::redirect(path_url('/login'));
    }
});

$router->get('/auth/discord/callback', static function (Request $request) use ($authCopy): Response {
    if ($request->method() === 'HEAD') {
        return Response::redirect(path_url('/login'));
    }
    try {
        $profile = DiscordOAuth::profile($request->string('code'), $request->string('state'));
        $linkUserId = DiscordOAuth::consumeLinkUserId();
        if ($linkUserId !== null) {
            if (!Auth::check() || (int) Auth::user()['id'] !== $linkUserId) {
                throw new RuntimeException('Discord account linking is unavailable.');
            }
            Auth::linkDiscord($profile);
            flash('success', $authCopy('Discord підключено до KRAI Account.', 'Discord connected to your KRAI Account.'));
        } else {
            Auth::loginWithDiscord($profile);
            flash('success', $authCopy('Вхід виконано через Discord.', 'Signed in with Discord.'));
        }
        return Response::redirect(path_url(DiscordOAuth::consumeReturnPath()));
    } catch (Throwable $exception) {
        Logger::error('discord.callback', ['message' => $exception->getMessage()]);
        flash('error', $authCopy('OAuth Discord ще не налаштований.', 'Discord sign-in is not configured yet.'));
        return Response::redirect(path_url('/login'));
    }
});

$router->get('/auth/steam', static function (Request $request) use ($authCopy): Response {
    if ($request->method() === 'HEAD') {
        return Response::redirect(path_url('/login'));
    }
    try {
        $linkUserId = Auth::check() && $request->string('mode') === 'link' ? (int) Auth::user()['id'] : null;
        return Response::redirect(SteamOpenID::authorizationUrl(safe_next_path($request->string('next')), $linkUserId));
    } catch (Throwable $exception) {
        Logger::error('steam.start', ['message' => $exception->getMessage()]);
        flash('error', $authCopy('Вхід через Steam ще не налаштований.', 'Steam sign-in is not configured yet.'));
        return Response::redirect(path_url('/login'));
    }
});

$router->get('/auth/steam/callback', static function (Request $request) use ($authCopy): Response {
    if ($request->method() === 'HEAD') {
        return Response::redirect(path_url('/login'));
    }
    try {
        $profile = SteamOpenID::profile($_GET);
        $linkUserId = SteamOpenID::consumeLinkUserId();
        if ($linkUserId !== null) {
            if (!Auth::check() || (int) Auth::user()['id'] !== $linkUserId) {
                throw new RuntimeException('Steam account linking is unavailable.');
            }
            Auth::linkSteam($profile);
            flash('success', $authCopy('Steam підключено до KRAI Account.', 'Steam connected to your KRAI Account.'));
        } else {
            Auth::loginWithSteam($profile);
            flash('success', $authCopy('Вхід виконано через Steam.', 'Signed in with Steam.'));
        }
        return Response::redirect(path_url(SteamOpenID::consumeReturnPath()));
    } catch (Throwable $exception) {
        Logger::error('steam.callback', ['message' => $exception->getMessage()]);
        flash('error', $authCopy('Не вдалося завершити вхід через Steam. Спробуй ще раз.', 'Steam sign-in could not be completed. Try again.'));
        return Response::redirect(path_url('/login'));
    }
});

$router->post('/logout', static function (Request $request): Response {
    if (Security::verifyCsrf($request->string('_token'))) { Auth::logout(); }
    return Response::redirect(path_url('/'));
});
