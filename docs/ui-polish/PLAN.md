# MEMS: polished, memorable interface (third redesign)

Started 9 December 2026. This file is the single source of truth for the work.
Progress is recorded in [PROGRESS.md](PROGRESS.md) after every step.

## 1. Goal

Make the interface look polished, memorable and professionally handcrafted, while keeping
everything that works today.

**Must stay exactly as it is:** routes, controllers, database, demo data, permissions, form
field names, form addresses, button actions, validation, and the 85 automated tests.
This is a change of templates (`resources/views`), styles (`resources/css/app.css`) and
browser scripts (`resources/js`) only.

**Must stay true (requirements):** never colour alone for status or priority (NFR-09),
tablet to desktop and phone without sideways scrolling (NFR-10), keyboard use, WCAG AA text
contrast, the safety sentence on every page (NFR-15), pages under 3 s with 50 users (NFR-05).

**Starting point:** `main` at commit `c140821` ("Modern look, part 2"). That design is kept
as the fallback and stays on `main` until you approve the new one.

## 2. If the computer shut down: how to resume

1. Open **XAMPP Control Panel** and start **MySQL**.
2. Open a terminal in `C:\xampp\htdocs\EQM-System` and run:
   ```bash
   git switch polished-ui
   git status
   ```
   Uncommitted changes, if any, are the step that was in progress when power was lost.
   Either finish that step or discard it with `git restore .` (only those files).
3. Read the **Next step** line at the top of [PROGRESS.md](PROGRESS.md).
4. Start the system and rebuild the styles:
   ```bash
   php artisan serve
   ```
   ```bash
   npm run build
   ```
5. Check nothing is broken before continuing:
   ```bash
   php artisan test
   ```
6. In a new Claude Code session, say: *"Continue the UI polish plan in docs/ui-polish/PLAN.md."*

**Why little can be lost:** every step ends with a Git commit on the `polished-ui` branch,
so a power cut loses at most the step in progress. Test scripts, the report builder and this
plan are all inside the project, not in temporary folders.

## 3. Design direction (decided in step 1)

To be chosen by you from three sample start pages. The candidates:

| Direction | Character | What makes it memorable |
|---|---|---|
| **A. Clinical calm** (recommended) | Refined version of today: warm white, deep teal-blue ink, generous space | A signature "maintenance pulse" line under each device: its last 6 months of faults and repairs as a tiny timeline |
| **B. Control room** | Dark navy sidebar, crisp light content, strong numbers | A status board at the top of each page: one large figure per role (to review, late, overdue) |
| **C. Paper record** | Off-white page, serif headings, thin rules, like a well-made hospital logbook | Each request reads like a dated record card with a margin of stamps (reported, assigned, repaired, closed) |

Whatever is chosen, the result is written to `docs/ui-polish/DESIGN.md` (colours, type,
spacing, components, do and don't), so later steps and future sessions apply it the same way.

## 4. Steps

Each step lists what changes and when it counts as done. After each step: run the checks in
section 5 that the step names, commit, and update PROGRESS.md.

- [x] **0. Prepare** — branch `polished-ui` already exists (created with this plan); tag the
  starting point `before-polish`; run `npm install` in `tools/`; take baseline screenshots of all pages (tools/report/screens.js) into
  `docs/ui-polish/before/`. *Done when:* branch and tag exist; 13 baseline images saved.
- [x] **1. Design direction — STOP for your choice.** Build the officer's start page in
  directions A, B and C as three static sample pages (`docs/ui-polish/samples/`), each at
  desktop and phone width. *Done when:* you pick one (or ask for changes) and DESIGN.md is
  written.
- [x] **2. Foundations** — colour tokens (light theme), type scale with one display face and
  one text face stored in the project, spacing scale, radius, shadows, motion timing, focus
  ring. All as CSS variables at the top of `app.css`. *Done when:* tokens in place, contrast
  of every text/background pair checked against WCAG AA.
- [x] **3. Frame** — side menu, top strip, page header, footer, sign-in and error pages.
  *Done when:* frame works for all five roles at 1280, 768 and 390 px.
- [x] **4. Components** — buttons, fields, select, file upload, checkbox, tables and list
  rows, status and priority marks, tabs, filters, pager, messages, confirm window, empty
  states, the signature element from step 1. *Done when:* a component sample page
  (`docs/ui-polish/samples/components.html`) shows every component in every state.
- [ ] **5. Pages, batch A — STOP for your check.** Start page (Today), Overview, request
  list, request page. *Done when:* you approve the look on real data.
- [ ] **6. Pages, batch B** — report a fault, review and assign, repair page, repairs list.
- [ ] **7. Pages, batch C** — equipment list, device record, device form, preventive list,
  schedule page and form, spare parts list and form.
- [ ] **8. Pages, batch D** — reports and the print page, users, departments, audit log,
  notifications, change password.
- [ ] **9. Details pass** — hover, pressed and busy states, transitions (switched off for
  reduced motion), consistent spacing, long names and empty data, Arabic text in fields.
- [ ] **10. Full verification** — all checks in section 5. Fix everything found.
- [ ] **11. Hand over — STOP for your approval.** Before and after screenshots side by side;
  update README design section; regenerate the report screenshots (Appendix A) and the
  Word report with tools/report. Merge to `main` only when you say so.

## 5. Checks

| Check | How | Pass when |
|---|---|---|
| Automated tests | `php artisan test` | 85 pass |
| Code style | `vendor/bin/pint --test` | passes |
| Every page, every role | `node tools/checks/crawl2.js` (Edge) and `node tools/report/screens.js` (Chrome check part) | no errors, no sideways scrolling, every field labelled, contrast AA |
| Full scenario through the forms | test server on port 8001 fixed to `mems_test` (tools/checks/test-server-router.php), then `node tools/checks/scenario2.js` | script prints "on mems_test" first and finishes; demo data counts unchanged |
| Behaviour | `node tools/checks/behave.js` (same test server) | confirm window, double click, messages, keyboard all pass |
| Speed | load test from README "Performance check" on `mems_test` | slowest page under 3 s with 50 users |
| Visual review | screenshots compared with `docs/ui-polish/before/` | you approve |

**Safety rules for every check:** tests and browser scripts only ever write to `mems_test`.
Before a script that writes, count rows in `mems_db` (audit_logs, maintenance_requests) and
compare after. The demo data must be identical.

## 6. Rollback

- Abandon the redesign at any time: `git switch main`. Nothing on `main` changes until the
  merge in step 11.
- Undo one step: `git revert <commit>` on `polished-ui`.

## 7. Notes

- The requested "ui-ux-pro-max" skill is not installed. Similar plugins in the catalog:
  *frontend-design* and *UI Design Review*. If one is installed later, use it from step 1 on;
  the plan does not depend on it.
- Tools need `npm install` once inside `tools/` (see tools/README.md).
- The demo password is in `.env` as `DEMO_PASSWORD`; it is never written into these files.
