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

$router->get('/support', static function () use ($render): Response {
    $tickets = [];
    if (Auth::check()) {
        try {
            $tickets = Database::all('SELECT public_code, subject, status, created_at, updated_at FROM support_tickets WHERE user_id = :id ORDER BY updated_at DESC LIMIT 30', ['id' => Auth::user()['id']]);
        } catch (Throwable $exception) {
            Logger::error('support.list', ['message' => $exception->getMessage()]);
            flash('error', (string) t('errors.service', 'Сервіс тимчасово недоступний.'));
        }
    }
    $view = (bool) Config::get('support.tickets_enabled', false) ? 'support' : 'support-unavailable';
    return $render($view, 'support', ['tickets' => $tickets, 'indexable' => false]);
});

$router->get('/support/{code}', static function (Request $request, array $params): Response {
    if (!Auth::check()) {
        flash('info', Locale::current() === 'en' ? 'Sign in to view your tickets.' : 'Увійди, щоб переглядати свої тікети.');
        return Response::redirect(path_url('/login') . '?next=' . rawurlencode('/support/' . ($params['code'] ?? '')));
    }
    try {
        $ticket = Database::one('SELECT id, public_code, subject, message, status, source, created_at, updated_at, closed_at FROM support_tickets WHERE public_code = :code AND user_id = :user_id LIMIT 1', ['code' => $params['code'] ?? '', 'user_id' => Auth::user()['id']]);
        if ($ticket === null) {
            return Response::html(View::render('errors/404', ['title' => t('errors.404_title'), 'description' => t('errors.404_text'), 'canonicalPath' => '/404', 'pageSlug' => '404', 'indexable' => false]), 404);
        }
        $messages = Database::all('SELECT author_name, body, source, created_at FROM ticket_messages WHERE ticket_id = :ticket_id ORDER BY id ASC', ['ticket_id' => $ticket['id']]);
        return Response::html(View::render('ticket', ['title' => 'Тікет ' . $ticket['public_code'], 'description' => 'Історія звернення до підтримки.', 'canonicalPath' => '/support/' . $ticket['public_code'], 'pageSlug' => 'ticket', 'ticket' => $ticket, 'messages' => $messages, 'indexable' => false]));
    } catch (Throwable $exception) {
        Logger::error('support.view', ['message' => $exception->getMessage()]);
        flash('error', (string) t('errors.service', 'Сервіс тимчасово недоступний.'));
        return Response::redirect(path_url('/support'));
    }
});

$router->post('/support', static function (Request $request): Response {
    if (!Config::get('support.tickets_enabled', false)) {
        flash('info', Locale::current() === 'en' ? 'Tickets are temporarily unavailable. Try again later or contact the team on Discord.' : 'Сервіс тікетів тимчасово недоступний. Спробуй пізніше або звернися до команди в Discord.');
        return Response::redirect(path_url('/support'));
    }
    if (!Auth::check()) {
        flash('error', Locale::current() === 'en' ? 'Sign in with Discord to create a ticket in your profile.' : 'Увійди через Discord, щоб створити тікет у профілі.');
        return Response::redirect(path_url('/login'));
    }
    if (!Security::verifyCsrf($request->string('_token')) || !Security::rateLimit('support', 3, 300)) {
        flash('error', (string) t('forms.invalid', 'Перевір заповнені поля.'));
        return Response::redirect(path_url('/support'));
    }
    $category = mb_substr($request->string('category', 'Інше'), 0, 80);
    $subject = mb_substr($request->string('subject'), 0, 120);
    $message = mb_substr($request->string('message'), 0, 5000);
    if (mb_strlen($subject) < 3 || mb_strlen($message) < 10) {
        flash('error', (string) t('forms.invalid', 'Перевір заповнені поля.'));
        return Response::redirect(path_url('/support'));
    }
    try {
        $code = 'KRAI-' . strtoupper(bin2hex(random_bytes(4)));
        Database::execute('INSERT INTO support_tickets (public_code, user_id, subject, message, status, source, created_at, updated_at) VALUES (:code, :user_id, :subject, :message, :status, :source, NOW(), NOW())', ['code' => $code, 'user_id' => Auth::user()['id'], 'subject' => '[' . $category . '] ' . $subject, 'message' => $message, 'status' => 'open', 'source' => 'website']);
        $ticketId = Database::lastInsertId();
        Database::execute('INSERT INTO ticket_messages (ticket_id, user_id, author_name, body, source, created_at) VALUES (:ticket_id, :user_id, :author_name, :body, :source, NOW())', ['ticket_id' => $ticketId, 'user_id' => Auth::user()['id'], 'author_name' => Auth::user()['username'] ?? 'Гравець', 'body' => $message, 'source' => 'website']);
        $messageId = Database::lastInsertId();
        $user = Auth::user() ?? [];
        $integration = TicketIntegration::create([
            'ticket' => [
                'site_code' => $code,
                'site_ticket_id' => (string) $ticketId,
                'discord_user_id' => (string) ($user['discord_id'] ?? ''),
                'username' => (string) ($user['username'] ?? 'Гравець'),
                'ticket_type' => $category,
                'subject' => '[' . $category . '] ' . $subject,
                'status' => 'OPEN',
            ],
            'message' => [
                'id' => (string) $messageId,
                'author_name' => (string) ($user['username'] ?? 'Гравець'),
                'author_discord_id' => (string) ($user['discord_id'] ?? ''),
                'body' => $message,
            ],
        ]);
        if (is_array($integration) && !empty($integration['channel_id'])) {
            Database::execute('UPDATE support_tickets SET discord_channel_id = :channel_id, updated_at = NOW() WHERE id = :id', ['channel_id' => (string) $integration['channel_id'], 'id' => $ticketId]);
        }
        flash('success', (Locale::current() === 'en' ? 'Ticket created: ' : 'Тікет створено: ') . $code);
    } catch (Throwable $exception) {
        Logger::error('support.create', ['message' => $exception->getMessage()]);
        flash('error', (string) t('errors.service', 'Сервіс тимчасово недоступний.'));
    }
    return Response::redirect(path_url('/support'));
});

