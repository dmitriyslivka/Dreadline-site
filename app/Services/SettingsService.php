<?php

declare(strict_types=1);

namespace Broken\Services;

use Broken\Core\AdminStore;
use Broken\Core\Audit;
use Broken\Core\Request;
use Broken\Core\Validator;

/**
 * Centralised site settings stored in the existing cms.settings JSON key —
 * no secrets, only operational switches and public contact data. Backwards
 * compatible with the keys the legacy settings page already writes.
 */
final class SettingsService
{
    /**
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        $settings = (array) AdminStore::json('cms.settings', []);
        return array_merge(self::defaults(), is_array($settings) ? $settings : []);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function update(array $input, Request $request, int $actorId): array
    {
        $current = self::all();
        $banner = is_array($input['maintenance_banner'] ?? null) ? $input['maintenance_banner'] : [];
        $supportLinks = [];
        foreach ((array) ($input['support_links'] ?? []) as $label => $url) {
            $url = Validator::url($url, 300, 'support_links');
            if ($url !== null) {
                $supportLinks[mb_substr((string) $label, 0, 40)] = $url;
            }
        }
        $socialLinks = [];
        foreach ((array) ($input['social_links'] ?? []) as $label => $url) {
            $url = Validator::url($url, 300, 'social_links');
            if ($url !== null) {
                $socialLinks[mb_substr((string) $label, 0, 40)] = $url;
            }
        }
        $defaultSeo = is_array($input['default_seo'] ?? null) ? $input['default_seo'] : ($current['default_seo'] ?? []);
        $result = [
            'project_name' => Validator::string($input['project_name'] ?? (string) ($current['project_name'] ?? 'KRAI NETWORK'), 1, 80, 'project_name'),
            'description_uk' => Validator::nullableString($input['description_uk'] ?? (string) ($current['description_uk'] ?? ''), 500, 'description_uk'),
            'description_en' => Validator::nullableString($input['description_en'] ?? (string) ($current['description_en'] ?? ''), 500, 'description_en'),
            'discord_invite' => Validator::url($input['discord_invite'] ?? (string) ($current['discord_invite'] ?? ''), 300, 'discord_invite') ?? '',
            'support_email' => filter_var(trim((string) ($input['support_email'] ?? $current['support_email'] ?? '')), FILTER_VALIDATE_EMAIL) ?: '',
            'support_links' => $supportLinks,
            'social_links' => $socialLinks,
            'ga4_id' => preg_match('/^(G|UA|AW)-[A-Za-z0-9_-]{4,24}$/', trim((string) ($input['ga4_id'] ?? $current['ga4_id'] ?? ''))) ? trim((string) ($input['ga4_id'] ?? $current['ga4_id'] ?? '')) : '',
            'maintenance_mode' => Validator::boolean($input['maintenance_mode'] ?? ($current['maintenance_mode'] ?? false)),
            'maintenance_banner' => [
                'enabled' => Validator::boolean($banner['enabled'] ?? ($current['maintenance_banner']['enabled'] ?? false)),
                'text_uk' => mb_substr(trim((string) ($banner['text_uk'] ?? $current['maintenance_banner']['text_uk'] ?? '')), 0, 220),
                'text_en' => mb_substr(trim((string) ($banner['text_en'] ?? $current['maintenance_banner']['text_en'] ?? '')), 0, 220),
                'link' => Validator::url($banner['link'] ?? ($current['maintenance_banner']['link'] ?? ''), 300, 'maintenance_banner.link') ?? '',
            ],
            'registration_enabled' => Validator::boolean($input['registration_enabled'] ?? ($current['registration_enabled'] ?? true)),
            'store_enabled' => Validator::boolean($input['store_enabled'] ?? ($current['store_enabled'] ?? true)),
            'payments_enabled' => Validator::boolean($input['payments_enabled'] ?? ($current['payments_enabled'] ?? false)),
            'default_locale' => Validator::enum($input['default_locale'] ?? (string) ($current['default_locale'] ?? 'uk'), ['uk', 'en'], 'default_locale'),
            'default_seo' => [
                'title_uk' => mb_substr(trim((string) ($defaultSeo['title_uk'] ?? '')), 0, 220),
                'title_en' => mb_substr(trim((string) ($defaultSeo['title_en'] ?? '')), 0, 220),
                'description_uk' => mb_substr(trim((string) ($defaultSeo['description_uk'] ?? '')), 0, 500),
                'description_en' => mb_substr(trim((string) ($defaultSeo['description_en'] ?? '')), 0, 500),
            ],
        ];
        AdminStore::putJson('cms.settings', $result);
        Audit::log('settings.updated', 'settings', null, self::auditView($current), self::auditView($result), $request, $actorId);
        return self::all();
    }

    /**
     * @return array<string, mixed>
     */
    private static function defaults(): array
    {
        return [
            'project_name' => 'KRAI NETWORK',
            'description_uk' => '',
            'description_en' => '',
            'discord_invite' => '',
            'support_email' => '',
            'support_links' => [],
            'social_links' => [],
            'ga4_id' => '',
            'maintenance_mode' => false,
            'maintenance_banner' => ['enabled' => false, 'text_uk' => '', 'text_en' => '', 'link' => ''],
            'registration_enabled' => true,
            'store_enabled' => true,
            'payments_enabled' => false,
            'default_locale' => 'uk',
            'default_seo' => ['title_uk' => '', 'title_en' => '', 'description_uk' => '', 'description_en' => ''],
        ];
    }

    /**
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    private static function auditView(array $settings): array
    {
        return [
            'maintenance_mode' => (bool) ($settings['maintenance_mode'] ?? false),
            'maintenance_banner_enabled' => (bool) ($settings['maintenance_banner']['enabled'] ?? false),
            'registration_enabled' => (bool) ($settings['registration_enabled'] ?? true),
            'store_enabled' => (bool) ($settings['store_enabled'] ?? true),
            'payments_enabled' => (bool) ($settings['payments_enabled'] ?? false),
            'discord_invite' => $settings['discord_invite'] ?? '',
            'support_email' => $settings['support_email'] ?? '',
        ];
    }
}
