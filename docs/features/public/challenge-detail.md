# Challenge Detail Page

The challenge detail page shows everything about a specific challenge — what it is, what's included, and how to enroll.

## Sections

### Hero

A full-width dark banner with:
- **Back link** ("Back to Challenges") to the listing page.
- **Poster image** — As the background (if uploaded).
- **Level badge** — Beginner, Intermediate, Advanced, or Challenge, rendered with `<x-ui.level-badge>`.
- **Puzzle count** and **order label** ("Solve in order" or "Any order", from the navigation mode).
- **Challenge name** in large text.
- **Description** — The short summary.
- **Media carousel** — The poster, medal artwork (paid challenges only) and gallery images (if uploaded), on the right side on larger screens.
- **Reward line** — Paid challenges say "Physical medal shipped", "Sticker on completion" and "Shipped within Malaysia". Free challenges say "Digital sticker on completion" only.

### Info Cards

Three cards showing:
- **Puzzles** — Total puzzle count.
- **Rules** — Puzzle order ("Solve in order" or "Any order") and time limit.
- **Price** — Rendered with `<x-ui.price>` (RM with "or USD" below). Paid challenges say "One-time payment."; free challenges say "Free to play."

### "What this challenge is about"

Shown only when the challenge has authored content blocks. When the only content is the short description, this section is hidden so the text is not repeated from the hero.

### Image Gallery

Additional images uploaded in the Content tab, shown in a responsive grid.

### Videos

If the challenge has videos added in the Content tab, they're displayed in an embedded player section.

### The finisher's medal

Shown for **paid** challenges only (`Challenge::awardsMedal()`). The medal artwork is shown once, alongside a short explanation of how medals are made and shipped. Any extra medal images are shown as a gallery only when more than one image exists. Free challenges (at least one price set and every price set 0) hide this section and any medal reference — no `#medal` anchor is rendered.

### Everything you get

Benefit cards shown for every challenge: "Solve anywhere", "Curated puzzles", and "Set your own pace". Only claims that hold for every challenge are used — there is no "One-time payment" benefit card, no lifetime-access promise, and no promise of a difficulty range.

### How it works

Paid challenges show four steps ("Four steps. One medal.") ending with the medal; free challenges show three steps ("Three steps. One sticker.") ending with the digital sticker. The play step mentions any-checkmate solves, free hints, and Show solution after a few wrong tries. No text is smaller than 12px.

### Enrollment Section

Paid challenges say "One-time payment. We ship the medal when you finish."; free challenges say "Free to play. Solve every puzzle and earn your digital sticker." The card eyebrow is "One-time payment" for paid and "Free to play" for free. A prominent call-to-action box with:
- **Sticker artwork** — The sticker design (if uploaded), shown next to the enrollment text.
- **Status-aware messaging** — Different text depending on whether the user is enrolled, active, completed, or not logged in.
- **Action buttons** — Get started, Log in, Continue playing, Complete payment, Enroll now, or View details.
- **Price** — Rendered with `<x-ui.price>` when the viewer can still enroll.

A sticky action bar appears after scrolling past the hero with the same primary action and price while the viewer can still buy. Its completed text mentions the medal shipment only on paid challenges.

### FAQ

Authored FAQ entries when set, otherwise a short set of default questions. Free challenges replace the medal question with a sticker question, and drop any medal/shipping FAQ entries. Hints are free, any checkmate counts, and Show solution is offered after a few wrong tries in every challenge — it still counts as solved.

### Terms & Conditions

A collapsible section showing the challenge's terms and conditions (if set in the Content tab).

## Related Files

- `app/Livewire/ChallengeShow.php` — The Livewire component
- `resources/views/livewire/challenge-show.blade.php` — The template
- `resources/views/components/challenge/` — Section components
- `routes/web.php` — Route: `/challenges/{challenge}`
