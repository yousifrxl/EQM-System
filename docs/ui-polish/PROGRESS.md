# UI polish: progress log

**Next step:** None. The redesign is finished and merged into main. The old design is tagged `before-polish`.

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
| 2026-12-09 | 3 | Frame: ink mark with a white cross, menu without icons but with counts (open requests, late checks, open repairs), rounded search and bell, wider page margins, new sign-in card. Tabular figures kept to number columns (they spaced out punctuation). | step 3 commit |
| 2026-12-09 | 4 (part) | Saved mid-step because the computer was shutting down. Pulse service and components written, not yet wired into pages or styled. | WIP commit |
| 2026-12-09 | 4 | Styles for the 6-month line and its key, the brief sentence, page kicker, roomier rows, 40 px controls. Components are checked on real pages instead of a separate sample page. | step 4 commit |
| 2026-12-09 | 5 (part) | Today and Overview rebuilt like sample A: date line, summary sentence with linked counts, work lists with 6-month lines and key, figures, faults per month, most faults. | step 5 part commit |
| 2026-12-09 | 5 | Request list and request page show the 6-month line; dates no longer space out commas. 85 tests pass; 150 page views at 3 widths, 5 roles: no errors, no sideways scroll, contrast AA. | step 5 commit |
| 2026-12-09 | 6 | You approved batch A. Review and repair pages show the device's 6-month line in the right column; repairs list shows it per row; fault form has a one-line introduction. | step 6 commit |
| 2026-12-09 | 7 | Equipment list shows the 6-month line per device; device record opens with a full-width 6-month line with dates. Tabular figures removed everywhere (this font spaces out full stops and commas with them). | step 7 commit |
| 2026-12-09 | 8, 9 | Reports, users, departments, audit log, notifications and password pages checked in the new style; no layout changes needed. Details pass covered by the earlier steps (focus, busy, reduced motion already in place). You asked to replace only the UI screenshots at the end of MEMS_Final_Report with the new UI. | step 8 commit |
| 2026-12-09 | 10 | 85 tests pass; Edge and Chrome: 150 page views each, no problems; full scenario and behaviour checks pass on the test server; load test with 5,000 devices, 50,000 requests, 50 users: slowest page 1.4 s. Test server moved to port 8011 (8001 was taken by another `php artisan serve`) and must be started with full paths. Scenario script now uses an image inside tools. | step 10 commit |
| 2026-12-09 | Report | As you asked, only the 13 Appendix A screenshots in docs/MEMS_Final_Report.docx were replaced with the new UI; every other part of the file is byte for byte unchanged (checked). Backup of the previous file in the scratchpad. PDF exported again from Word. | not in Git (report files stay uncommitted) |
| 2026-12-09 | 11 (part) | README design section updated (Clinical calm, DESIGN.md, 6-month line, Schibsted Grotesk). | step 11 commit |
| 2026-12-09 | 11 | You approved. polished-ui merged into main (fast-forward); 85 tests pass on main; site serves the new styles. | merge commit |
