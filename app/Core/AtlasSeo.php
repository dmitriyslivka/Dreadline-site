<?php
declare(strict_types=1);
namespace Broken\Core;

use Broken\Services\CareerService;
use DateTimeImmutable;
use DateTimeZone;

final class AtlasSeo
{
    public static function defaults(string $path, ?string $locale = null): array
    {
        $locale = ($locale ?? Locale::current()) === "en" ? "en" : "uk";
        $catalog = require BASE_PATH . "/config/atlas-seo.php";
        [$title, $description] = $catalog[self::cleanPath($path)][$locale] ?? [
            "KRAI NETWORK",
            $locale === "en"
                ? "Explore KRAI NETWORK game worlds and community."
                : "Познайомся з ігровими світами та спільнотою KRAI NETWORK.",
        ];
        return ["title" => $title, "description" => $description];
    }

    public static function mayIndex(string $path, bool $requested = true): bool
    {
        if (!$requested || Config::get("app.environment", "production") !== "production") {
            return false;
        }
        $path = self::cleanPath($path);
        if (
            preg_match(
                '~^/(?:admin|profile|login|register|forgot-password|reset-password|cart|checkout|support|auth|api)(?:/|$)~',
                $path,
            )
        ) {
            return false;
        }
        if (
            $path === "/careers/received" ||
            $path === "/careers/apply" ||
            str_starts_with($path, "/opportunities/apply/") ||
            preg_match('~^/careers/roles/[a-z0-9-]+/apply$~', $path)
        ) {
            return false;
        }
        if (
            in_array(
                $path,
                ["/partners/application", "/partners/received", "/partners/apply"],
                true,
            )
        ) {
            return false;
        }
        return true;
    }

    public static function cmsSlug(string $path): ?string
    {
        $path = self::cleanPath($path);
        if ($path === "/") {
            return "home";
        }
        if ($path === "/opportunities/franchise") {
            return "opportunity-franchise";
        }
        if ($path === "/opportunities/sponsorship") {
            return "opportunity-sponsorship";
        }
        if (preg_match('~^/pages/([a-z0-9-]+)$~', $path, $match)) {
            return $match[1];
        }
        if (
            preg_match(
                '~^/(servers|news|partners|opportunities|careers|rules|wiki|privacy|terms|cookies|store|monitoring)$~',
                $path,
                $match,
            )
        ) {
            return $match[1];
        }
        return null;
    }

    /** Real public content only; no private applications or redirected aliases. */
    public static function sitemapEntries(): array
    {
        $paths = [
            "/",
            "/servers",
            "/partners",
            "/opportunities",
            "/opportunities/franchise",
            "/opportunities/sponsorship",
            "/careers",
            "/rules",
            "/wiki",
            "/privacy",
            "/terms",
            "/cookies",
        ];
        foreach (array_keys(RemasterContent::landings()) as $slug) {
            $paths[] = "/" . $slug;
        }
        foreach (NetworkData::servers() as $server) {
            $paths[] = "/servers/" . $server["slug"];
        }
        foreach (NetworkData::plannedServers() as $project) {
            $paths[] = "/projects/" . $project["slug"];
        }
        foreach (NetworkData::modes() as $mode) {
            $paths[] = "/modes/" . $mode["slug"];
        }
        $entries = [];
        foreach (array_unique($paths) as $path) {
            $entries[$path] = ["path" => $path, "locales" => ["uk", "en"]];
        }
        $news = NetworkData::news();
        if ($news !== []) {
            $entries["/news"] = ["path" => "/news", "locales" => ["uk", "en"]];
        }
        foreach ($news as $article) {
            $path = "/news/" . $article["slug"];
            $entries[$path] = [
                "path" => $path,
                "locales" => ["uk", "en"],
                "modified" => self::iso(
                    (string) ($article["updated_at"] ?? ($article["date"] ?? "")),
                ),
            ];
        }
        $products = NetworkData::products();
        if ($products !== []) {
            $entries["/store"] = ["path" => "/store", "locales" => ["uk", "en"]];
        }
        foreach ($products as $product) {
            $path = "/store/products/" . $product["key"];
            $entries[$path] = ["path" => $path, "locales" => ["uk", "en"]];
        }
        try {
            foreach (CareerService::publicOpen() as $role) {
                $path = "/careers/roles/" . $role["slug"];
                $entries[$path] = [
                    "path" => $path,
                    "locales" => ["uk", "en"],
                    "modified" => self::iso((string) $role["updated_at"]),
                ];
            }
            foreach (
                Database::all(
                    "SELECT slug,title_uk,title_en,content_json,content_json_en,updated_at FROM site_pages WHERE status='published' AND is_system=0 AND robots_index=1",
                )
                as $page
            ) {
                $locales = [];
                foreach (["uk", "en"] as $locale) {
                    $content = $locale === "en" ? $page["content_json_en"] : $page["content_json"];
                    if (
                        trim((string) $page["title_" . $locale]) !== "" &&
                        trim((string) $content) !== ""
                    ) {
                        $locales[] = $locale;
                    }
                }
                if ($locales !== []) {
                    $path = "/pages/" . $page["slug"];
                    $entries[$path] = [
                        "path" => $path,
                        "locales" => $locales,
                        "modified" => self::iso((string) $page["updated_at"]),
                    ];
                }
            }
        } catch (\Throwable) {
            /* Do not invent vacancies or custom pages when their store is unavailable. */
        }
        try {
            $cms = [];
            foreach (
                Database::all("SELECT slug,robots_index FROM site_pages WHERE status='published'")
                as $page
            ) {
                $cms[$page["slug"]] = (int) $page["robots_index"] === 1;
            }
            foreach ($entries as $path => $entry) {
                $slug = self::cmsSlug($path);
                if ($slug !== null && isset($cms[$slug]) && !$cms[$slug]) {
                    unset($entries[$path]);
                }
            }
        } catch (\Throwable) {
            /* Core routes remain discoverable if optional CMS metadata is unavailable. */
        }
        return array_values($entries);
    }