$router->post('/support/{code}', static function (Request $request, array $params): Response {
    if (!Config::get('support.tickets_enabled', false)) {
        flash('info', Locale::current() === 'en' ? 'Tickets are temporarily unavailable. New replies are not being accepted yet.' : 'Сервіс тікетів тимчасово недоступний. Нові відповіді поки не приймаються.');
        return Response::redirect(path_url('/support/' . ($params['code'] ?? '')));
    }
    if (!Auth::check()) {
        return Response::redirect(path_url('/login'));
    }
    if (!Security::verifyCsrf($request->string('_token')) || !Security::rateLimit('support-reply', 10, 300)) {
        flash('error', (string) t('forms.invalid', 'Перевір заповнені поля.'));
        return Response::redirect(path_url('/support/' . ($params['code'] ?? '')));
    }
    $body = mb_substr($request->string('message'), 0, 5000);
    if (mb_strlen($body) < 3) {
        flash('error', Locale::current() === 'en' ? 'Your message must contain at least 3 characters.' : 'Повідомлення має містити щонайменше 3 символи.');
        return Response::redirect(path_url('/support/' . ($params['code'] ?? '')));
    }
    try {
        $ticket = Database::one('SELECT id FROM support_tickets WHERE public_code = :code AND user_id = :user_id LIMIT 1', ['code' => $params['code'] ?? '', 'user_id' => Auth::user()['id']]);
        if ($ticket === null) {
            return Response::redirect(path_url('/support'));
        }
        Database::execute('INSERT INTO ticket_messages (ticket_id, user_id, author_name, body, source, created_at) VALUES (:ticket_id, :user_id, :author_name, :body, :source, NOW())', ['ticket_id' => $ticket['id'], 'user_id' => Auth::user()['id'], 'author_name' => Auth::user()['username'] ?? 'Гравець', 'body' => $body, 'source' => 'website']);
        $messageId = Database::lastInsertId();
        Database::execute("UPDATE support_tickets SET status = 'waiting_staff', updated_at = NOW() WHERE id = :id", ['id' => $ticket['id']]);
        $user = Auth::user() ?? [];
        TicketIntegration::sendMessage([
            'ticket' => ['site_code' => (string) ($params['code'] ?? ''), 'status' => 'WAITING_STAFF', 'source' => 'website'],
            'message' => ['id' => (string) $messageId, 'author_name' => (string) ($user['username'] ?? 'Гравець'), 'author_discord_id' => (string) ($user['discord_id'] ?? ''), 'body' => $body],
        ]);
        flash('success', Locale::current() === 'en' ? 'Reply added to the ticket.' : 'Відповідь додано до тікета.');
    } catch (Throwable $exception) {
        Logger::error('support.reply', ['message' => $exception->getMessage()]);
        flash('error', (string) t('errors.service', 'Сервіс тимчасово недоступний.'));
    }
    return Response::redirect(path_url('/support/' . ($params['code'] ?? '')));
});
