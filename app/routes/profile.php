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

$router->get('/profile', static function () use ($render): Response {
    if (!Auth::check()) {
        flash('info', Locale::current() === 'en' ? 'Sign in to view your KRAI NETWORK profile.' : 'Увійди, щоб переглядати профіль KRAI NETWORK.');
        return Response::redirect(path_url('/login') . '?next=%2Fprofile');
    }
    $tickets = [];
    $orders = [];
    $linkedProviders = [];
    if (Auth::check()) {
        try {
            $tickets = Database::all('SELECT public_code, subject, status, created_at FROM support_tickets WHERE user_id = :id ORDER BY id DESC LIMIT 20', ['id' => Auth::user()['id']]);
            $orders = Database::all('SELECT public_code, product_name, amount, status, created_at FROM orders WHERE user_id = :id ORDER BY id DESC LIMIT 20', ['id' => Auth::user()['id']]);
            $linkedProviders = Auth::linkedProviders((int) Auth::user()['id']);
        } catch (Throwable) {
            flash('error', (string) t('errors.service', 'Сервіс тимчасово недоступний.'));
        }
    }
    return $render('profile', 'profile', compact('tickets', 'orders', 'linkedProviders'));
});

foreach (['purchases', 'accounts', 'security', 'settings'] as $profileSection) {
    $router->get('/profile/' . $profileSection, static function () use ($render, $profileSection): Response {
        if (!Auth::check()) {
            flash('info', Locale::current() === 'en' ? 'Sign in to manage your profile.' : 'Увійди, щоб керувати профілем.');
            return Response::redirect(path_url('/login') . '?next=' . rawurlencode('/profile/' . $profileSection));
        }
        $orders = [];
        $tickets = [];
        $linkedProviders = [];
        try {
            $userId = Auth::user()['id'];
            $linkedProviders = Auth::linkedProviders((int) $userId);
            if ($profileSection === 'purchases') {
                $orders = Database::all('SELECT public_code, product_name, amount, currency, status, created_at FROM orders WHERE user_id = :id ORDER BY id DESC LIMIT 100', ['id' => $userId]);
            }
            if ($profileSection === 'support') {
                $tickets = Database::all('SELECT public_code, subject, status, created_at, updated_at FROM support_tickets WHERE user_id = :id ORDER BY id DESC LIMIT 100', ['id' => $userId]);
            }
        } catch (Throwable $exception) {
            Logger::error('profile.section', ['message' => $exception->getMessage()]);
            flash('error', (string) t('errors.service', 'Сервіс тимчасово недоступний.'));
        }
        return $render('profile-section', 'profile', ['section' => $profileSection, 'orders' => $orders, 'tickets' => $tickets, 'linkedProviders' => $linkedProviders]);
    });
}

$router->post('/profile/settings', static function (Request $request): Response {
    if (!Auth::check()) {
        return Response::redirect(path_url('/login'));
    }
    if (!Security::verifyCsrf($request->string('_token'))) {
        flash('error', (string) t('forms.invalid', 'Перевір заповнені поля.'));
        return Response::redirect(path_url('/profile/settings'));
    }
    $nickname = $request->string('minecraft_nickname');
    if ($nickname !== '' && !preg_match('/^[A-Za-z0-9_]{3,16}$/', $nickname)) {
        flash('error', Locale::current() === 'en' ? 'Your Minecraft nickname must contain 3–16 Latin letters, digits or _.' : 'Minecraft-нік має містити 3–16 латинських символів, цифр або _.');
        return Response::redirect(path_url('/profile/settings'));
    }
    try {
        Auth::updateMinecraftNickname((int) Auth::user()['id'], $nickname !== '' ? $nickname : null);
        flash('success', Locale::current() === 'en' ? 'Settings saved.' : 'Налаштування збережено.');
    } catch (Throwable $exception) {
        Logger::error('profile.settings', ['message' => $exception->getMessage()]);
        flash('error', (string) t('errors.service', 'Сервіс тимчасово недоступний.'));
    }
    return Response::redirect(path_url('/profile/settings'));
});