    public static function sitemapXml(): string
    {
        $items = "";
        foreach (self::sitemapEntries() as $entry) {
            foreach ($entry["locales"] as $locale) {
                $items .= "<url><loc>" . self::xml(url($entry["path"], $locale)) . "</loc>";
                if (!empty($entry["modified"])) {
                    $items .= "<lastmod>" . self::xml($entry["modified"]) . "</lastmod>";
                }
                foreach ($entry["locales"] as $alternate) {
                    $items .=
                        '<xhtml:link rel="alternate" hreflang="' .
                        $alternate .
                        '" href="' .
                        self::xml(url($entry["path"], $alternate)) .
                        '"/>';
                }
                $default = in_array("uk", $entry["locales"], true) ? "uk" : $entry["locales"][0];
                $items .=
                    '<xhtml:link rel="alternate" hreflang="x-default" href="' .
                    self::xml(url($entry["path"], $default)) .
                    '"/></url>';
            }
        }
        return '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' .
            $items .
            "</urlset>";
    }

    public static function robots(): string
    {
        if (Config::get("app.environment", "production") !== "production") {
            return "User-agent: *\nDisallow: /\n";
        }
        $text = "User-agent: *\nAllow: /\n";
        foreach (["", "/en"] as $prefix) {
            foreach (
                [
                    "admin",
                    "profile",
                    "cart",
                    "checkout",
                    "support",
                    "login",
                    "register",
                    "forgot-password",
                    "reset-password",
                    "auth/",
                    "api/",
                    "careers/apply",
                    "careers/received",
                    "careers/roles/*/apply",
                    "opportunities/apply/",
                    "partners/application",
                    "partners/received",
                    "partners/apply",
                ]
                as $path
            ) {
                $text .= "Disallow: " . $prefix . "/" . $path . "\n";
            }
        }
        return $text . "Sitemap: " . url("/sitemap.xml", "uk") . "\n";
    }

    private static function cleanPath(string $path): string
    {
        [$locale, $clean] = Locale::extract((string) (parse_url($path, PHP_URL_PATH) ?: "/"));
        return "/" . trim($clean, "/");
    }
    private static function xml(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_XML1, "UTF-8");
    }
    private static function iso(string $date): ?string
    {
        try {
            return $date !== ""
                ? new DateTimeImmutable(
                    $date,
                    new DateTimeZone((string) Config::get("app.timezone", "Europe/Kyiv")),
                )->format(DATE_ATOM)
                : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
