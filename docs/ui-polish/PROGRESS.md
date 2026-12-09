# UI polish: progress log

**Next step:** 3. Frame (side menu with mark and counts, header, sign-in, errors) in resources/views/components/layout.blade.php and plain.blade.php.

**Branch:** `polished-ui`. The approved fallback design is on `main`.

Update this file at the end of every step: tick the step in PLAN.md, set "Next step" above,
and add a row below with the commit.

| Date | Step | What was done | Commit |
|---|---|---|---|
| 2026-12-09 | Plan | Plan written. Browser checks and report builder moved into `tools/` so a restart cannot lose them. | (this commit) |
| 2026-12-09 | 0 | Tagged `before-polish` (= main c140821). Installed tools. 13 baseline screenshots in docs/ui-polish/before/. Screenshot script can now skip the Chrome check (`SHOTS_ONLY=1`) and save elsewhere (`OUT=`). | step 0 commit |
| 2026-12-09 | 1 (part) | Samples A Clinical calm, B Control room, C Paper record built with real demo data; desktop and phone screenshots in samples/shots. All fit at 390 px. Fonts stored locally in tools/node_modules. | step 1 samples commit |
| 2026-12-09 | 1 | You chose **A, Clinical calm**. Rules written to docs/ui-polish/DESIGN.md. | step 1 commit |
| 2026-12-09 | 2 | Clinical calm tokens and Schibsted Grotesk in app.css (IBM Plex removed). Section headings now small capitals over an ink rule. | step 2 commit |
