# MEMS design: Clinical calm

Chosen 9 December 2026 from three samples (docs/ui-polish/samples/a-clinical-calm.html).
Every page follows this file. When in doubt, compare with the sample.

## Character

Calm, warm and exact, like a well-kept hospital record. Plain language, generous space,
one strong type face. Colour is rare and means something. The page tells the officer what
needs doing in a sentence before showing any table.

## Colours (CSS variables in resources/css/app.css)

| Token | Value | Use |
|---|---|---|
| `--paper` | #f7f5f0 | Page background (warm white) |
| `--white` | #ffffff | Fields, hovered rows, raised surfaces |
| `--side` | #efece4 | Side menu |
| `--ink` | #172033 | Text, section rules, primary marks |
| `--quiet` | #5d6573 | Secondary text (5.4:1 on paper) |
| `--rule` | #e4e0d7 | Row and section dividers |
| `--edge` | #8c8a83 | Field borders (3:1 on white) |
| `--blue` | #2f4bb3 | Links, main buttons, focus, "in progress" |
| `--blue-soft` | #e9ecf8 | Link underline, selected backgrounds |
| `--clay` | #b3432b | Attention only: overdue, critical, out of stock, open fault (5.2:1) |
| `--clay-soft` | #f8e9e4 | Error message background |
| `--green` | #2d6a4f | Repaired, operational, preventive check done |
| `--amber` | #8a5a00 | Upcoming, under maintenance |

No teal, purple, gradients or coloured pill badges. Clay never appears without a word.

## Type

- **Schibsted Grotesk** (SIL Open Font License), stored in the project: 400, 500, 700.
- Body 15 px / 1.5. Secondary 13 to 13.5 px. Page title 32 px bold, tight letter spacing;
  the start page title 40 px (30 px on phones).
- Section labels: 13 px, bold, capitals with 0.06 em letter spacing, an ink rule under them.
- The start page opens with a **brief**: one sentence of 19 px with each count as a link.
- Numbers in tables use tabular figures.

## Space and shape

- Spacing steps: 4, 8, 12, 16, 24, 32, 44, 56 px. Sections are 44 px apart.
- Corners: 8 px on fields, buttons and the confirm window; 7 px on menu items.
- Shadows only on things that float (messages, confirm window).

## Layout

- Side menu 232 px on `--side`: a mark (ink square with a white cross), hospital name,
  menu items with small counts on the right, the signed-in person at the bottom.
- Under 900 px the menu slides in from a Menu button.
- Content up to 1120 px wide, 56 px side padding on desktop, 18 px on phones.
- Lists are rows divided by `--rule`; the first column holds the name (500 weight) with
  codes and place in quiet text below. Hovered row turns white.
- Record pages: work in the middle, key facts in a right column on wide screens.

## Signature: the 6-month line

Under a device name, a 260 px line shows that device's last 182 days:

- empty clay ring: a fault still open
- ink dot: a fault that was repaired
- green diamond: a preventive check done

It has a text alternative ("Last 6 months: 2 faults, 1 preventive check, 1 fault open") and a
key nearby the first time it appears on a page. Used on the start page, request list,
equipment list and the device record.

## Status marks

Word plus a 13 px mark whose shape fills as the request moves on (empty ring, quarter, half,
three quarters, full, tick). Colour follows meaning: blue in progress, green done, clay for
attention, quiet for not started or closed. Never colour alone (NFR-09).

## Motion

150 ms ease-out on hover and focus; messages slide in 200 ms. All of it is switched off
when the computer asks for reduced motion.

## Words

Sentence case. Short labels staff would say. No "successfully", no exclamation marks.
Dates as "8 Dec" in lists and "8 December 2026" in records.
