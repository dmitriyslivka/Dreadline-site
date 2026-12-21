<?php
declare(strict_types=1);

use Broken\Core\{
    Auth,
    CareerContent,
    Locale,
    Logger,
    Request,
    Response,
    Security,
    ValidationException,
    View,
};
use Broken\Services\CareerService;

$careerNotFound = static fn(): Response => Response::html(
    View::render("errors/404", [
        "title" => Locale::current() === "en" ? "Page not found" : "Сторінку не знайдено",
        "description" =>
            Locale::current() === "en"
                ? "This opportunity is not available. Explore current openings."
                : "Ця можливість недоступна. Переглянь актуальні відкриті ролі.",
        "canonicalPath" => "/404",
        "pageSlug" => "404",
        "indexable" => false,
    ]),
    404,
);
$careerForm = static function (Request $request, string $kind, ?array $vacancy = null) use (
    $careerNotFound,
): Response {
    $en = Locale::current() === "en";
    if ($vacancy !== null && !CareerService::isOpen($vacancy)) {
        return Response::redirect(path_url("/careers/roles/" . $vacancy["slug"]), 303);
    }
    $key = $vacancy !== null ? "vacancy-" . $vacancy["id"] : "kind-" . $kind;
    $path =
        $vacancy !== null
            ? "/careers/roles/" . $vacancy["slug"] . "/apply"
            : ($kind === "general"
                ? "/careers/apply"
                : "/opportunities/apply/" . $kind);
    $_SESSION["career_forms"][$key] ??= bin2hex(random_bytes(24));
    $errors = [];
    $values = [];
    $status = 200;
    if ($request->method() === "POST") {
        foreach (
            [
                "name",
                "contact",
                "project_name",
                "portfolio_url",
                "experience",
                "availability",
                "message",
                "consent",
                "website",
                "_token",
                "_submission",
            ]
            as $field
        ) {
            $value = $request->input($field, "");
            $values[$field] = is_scalar($value) ? (string) $value : "";
        }
        $validToken =
            is_string($values["_submission"] ?? null) &&
            hash_equals($_SESSION["career_forms"][$key], $values["_submission"]);
        if (
            !Security::verifyCsrf((string) ($values["_token"] ?? "")) ||
            !$validToken ||
            trim((string) ($values["website"] ?? "")) !== ""
        ) {
            $errors = CareerContent::errors(["form: rejected"]);
            $status = 419;
        } elseif (!Security::rateLimit("career-apply", 8, 3600)) {
            $errors = CareerContent::errors(["limit: throttled"]);
            $status = 429;
        } else {
            try {
                $values["kind"] = $kind;
                $application = CareerService::submitApplication(
                    $values,
                    $request,
                    Auth::check() ? (int) Auth::user()["id"] : null,
                    $vacancy !== null ? (int) $vacancy["id"] : null,
                );
                unset($_SESSION["career_forms"][$key]);
                $_SESSION["career_received"] = [
                    "reference" => $application["reference"],
                    "kind" => $kind,
                    "vacancy_title" => $vacancy ? localized($vacancy, "title") : null,
                ];
                return Response::redirect(path_url("/careers/received"), 303);
            } catch (ValidationException $exception) {
                $errors = CareerContent::errors($exception->errors);
                $status = 422;
            } catch (Throwable $exception) {
                Logger::error("career.submit", ["type" => $exception::class]);
                $errors = CareerContent::errors(["unavailable: storage"]);
                $status = 503;
            }
        }
    }
    $name = $vacancy ? localized($vacancy, "title") : CareerContent::label("kind", $kind);
    return Response::raw(
        View::render("careers/apply", [
            "title" => ($en ? "Apply: " : "Заявка: ") . $name . " | KRAI",
            "description" => $en
                ? "Send your details privately to the KRAI team for this role or collaboration proposal."
                : "Надішли свої дані приватно команді KRAI для розгляду ролі або пропозиції співпраці.",
            "canonicalPath" => $path,
            "pageSlug" => "atlas-career-apply",
            "indexable" => false,
            "kind" => $kind,
            "vacancy" => $vacancy,
            "applicationPath" => $path,
            "submissionToken" => $_SESSION["career_forms"][$key],
            "formErrors" => $errors,
            "formValues" => $values,
        ]),
        $status,
        [
            "Content-Type" => "text/html; charset=UTF-8",
            "Cache-Control" => "private, no-store",
            "X-Robots-Tag" => "noindex, nofollow",
        ],
    );
};

