# MEMS: clearer layout with the new palette

Started 9 December 2026. Branch `palette-ui`. `main` keeps the current design until you approve.

## Goal

You said the text and images feel disorganized and it is not clear what each part is for.
This round makes every page read in the same order — what the page is for, what needs
doing, the details — and uses your palette with clear status colours.

**Unchanged:** routes, controllers, database, form fields, rules, the 85 tests.

## Palette

| Name | Value | Use |
|---|---|---|
| Midnight Blue | #101D30 | Side menu |
| Deep Navy | #1B2B40 | Main buttons, selected menu item, headings |
| Steel Blue | #344B65 | Secondary text, links, icons |
| Light Grey | #E9EDF2 | Borders, dividers, table headers |
| Soft Grey | #F5F6F8 | Page background |
| Graphite Black | #20252B | Body text |
| White | #FFFFFF | Cards, fields |

## Status colours (always with the word, NFR-09)

| Colour | Meaning |
|---|---|
| Red | Critical priority, overdue, out of service, out of stock, open fault |
| Yellow | High priority, upcoming, under maintenance, low stock |
| Blue | Medium priority, submitted, under review, assigned, in progress |
| Green | Low priority, complete, operational, done, enough stock |
| Grey | Closed, retired, not set |

## Layout rules

1. Every page starts with its title and one sentence saying what the page is for.
2. Every block of content is a white card with a heading and, where useful, one line
   saying what it shows. Nothing floats loose on the page.
3. Lists: filters, table and page numbers sit inside one card.
4. Record pages: the main work on the left, a "Details" card on the right.
5. The start page shows numbered summary cards first (each one a link), then one card per
   work list.
6. The 6-month line is labelled "Last 6 months" wherever it appears.

## Steps (commit after each; tick here and log in PROGRESS.md)

- [x] 1. Palette, dark side menu, buttons, status badges
- [x] 2. Cards, page purpose sentences, section descriptions, list cards
- [ ] 3. Today and Overview summary cards; record pages; forms
- [ ] 4. Checks: tests, every page in Edge and Chrome at 3 widths, contrast
- [ ] 5. Screenshots; STOP for your check; merge to main only when you approve

## Resume after a shutdown

Start MySQL in XAMPP, then `git switch palette-ui`, read PROGRESS.md, run `npm run build`
and `php artisan test`, and say "Continue docs/ui-palette/PLAN.md".
