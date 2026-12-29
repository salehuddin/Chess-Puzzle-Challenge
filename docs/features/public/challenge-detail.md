# Challenge Detail Page

The challenge detail page shows everything about a specific challenge — what it is, what's included, and how to enroll.

## Sections

### Hero

A full-width dark banner with:
- **Back link** ("Back to Challenges") to the listing page.
- **Poster image** — As the background (if uploaded).
- **Level badge** — Beginner, Intermediate, Advanced, or Challenge, rendered with `<x-ui.level-badge>`.
- **Puzzle count** and **order label** (Sequential or Free order).
- **Challenge name** in large text.
- **Description** — The short summary.
- **Media carousel** — The poster, medal artwork and gallery images (if uploaded), on the right side on larger screens.

### Info Cards

Three cards showing:
- **Puzzles** — Total puzzle count.
- **Rules** — Puzzle order (Sequential or Free) and time limit.
- **Price** — Rendered with `<x-ui.price>` (RM with "or USD" below).

### "What this challenge is about"

Shown only when the challenge has authored content blocks. When the only content is the short description, this section is hidden so the text is not repeated from the hero.

### Image Gallery

Additional images uploaded in the Content tab, shown in a responsive grid.

### Videos

If the challenge has videos added in the Content tab, they're displayed in an embedded player section.

### The finisher's medal

The medal artwork is shown once, alongside a short explanation of how medals are made and shipped. Any extra medal images are shown as a gallery only when more than one image exists.

### Everything you get

Benefit cards shown for every challenge: "Solve anywhere", "Curated puzzles", and "Set your own pace". Only claims that hold for every challenge are used — there is no "One-time payment" benefit card, no lifetime-access promise, and no promise of a difficulty range.

### How it works

Four steps tailored to the challenge (poster, puzzle player snippet, sticker and medal visuals), with an "Enroll now" link to the enrollment section. No text is smaller than 12px.

### Enrollment Section

A prominent call-to-action box with:
- **Sticker artwork** — The sticker design (if uploaded), shown next to the enrollment text.
- **Status-aware messaging** — Different text depending on whether the user is enrolled, active, completed, or not logged in.
- **Action buttons** — Get started, Log in, Continue playing, Complete payment, Enroll now, or View details.
- **Price** — Rendered with `<x-ui.price>` when the viewer can still enroll.

A sticky action bar appears after scrolling past the hero with the same primary action and price while the viewer can still buy.

### FAQ

Authored FAQ entries when set, otherwise a short set of default questions.

### Terms & Conditions

A collapsible section showing the challenge's terms and conditions (if set in the Content tab).

## Related Files

- `app/Livewire/ChallengeShow.php` — The Livewire component
- `resources/views/livewire/challenge-show.blade.php` — The template
- `resources/views/components/challenge/` — Section components
- `routes/web.php` — Route: `/challenges/{challenge}`
