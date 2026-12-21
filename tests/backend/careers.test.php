<?php
declare(strict_types=1);

use Broken\Core\{AtlasSeo, Cache, Config, Database, Locale, Request, ValidationException, View};
use Broken\Services\CareerService;

if (!$dbAvailable) {
    return;
}
$actor = (int) (Database::one("SELECT id FROM users ORDER BY id LIMIT 1")["id"] ?? 0);
$request = new Request("POST", "/test-careers", [], []);
$suffix = bin2hex(random_bytes(5));
$ids = [];
$vacancyId = 0;
$cmsId = 0;
$cmsPrevious = null;
$fixture = [
    "slug" => "test-career-" . $suffix,
    "title_uk" => "Тестова роль розробника",
    "title_en" => "Test developer role",
    "summary_uk" => "Синтетична роль для перевірки локального шляху заявки.",
    "summary_en" => "A synthetic role for checking the isolated local application flow.",
    "responsibilities_uk" => "Працювати лише з тестовими задачами в ізольованому середовищі.",
    "responsibilities_en" => "Work only on test tasks in an isolated local environment.",
    "requirements_uk" => "Уважність до тестових даних і перевірки результатів роботи.",
    "requirements_en" => "Care with test data and verification of the resulting behavior.",
    "department" => "development",
    "engagement" => "volunteer",
    "work_format" => "remote",
    "status" => "draft",
];
$candidate = [
    "kind" => "general",
    "name" => "Synthetic candidate",
    "contact" => "qa-" . $suffix . "@example.invalid",
    "message" => "Synthetic application for isolated local verification only.",
    "consent" => "1",
];
try {
    $vacancy = CareerService::create($fixture, $request, $actor);
    $vacancyId = (int) $vacancy["id"];
    test("career drafts are never public", static function () use ($fixture): void {
        assert_equal(null, CareerService::publicBySlug($fixture["slug"]));
        assert_true(
            !in_array($fixture["slug"], array_column(CareerService::publicOpen(), "slug"), true),
        );
    });
    test("career publishing requires both languages", static function () use (
        $vacancyId,
        $request,
        $actor,
    ): void {
        assert_throws(
            ValidationException::class,
            static fn() => CareerService::update(
                $vacancyId,
                ["status" => "open", "requirements_en" => ""],
                $request,
                $actor,
            ),
        );
    });
    test("career content rejects stored HTML", static function () use (
        $vacancyId,
        $request,
        $actor,
    ): void {
        assert_throws(
            ValidationException::class,
            static fn() => CareerService::update(
                $vacancyId,
                ["title_uk" => "<script>bad</script>"],
                $request,
                $actor,
            ),
        );
    });
    test("career opening publishes the real row and sitemap URL", static function () use (
        $vacancyId,
        $request,
        $actor,
        $fixture,
    ): void {
        $open = CareerService::update($vacancyId, ["status" => "open"], $request, $actor);
        assert_true($open["is_open"]);
        assert_true($open["published_at"] !== null);
        assert_true(CareerService::publicBySlug($fixture["slug"])["is_open"]);
        assert_true(
            in_array(
                "/careers/roles/" . $fixture["slug"],
                array_column(AtlasSeo::sitemapEntries(), "path"),
                true,
            ),
        );
    });
    test("published career slugs remain stable", static function () use (
        $vacancyId,
        $request,
        $actor,
    ): void {
        assert_throws(
            ValidationException::class,
            static fn() => CareerService::update(
                $vacancyId,
                ["slug" => "another-published-url"],
                $request,
                $actor,
            ),
        );
    });
    test("career application requires explicit consent", static function () use (
        $candidate,
        $request,
        $vacancyId,
    ): void {
        assert_throws(
            ValidationException::class,
            static fn() => CareerService::submitApplication(
                array_replace($candidate, ["consent" => "0"]),
                $request,
                null,
                $vacancyId,
            ),
        );
    });
    test("career application rejects active URL schemes", static function () use (
        $candidate,
        $request,
    ): void {
        assert_throws(
            ValidationException::class,
            static fn() => CareerService::submitApplication(
                $candidate + ["portfolio_url" => "javascript:alert(1)"],
                $request,
                null,
            ),
        );
    });
    test("guest application is stored privately with consent and locale", static function () use (
        $candidate,
        $request,
        $vacancyId,
        &$ids,
    ): void {
        $locale = Locale::current();
        Locale::set("en");
        try {
            $row = CareerService::submitApplication($candidate, $request, null, $vacancyId);
        } finally {
            Locale::set($locale);
        }
        $ids[] = (int) $row["id"];
        assert_equal("vacancy", $row["kind"]);
        assert_equal("new", $row["status"]);
        assert_equal("en", $row["locale"]);
        assert_equal(null, $row["applicant_user_id"]);
        assert_equal(CareerService::CONSENT_VERSION, $row["consent_version"]);
        assert_true($row["consented_at"] !== "");
        assert_true(str_starts_with($row["reference"], "KRAI-"));
    });
    test("private candidate queue can filter and change review state", static function () use (
        &$ids,
        $request,
        $actor,
    ): void {
        $id = $ids[0];
        $row = CareerService::updateApplication(
            $id,
            [
                "status" => "reviewing",
                "internal_note" => "Synthetic internal review note",
                "assigned_admin_id" => $actor,
            ],
            $request,
            $actor,
        );
        assert_equal("reviewing", $row["status"]);
        $list = CareerService::applications(
            new Request("GET", "/admin/api/candidates", ["q" => $row["reference"]], []),
        );
        assert_equal(1, $list["meta"]["total"]);
        assert_equal($id, (int) $list["rows"][0]["id"]);
    });
    test(
        "career closing removes listing and blocks stale application forms",
        static function () use ($vacancyId, $request, $actor, $fixture, $candidate): void {
            CareerService::update($vacancyId, ["status" => "closed"], $request, $actor);
            assert_true(!CareerService::publicBySlug($fixture["slug"])["is_open"]);
            assert_true(
                !in_array(
                    $fixture["slug"],
                    array_column(CareerService::publicOpen(), "slug"),
                    true,
                ),
            );
            assert_true(
                !in_array(
                    "/careers/roles/" . $fixture["slug"],
                    array_column(AtlasSeo::sitemapEntries(), "path"),
                    true,
                ),
            );
            assert_throws(
                ValidationException::class,
                static fn() => CareerService::submitApplication(
                    $candidate,
                    $request,
                    null,
                    $vacancyId,
                ),
            );
        },
    );
    test("career deadline expires even before an admin changes the status", static function () use (
        $vacancyId,
        $request,
        $actor,
        $fixture,
    ): void {
        CareerService::update($vacancyId, ["status" => "open"], $request, $actor);
        Database::execute("UPDATE career_vacancies SET closes_at=:date WHERE id=:id", [
            "date" => date("Y-m-d H:i:s", time() - 60),
            "id" => $vacancyId,
        ]);
        assert_true(!CareerService::publicBySlug($fixture["slug"])["is_open"]);
        assert_true(
            !in_array($fixture["slug"], array_column(CareerService::publicOpen(), "slug"), true),
        );
    });
    test("general cooperation has a separate kind and no invented vacancy", static function () use (
        $candidate,
        $request,
        &$ids,
    ): void {
        $row = CareerService::submitApplication(
            array_replace($candidate, ["kind" => "franchise"]),
            $request,
            null,
        );
        $ids[] = (int) $row["id"];
        assert_equal("franchise", $row["kind"]);
        assert_equal(null, $row["vacancy_id"]);
    });
    test("CMS noindex removes fixed pages from the sitemap", static function () use (
        &$cmsId,
        &$cmsPrevious,
    ): void {
        $cmsPrevious = Database::one("SELECT * FROM site_pages WHERE slug='careers'");
        if ($cmsPrevious) {
            $cmsId = (int) $cmsPrevious["id"];
            Database::execute("UPDATE site_pages SET robots_index=0 WHERE id=:id", [
                "id" => $cmsId,
            ]);
        } else {
            Database::execute(
                "INSERT INTO site_pages(slug,title_uk,title_en,status,is_system,robots_index,created_at,updated_at) VALUES('careers','Тестові ролі','Test roles','published',1,0,NOW(),NOW())",
            );
            $cmsId = Database::lastInsertId();
        }
        assert_true(!in_array("/careers", array_column(AtlasSeo::sitemapEntries(), "path"), true));
    });
    test(
        "career archive preserves private submissions but removes public URL",
        static function () use ($vacancyId, $request, $actor, $fixture, &$ids): void {
            CareerService::archive($vacancyId, $request, $actor);
            assert_equal(null, CareerService::publicBySlug($fixture["slug"]));
            assert_equal($ids[0], (int) CareerService::findApplication($ids[0])["id"]);
        },
    );
    test("production SEO excludes career and partner intake receipts", static function (): void {
        $original = require BASE_PATH . "/config/app.php";
        $production = $original;
        $production["app"]["environment"] = "production";
        try {
            Config::load($production);
            assert_true(AtlasSeo::mayIndex("/careers"));
            foreach (
                [
                    "/careers/apply",
                    "/careers/received",
                    "/careers/roles/some-role/apply",
                    "/opportunities/apply/franchise",
                    "/partners/application",
                    "/partners/received",
                    "/partners/apply",
                ]
                as $path
            ) {
                assert_true(!AtlasSeo::mayIndex($path));
                assert_true(!AtlasSeo::mayIndex("/en" . $path));
            }
            assert_true(str_contains(AtlasSeo::robots(), "Disallow: /partners/application"));
            assert_true(str_contains(AtlasSeo::robots(), "Disallow: /en/partners/received"));
        } finally {
            Config::load($original);
        }
    });
} finally {
    foreach ($ids as $id) {
        Database::execute("DELETE FROM career_applications WHERE id=:id", ["id" => $id]);
        Database::execute(
            "DELETE FROM audit_logs WHERE entity_type='career_application' AND entity_id=:id",
            ["id" => $id],
        );
    }
    if ($vacancyId) {
        Database::execute("DELETE FROM career_vacancies WHERE id=:id", ["id" => $vacancyId]);
        Database::execute(
            "DELETE FROM audit_logs WHERE entity_type='career_vacancy' AND entity_id=:id",
            ["id" => $vacancyId],
        );
    }
    if ($cmsId) {
        if ($cmsPrevious) {
            Database::execute("UPDATE site_pages SET robots_index=:flag WHERE id=:id", [
                "flag" => $cmsPrevious["robots_index"],
                "id" => $cmsId,
            ]);
        } else {
            Database::execute("DELETE FROM site_pages WHERE id=:id", ["id" => $cmsId]);
        }
    }
    Cache::forget("atlas:sitemap:v1");
    Cache::forget("sitemap:v1");
}
