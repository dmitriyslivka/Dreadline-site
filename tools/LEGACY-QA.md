# Legacy QA references

The remaster package uses **esbuild only** as its npm development dependency. Current supported commands are listed in the root README and `package.json`.

The following old npm commands were removed because they depended on unavailable tooling or tested the previous page design: `ui:review`, `ui:design-context`, `qa:browser`, `qa:admin`, `check:motion`, `check:dark`.

Their reference scripts (`qa-browser.mjs`, `admin-ui-smoke.mjs`, `check-motion.mjs`, `dark-audit.mjs`) remain in this folder. The other historic Playwright audit/E2E scripts are also references, with old ports, accounts, screenshots, routes, and assertions. They are not part of the current validation commands. Running them directly would require separately configuring their browser dependencies and updating their assumptions.

`check-weight.mjs` has been replaced by a supported dependency-free gzip budget check. It does not launch a browser or measure page weight, Core Web Vitals, game status, or external services.

No admin/runtime assets have been removed. `npm run build:assets` retains the legacy/admin asset build for maintainers who edit those sources; `npm run build` builds the public remaster.
