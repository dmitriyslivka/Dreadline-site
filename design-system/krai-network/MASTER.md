# KRAI NETWORK Design System

Reference: the supplied light KRAI NETWORK screens for home, servers, monitoring, store, checkout, rules, roadmap, profile, auth and news.

## Product direction

- Ukrainian gaming network for Minecraft, DayZ, Rust, Garry's Mod and future games.
- Light, airy gaming/SaaS interface: white surfaces, soft blue-grey borders, deep navy type, Ukrainian blue as the primary UI accent, Ukrainian yellow as a restrained secondary accent.
- Avoid dark fantasy, neon, glassmorphism, flag-like saturation, excessive glow, particle effects and generic Minecraft templates.
- Preserve the existing server-rendered PHP architecture. UI ideas from 21st.dev are adapted to PHP templates, CSS tokens and progressive-enhancement JavaScript.

## Tokens

| Role | Value | CSS variable |
|---|---|---|
| Canvas | `#F7FAFF` | `--bg` |
| Surface | `#FFFFFF` | `--surface` |
| Navy | `#10224A` | `--navy` |
| Body text | `#52627F` | `--muted` |
| Primary blue | `#176DF5` | `--blue` |
| Blue soft | `#EAF3FF` | `--blue-soft` |
| Ukrainian yellow | `#FFBF17` | `--yellow` |
| Yellow soft | `#FFF6D8` | `--yellow-soft` |
| Success | `#1FAF5A` | `--green` |
| Border | `#DDE7F5` | `--line` |

Typography uses Manrope with a strong, compact display treatment for page headings and readable 14–16px body copy. Headings use 700–800 weight with tight tracking; labels and nav use 600–700 weight.

Spacing follows an 8px rhythm: 8, 12, 16, 20, 24, 32, 40, 56, 72. Cards use 14–18px radius, a 1px soft border and a restrained `0 10px 30px rgba(26, 65, 120, .06)` shadow. Buttons and inputs have a minimum 44px touch target.

## Components

- `Button`: primary blue, secondary yellow, ghost/outline; visible focus ring and 150–250ms transitions.
- `Card`: white surface, soft border, compact shadow, moderate radius.
- `Badge`, `StatusPill`, `StatCard`, `ChartCard`, `ServerCard`, `ProductCard`, `NewsCard`, `Modal`, `Tabs`, `Accordion`, `Progress`.
- Use Phosphor local SVG icons consistently. Never use emoji, ASCII, inline SVG or CSS art as visible icon substitutes.

## Layout patterns

- Sticky minimal header with KRAI wordmark, centered nav, active blue underline, UA/EN switch and cart/auth actions.
- Hero sections pair oversized navy/blue headings with generated bright voxel art placed on the right or as a soft background.
- Monitoring uses a left primary table and right widget rail; on mobile rows become cards and widgets stack.
- Store uses category tabs, left filters, product grid and a persistent cart/checkout path.
- Footer repeats the same five-column structure from the references and includes Ukrainian attribution.

## Motion and accessibility

- Motion is restrained: reveal-on-scroll, hover lift, accordion, modal, progress and chart draw. The runtime uses `motion@13.1.1` through the bundled vanilla entrypoint.
- Keep animation 150–300ms where possible and disable non-essential movement under `prefers-reduced-motion`.
- Use semantic headings, labels, keyboard-accessible controls, visible focus states, status text, `aria-label` on icon-only controls and text alternatives for charts.

## Review checklist

- Compare screenshots at 1440px desktop and 390px mobile against the supplied references.
- Check no horizontal overflow, no content hidden under sticky header, no low-contrast labels, no dead primary controls and no fake payment success.
- Keep only confirmed content in `config/content.php`; keep monitoring access behind service-shaped methods so a game-specific plugin/API can replace the empty pre-launch state without rewriting UI.
