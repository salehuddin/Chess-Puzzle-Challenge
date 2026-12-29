# Challenges Listing

The Browse Challenges page shows all available challenges and bundles for players to explore and enroll in. The intro says: "Paid challenges earn a physical medal; free ones earn a digital sticker." A challenge is free when at least one price is set and every price set is 0.

## Challenge Cards

The cards sit on a light (`neutral-50`) panel. When there are fewer than three cards the row is centred instead of being left-aligned with a gap.

Each challenge card displays:
- **Poster image** — If uploaded, shown as the card header. Otherwise, a chess pattern placeholder is shown.
- **Level badge** — Rendered with `<x-ui.level-badge>`: Beginner, Intermediate, Advanced, or Challenge (auto-detected from the name).
- **Name** — The challenge title.
- **Description** — A short summary of the challenge.
- **Puzzle count** — How many puzzles are in the challenge.
- **Reward label** — "Physical medal" for a paid challenge, "Digital sticker" for a free challenge.
- **Pricing** — Rendered with `<x-ui.price>`: RM first, with "or USD" below when both prices exist.
- **Enrollment status** — If the logged-in user is enrolled, a solid `<x-ui.badge>` shows the status (In Progress, Completed, Payment Pending), and the card button changes to "Continue playing", "Complete payment", or "View challenge".

When there are no challenges (or none match the active filter), an `<x-ui.empty-state>` message is shown instead of the grid.

## Bundle Cards

The bundles section is hidden entirely when there are no active bundles. When there is one bundle it is centred.

Bundles appear below the challenges section with:
- A "Save RM X" ribbon, shown only when the bundle costs less than its challenges bought separately.
- Bundle name and description.
- List of included challenges (with ownership indicators).
- Pricing (via `<x-ui.price>`) and a "Buy bundle" button.

## Filters

A row of filter buttons at the top:
- **All challenges** — Shows everything.
- **Beginner** — Filters challenges with "beginner" in the name.
- **Intermediate** — Filters challenges with "intermediate" in the name.
- **Advanced** — Filters challenges with "advanced" in the name.

## Related Files

- `app/Livewire/ChallengeIndex.php` — The Livewire component
- `resources/views/livewire/challenge-index.blade.php` — The template
- `routes/web.php` — Route: `/challenges`
