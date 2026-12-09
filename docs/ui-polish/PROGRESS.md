# UI polish: progress log

**Next step:** 1. Waiting for your choice of A, B or C (samples and screenshots in docs/ui-polish/samples/). Then write DESIGN.md and go on to step 2.

**Branch:** `polished-ui`. The approved fallback design is on `main`.

Update this file at the end of every step: tick the step in PLAN.md, set "Next step" above,
and add a row below with the commit.

| Date | Step | What was done | Commit |
|---|---|---|---|
| 2026-12-09 | Plan | Plan written. Browser checks and report builder moved into `tools/` so a restart cannot lose them. | (this commit) |
| 2026-12-09 | 0 | Tagged `before-polish` (= main c140821). Installed tools. 13 baseline screenshots in docs/ui-polish/before/. Screenshot script can now skip the Chrome check (`SHOTS_ONLY=1`) and save elsewhere (`OUT=`). | step 0 commit |
| 2026-12-09 | 1 (part) | Samples A Clinical calm, B Control room, C Paper record built with real demo data; desktop and phone screenshots in samples/shots. All fit at 390 px. Fonts stored locally in tools/node_modules. | step 1 samples commit |
