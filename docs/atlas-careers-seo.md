# Atlas: cooperation, vacancies and search

This work is local to KRAI Network Atlas. No production records, hosting or external applications were changed. No public vacancies were seeded. The main preview database still contains zero vacancies and zero candidate submissions after QA.

## Public journey

| URL | Purpose |
| --- | --- |
| `/careers` | Actual open roles, or an honest empty state with one primary route to a general proposal |
| `/careers/roles/{slug}` | Published role responsibilities, requirements and participation terms |
| `/careers/roles/{slug}/apply` | Private guest application for an open role |
| `/careers/apply` | General proposal, explicitly separate from an advertised opening |
| `/careers/received` | Session-only acknowledgement with a reference, without contact data |
| `/opportunities` | Choose a project, network support, team role or community partnership |
| `/opportunities/franchise` | Discuss a game project and each side's responsibilities |
| `/opportunities/sponsorship` | Discuss a specific support proposal; no fixed return or audience promises |
| `/opportunities/apply/{kind}` | Internal cooperation proposal for `franchise` or `sponsorship` |

All pages have Ukrainian and English text. `/opportunities/careers` permanently redirects to `/careers`. Existing partnership-program pages and their distinct formats remain separate.

With no openings, the directory does not display empty department filters, zero counters or repeated proposal panels. When openings exist, the filters reflect the actual department inventory. The workshop image is an illustration, not a photograph of employees.

## Administration and data

Migration `013-careers.sql` adds `career_vacancies` and `career_applications`. `CareerService` is shared by public forms and the admin API. The administrator interface uses `/admin?view=vacancies` and `/admin?view=candidates`, with permission `careers.manage`.

Vacancies start as drafts. Publishing requires a Ukrainian and English title, summary, responsibilities and requirements. The administrator controls paid, project, volunteer or unspecified participation; location, time and compensation text are optional and only displayed when supplied. A published slug stays fixed. Closing or expiring a role removes it from listings and the sitemap, stops new applications and leaves a clearly closed, noindex detail page. Archiving removes its public URL while retaining submissions for private review.

Deadlines and stored timestamps use the application's configured timezone, normally Europe/Kyiv. The application service rechecks role availability under a database row lock before insertion, so an old form cannot bypass closure.

An applicant can submit without a website account. Required fields are name, contact and a message. Portfolio URL, experience, availability and project name are optional. Explicit consent is stored with version `career-intake-2026-11`, its timestamp and the locale. Optional signed-in identity is associated only when present. There are no file uploads, automatic email or Discord messages.

Forms use CSRF protection, a single-use submission token, a hidden spam field and a per-IP submission limit. Form and receipt responses are private/no-store/noindex. Contact data and application text do not enter the general audit trail; private records and review notes require the administration permission. The public receipt uses session state rather than an application-ID or reference lookup. The privacy page describes this processing and the contact path for data requests; no unverified retention or legal-compliance guarantee was added.

## Search behavior

`AtlasSeo` and `config/atlas-seo.php` provide metadata fallbacks, indexability rules, production/preview robots behavior and the sitemap. Real route/CMS metadata remains authoritative. Fixed CMS pages with published `robots_index=0` are excluded from the sitemap. The cache uses the shared `sitemap:v1` key, which existing CMS services already invalidate; career writes invalidate it too.

Only open, nonexpired vacancies enter the sitemap. Drafts, closed roles, application forms, session receipts and private routes do not. Canonical career URLs are distinct from the legacy redirect. Both actual language versions are listed; a custom CMS page is only advertised in a locale when it has a title and content in that locale. Last-modified values come from stored content timestamps.

Role pages use ordinary WebPage structured data. No salary, geographical eligibility or Google Jobs eligibility is inferred from missing fields. Google requires job markup to match the actual content and expired postings to be removed or expired appropriately; this implementation does not emit JobPosting markup for unavailable or merely conceptual roles. See [Google Search Central job posting guidance](https://developers.google.com/search/docs/appearance/structured-data/job-posting).

Local preview remains blocked from indexing. Production indexing and actual search traffic were not tested against Google or submitted to Search Console.

## Verification

The isolated service test file is `tests/backend/careers.test.php`, included by the existing safe backend runner. Its 15 checks cover draft visibility, bilingual publication, HTML rejection, stable published URLs, consent, URL validation, private review, closure/expiry, general proposals, CMS noindex and intake exclusion. All 15 passed after formatting.

A separate HTTP exercise on port 8097 against `krai_atlas_test` passed 30 checks: authenticated admin creation/publication, public Ukrainian/English role, guest consent and submission, private receipt, actual admin queue and review, CSRF/duplicate rejection, closure, sitemap invalidation and archive behavior. All synthetic records were cleaned by exact IDs. The main port 8096 database was not mutated by these fixtures.

Rendered QA used bundled Playwright with a fresh headless Chrome because the Browser plugin was unavailable. At widths 1365, 390 and 320, the directory and general-proposal form rendered without horizontal overflow or console errors. Navigation, optional-field expansion and native required validation worked. A legacy dark-input selector was corrected with a scoped Atlas rule. The main-preview form was not submitted during visual QA.

Task-workspace evidence lives under `work/atlas-review/`: `careers-service-tests.log`, `careers-http.json`, `careers-visual.json`, screenshots, and the full-site `atlas-seo-crawl.json`. The final broad crawl checked 62 sitemap URLs, 88 public page requests and 155 assets with zero errors; the remaining text warnings were original in-game rank names and the literal Discord rules-channel name.
