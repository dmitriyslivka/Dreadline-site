# Remaster: content and search pages

The redesign keeps existing public URLs and separates their purposes:

| Page | Purpose |
| --- | --- |
| `/` | Introduce the network and help a player choose a next step |
| `/servers` | Compare available servers and future directions |
| `/minecraft-servers-ukraine` | Explain the Minecraft direction and its modes |
| `/garrys-mod-server-ukraine` | Explain KRAI CITY DarkRP and closed beta access |
| `/dayz-stalker-rp-ukraine` | Explain KRAI ZONE and the separate Frontier++ concept |
| `/modes/{slug}` | A short mode overview, audience, three main ideas and practical FAQ |
| `/servers/{slug}` | Current server response, public connection information and help |
| `/projects/{slug}` | Future directions, without a public address or implied launch date |
| `/wiki` | A usable Minecraft connection guide and help for other games |

All seven mode URLs remain. Mode art is preserved. Anarchy Plus leads the list; KRAI CITY and KRAI ZONE are labelled closed beta; the other modes remain in development. Arma Reforger is a candidate concept.

Large illustrations are separated from the `home-picker` identity covers. Each mode page uses its original `modes/{slug}.webp` scene, server pages use their server-specific artwork, and future projects have separate community, survival and military scenes. The connection guide uses `assets/img/remaster/guide-arrival.webp`. Related cards retain the recognizable mode covers. Hero images and related cards use responsive variants where available; originals remain preserved.

## Content and operational facts

`config/remaster-content.php` contains complete Ukrainian and English editorial copy, exposed by `Broken\Core\RemasterContent`. It contains no live player counts, latency, version ranges, wipe schedules or public connection addresses. `NetworkData` and `MonitoringService` remain the operational source. The configuration seed records the verified Anarchy server version as `1.21.11`; a configured release state is not a live availability measurement.

The server page shows player counts and ping only from a fresh live response. A configured online release without a fresh response is labelled as a public server, never measured Online. Stale readings and manual maintenance retain their respective status. Closed beta pages do not expose private addresses or preview metrics. The actual server-row version, or its adapter update, is labelled as a server version rather than a promise about every supported client.

The homepage reads the Anarchy name from the shared editorial catalogue and its address, version and release access from the same server data used elsewhere. It contains no second hardcoded address or version. The connection steps say Minecraft Java Edition without asserting an exact required client version. Arma Reforger is consistently a candidate concept.

Client compatibility beyond the observed server version and a regular wipe schedule have not been verified. Players are directed to current Discord announcements for these details. There are no invented opening dates, testimonials or audience metrics.

## Search implementation

Rewritten pages render useful text on the server, use a single H1, localized unique titles and descriptions, and link to the next useful page. The three game landings remain separate from mode overviews and operational server cards. Existing short aliases keep their 301 redirects. No Russian duplicate section or mixed-language hidden keyword text was added.

FAQ JSON-LD contains the same questions and answers visible on the page. Future concepts use WebPage rather than implying an operating game service. The homepage has no unsupported SearchAction and no unused global monitoring aggregation. Shared layout and system routes own locale-specific canonical URLs, hreflang, sitemap and local-preview noindex protection.

These changes improve clarity and technical foundations. Search traffic still depends on indexing, demand, competition, reputation and ongoing useful updates; rankings or traffic growth are not guaranteed.

## Checks

Run PHP lint on changed PHP files, then:

```sh
php tests/remaster-content.php
php tests/remaster-content.php http://127.0.0.1:8088
```

The HTTP form checks all 34 rewritten content URLs across both languages: 200 responses, one H1, unique titles, descriptions, locale-specific canonical/hreflang links, English translation completeness and visible FAQ/schema agreement. Fixture checks cover private beta addresses, unavailable monitoring with an online release flag, stale/manual states, homepage address/version bindings and the absence of open-access claims when the actual server is missing. The completed run passed 558 checks.

The broader read-only sitemap/link/asset crawl and JSON evidence are maintained in the task workspace `work/crawl_remaster_seo.py` and `work/remaster-seo-crawl.json`. Visual, responsive, clipboard and mobile-menu acceptance is covered separately by the main implementation browser pass. Production Search Console submission, indexing and real search traffic cannot be validated in a local preview.

The completed local source crawl checked 60 sitemap entries, 78 public page requests and 161 referenced assets with zero errors. Its only translation warning is the actual Discord channel name `#📜・правила` quoted on the English rules page. All 78 responses deliberately retained local-preview noindex protection. Legacy `/roadmap` URLs redirect to the localized news page. A separate final pass found no rendered PHP warnings, notices or fatal errors on the 14 pages with newly assigned distinct hero images; each of these images has 480/960 responsive variants.

An additional isolated PHP process passed 259 checks of preview versus production robots, public/auth indexability and environment-specific sitemap URLs. It changed configuration only in memory: no environment file or hosting was changed. Evidence is in the task workspace `work/remaster-seo-gates.log` and `work/check_remaster_seo_gates.php`.