$router->get("/careers", static function (Request $request): Response {
    $en = Locale::current() === "en";
    $department = $request->string("department");
    $available = true;
    try {
        $inventory = CareerService::publicOpen();
    } catch (Throwable) {
        $inventory = [];
        $available = false;
    }
    $counts = array_count_values(array_column($inventory, "department"));
    $vacancies = in_array($department, CareerService::DEPARTMENTS, true)
        ? array_values(
            array_filter(
                $inventory,
                static fn(array $role): bool => $role["department"] === $department,
            ),
        )
        : $inventory;
    return Response::html(
        View::render("careers/index", [
            "title" => $en
                ? "Team roles and opportunities | KRAI NETWORK"
                : "Ролі та можливості у команді | KRAI NETWORK",
            "description" => $en
                ? "Explore real open roles at KRAI NETWORK, review responsibilities and terms, or send your own collaboration proposal to the team."
                : "Переглянь реальні відкриті ролі KRAI NETWORK, задачі й умови участі або надішли команді власну пропозицію співпраці.",
            "canonicalPath" => "/careers",
            "pageSlug" => "atlas-careers",
            "structuredType" => "CollectionPage",
            "vacancies" => $vacancies,
            "vacanciesAvailable" => $available,
            "openRoleCount" => count($inventory),
            "departmentCounts" => $counts,
            "department" => $department,
            "indexable" => $department === "" && $available,
        ]),
        $available ? 200 : 503,
    );
});
$router->get("/careers/roles/{slug}", static function (Request $request, array $params) use (
    $careerNotFound,
): Response {
    try {
        $vacancy = CareerService::publicBySlug((string) $params["slug"]);
    } catch (Throwable) {
        $vacancy = null;
    }
    if (!$vacancy) {
        return $careerNotFound();
    }
    return Response::html(
        View::render("careers/role", [
            "title" => localized($vacancy, "title") . " | KRAI NETWORK",
            "description" => localized($vacancy, "summary"),
            "canonicalPath" => "/careers/roles/" . $vacancy["slug"],
            "pageSlug" => "atlas-career-role",
            "vacancy" => $vacancy,
            "indexable" => CareerService::isOpen($vacancy),
            "structuredType" => "WebPage",
        ]),
    );
});
foreach (["GET", "POST"] as $method) {
    $register = strtolower($method);
    $router->$register(
        "/careers/apply",
        static fn(Request $request): Response => $careerForm($request, "general"),
    );
    $router->$register("/careers/roles/{slug}/apply", static function (
        Request $request,
        array $params,
    ) use ($careerForm, $careerNotFound): Response {
        try {
            $vacancy = CareerService::publicBySlug((string) $params["slug"]);
        } catch (Throwable) {
            $vacancy = null;
        }
        return $vacancy ? $careerForm($request, "vacancy", $vacancy) : $careerNotFound();
    });
    $router->$register("/opportunities/apply/{kind}", static function (
        Request $request,
        array $params,
    ) use ($careerForm, $careerNotFound): Response {
        return in_array($params["kind"] ?? "", ["franchise", "sponsorship"], true)
            ? $careerForm($request, (string) $params["kind"])
            : $careerNotFound();
    });
}
$router->get("/careers/received", static function (): Response {
    $receipt = $_SESSION["career_received"] ?? null;
    if (!is_array($receipt)) {
        return Response::redirect(path_url("/careers"));
    }
    $en = Locale::current() === "en";
    return Response::raw(
        View::render("careers/received", [
            "title" => $en
                ? "Submission received | KRAI NETWORK"
                : "Заявку збережено | KRAI NETWORK",
            "description" => $en
                ? "Your private submission has been saved for the KRAI team."
                : "Твою приватну заявку збережено для команди KRAI.",
            "canonicalPath" => "/careers/received",
            "pageSlug" => "atlas-career-received",
            "indexable" => false,
            "receipt" => $receipt,
        ]),
        200,
        [
            "Content-Type" => "text/html; charset=UTF-8",
            "Cache-Control" => "private, no-store",
            "X-Robots-Tag" => "noindex, nofollow",
        ],
    );
});
$router->get(
    "/opportunities/careers",
    static fn(): Response => Response::redirect(path_url("/careers"), 301),
);
$router->get(
    "/opportunities",
    static fn(): Response => Response::html(
        View::render("careers/cooperation", [
            "title" =>
                Locale::current() === "en"
                    ? "Build with KRAI — cooperation and projects"
                    : "Створюй разом з KRAI — співпраця та проєкти",
            "description" =>
                Locale::current() === "en"
                    ? "Choose how to work with KRAI: a game project, network support, community partnership or a role on the team."
                    : "Обери свій формат співпраці з KRAI: ігровий проєкт, підтримка мережі, партнерство спільнот або роль у команді.",
            "canonicalPath" => "/opportunities",
            "pageSlug" => "atlas-cooperation",
            "cooperationKind" => "index",
        ]),
    ),
);
$router->get("/opportunities/{category}", static function (Request $request, array $params) use (
    $careerNotFound,
): Response {
    $kind = (string) ($params["category"] ?? "");
    if (!in_array($kind, ["franchise", "sponsorship"], true)) {
        return $careerNotFound();
    }
    $en = Locale::current() === "en";
    $title =
        $kind === "franchise"
            ? ($en
                ? "Your game project with KRAI"
                : "Твій ігровий проєкт разом з KRAI")
            : ($en
                ? "Support the KRAI network"
                : "Підтримай розвиток мережі KRAI");
    return Response::html(
        View::render("careers/cooperation", [
            "title" => $title,
            "description" =>
                $kind === "franchise"
                    ? ($en
                        ? "Discuss your game project, audience, responsibilities and launch plan with the KRAI team."
                        : "Обговори з командою KRAI свій ігровий проєкт, аудиторію, відповідальність і план запуску.")
                    : ($en
                        ? "Propose support for infrastructure, development or community content and agree on the scope with the team."
                        : "Запропонуй підтримку інфраструктури, розробки або контенту та узгодь із командою конкретний обсяг співпраці."),
            "canonicalPath" => "/opportunities/" . $kind,
            "pageSlug" => "atlas-cooperation",
            "cooperationKind" => $kind,
        ]),
    );
});
