# Seasonal decoration configuration

`Broken\Core\SeasonalTheme::current()` returns `halloween` or an empty string. It uses `config/seasonal.php` and the existing application timezone (`APP_TIMEZONE`, default `Europe/Kyiv`). No game events, rewards or server changes are implied.

Set `SEASONAL_THEME` in the environment:

| Value | Behavior |
| --- | --- |
| `auto` (default) | Halloween decoration from October 20 00:00 through November 3 23:59:59 in the application timezone, every year |
| `halloween` | Force the decoration on regardless of date |
| `off` | Disable the decoration regardless of date |

Unknown values disable the decoration. The setting does not change indexing, SEO text or game access. A client-side decoration toggle can independently respect the visitor’s preference; the class only decides whether the seasonal theme is available.

For deterministic evaluation, `current()` accepts an optional date. The pure `resolve($mode, $date, $timezone)` method converts the supplied date to the requested timezone without modifying it. Tests cover both ends of the inclusive season, UTC inputs around Kyiv midnight before/after the daylight-saving transition, annual recurrence and forced modes.

```sh
php tests/seasonal-theme.php
```

The public layout and account pages use the same seasonal layer; the administrative interface and maintenance screen are excluded. A compact strip is 58px high on desktop and 54px on mobile. The control also appears in the menu and footer. Its choice is saved in localStorage and shared across routes and languages.

`resources/assets/remaster-season.js` is loaded after the page, as a separate optional module. It draws 9 mobile or 22 desktop amber particles only in the page gutters, at roughly 12 frames per second. It pauses in hidden tabs, while a dialog is open, whenever effects are disabled, and when reduced motion is requested. Since the canvas is fixed to the visible viewport, it accompanies all public pages; the independent globe still pauses when it leaves the viewport. No sounds, flashes, pointer interception or external libraries are added.

Static transparent voxel pumpkins appear in the strip, home hero and footer. The 240px derivative is used for the small strip ornament. New artwork originals and prompts are preserved in `resources/assets/remaster-art/` and `docs/halloween-art-prompt.json`. The exact original transparent PNG is retained; WebP variants preserve alpha.

Suggested neutral control labels:

| Ukrainian | English |
| --- | --- |
| Сезонні прикраси | Seasonal decorations |
| Вимкнути сезонні ефекти | Turn off seasonal effects |
| Увімкнути сезонні ефекти | Turn on seasonal effects |

When reduced motion is requested, the decorative layer should remain static and the control should remain usable.
