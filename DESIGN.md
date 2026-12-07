# Owlio Toys – DESIGN.md

Site: owliotoys.com · smart toys for kids aged 2–8 (building, Montessori, STEM).
Feeling: playful but trustworthy, like a parent who did the homework. Built from blocks.
Languages: English (default, LTR), Hebrew and Arabic (RTL). All layout uses logical properties (margin-inline, padding-inline-start) so RTL mirrors without extra CSS.
Dark mode: none in v1.

Direction note: chosen from the existing Owlio brand kit (direction B). Not benchmarked against reference sites (UXKIN search needs a plan).

## Color

| Token | Value | Role |
|---|---|---|
| --ink | #1D2B53 | Main text, headings, primary buttons, logo |
| --ink-soft | #4E5A7A | Secondary text, captions (6.1:1 on cream) |
| --bg | #FFF6EC | Page background (cream) |
| --surface | #FFFFFF | Cards, header, inputs |
| --line | #EADFCF | Borders and dividers |
| --primary | #1D2B53 | Buttons and links (white text on it: 13:1) |
| --accent | #FF6B5B | Highlights, the one "pop" per section; never small text on it except navy bold ≥18px |
| --cat-building | #FF6B5B / tint #FFE4E0 | Building category |
| --cat-montessori | #1FA59A / tint #D7F2EF | Montessori category |
| --cat-stem | #FFC93C / tint #FFF1C7 | STEM category |
| --success | #1F8A5B | Confirmations |
| --warning | #B26A00 | Notices (e.g. "check age") |
| --error | #C2362B | Errors |

Rules: category colors fill blocks and stickers; text placed on them is navy and large, or sits on the tint. One accent moment per section. No gradients.

## Typography

Family: Rubik (Google Fonts, Latin + Hebrew + Arabic). Weights: 400 body, 500 UI, 700 subheads, 800 headings.

| Token | Size / line height | Use |
|---|---|---|
| --fs-display | 64 / 1.02 (40 on phone) | Hero headline, weight 800, letter-spacing -0.02em |
| --fs-h2 | 44 / 1.1 (32 on phone) | Section titles |
| --fs-h3 | 24 / 1.25 | Card titles |
| --fs-lead | 20 / 1.55 | Intro paragraphs |
| --fs-body | 17 / 1.6 | Body; max 68ch |
| --fs-small | 15 / 1.5 | Captions, meta |
| --fs-tag | 13 / 1 | Tags, weight 700, uppercase in Latin only |

## Spacing

8-based scale: 4, 8, 12, 16, 24, 32, 48, 64, 96, 128.
Section padding: 96 desktop, 64 phone. Content width: 1200 max, 24 side padding (16 on phone).

## Shape and depth

Radius: --r-sm 8 (tags), --r-md 14 (buttons, inputs), --r-lg 22 (cards), --r-xl 32 (hero blocks).
Depth: one "brick" shadow, 0 4px 0 rgba(29,43,83,.14), on cards and buttons; hover lifts 2px and shadow grows to 6px. No blur shadows, no glass.

## Components

- Button primary: navy fill, white text, 48px tall, --r-md, brick shadow. Hover lift; focus ring 3px #FFC93C outside; disabled 40% opacity.
- Button secondary: white fill, navy 2px border, navy text.
- Button quiet: navy text link with underline on hover.
- Link: navy, underline offset 3px.
- Product card: white, --r-lg, image on tint square, category tag, title, age range, approx price "from $X", primary button "View on AliExpress" + small "affiliate link" note.
- Category block: big colored tile with stroke icon and stud row on top (brick motif).
- Nav: sticky white header, logo left (right in RTL), links, language switcher EN/עב/عر, CTA.
- Footer: navy background, white text, affiliate disclosure, links, socials.

## Imagery and icons

- Product photos from the AliExpress listing, on a tinted rounded square, never stretched.
- The block owl is the mascot: may appear in hero and empty states, always the brand kit artwork.
- Icons: one stroke set, 1.75px, rounded caps (Lucide-style), navy.
- Decorative "bricks": rounded rectangles in category colors, used sparingly at section edges.
