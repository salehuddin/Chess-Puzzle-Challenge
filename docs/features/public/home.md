# Home / Landing Page

The home page is the public-facing landing page that introduces visitors to the Chess Puzzle Challenge platform and encourages them to browse challenges.

## Sections

### Hero

The main banner with:
- Headline: "Solve the challenge. Earn a Real Medal."
- A primary "Browse Challenges" button and a "How it works" link.

### Trust strip

A single line crediting the open Lichess puzzle database.

### Tactical Themes

A scrolling strip of tactical theme tiles (forks, pins, mating attacks, endgames, and more). Copy describes themes as tactics that challenges draw on — it does not claim every challenge has a single theme.

### How It Works

A four-step explanation of the process:
1. Choose your challenge.
2. Solve every puzzle.
3. Unlock your digital sticker.
4. Earn your physical medal (paid challenges) — custom designed, kept in limited stock that is replenished, and sent from our warehouse within Malaysia with a tracking number. Free challenges earn the digital sticker only.

### The Puzzles

Feature block describing curated puzzles from the Lichess database, with a sample board illustration.

### The Reward

Dark section explaining the digital sticker and the physical medal, with a single "Browse Challenges" button. It notes that paid challenges earn the medal, free challenges earn the digital sticker only, hints are free, and Show solution still counts as solved.

### Featured Challenges

A preview of available challenges with:
- Level badge (`<x-ui.level-badge>`), name and description.
- Puzzle count.
- Pricing via `<x-ui.price>` (RM, with "or USD" below).
- Paid challenges show the "ONE-TIME" badge; free challenges show "Digital sticker".
- A "View challenge" button.

### More To Explore

Three cards: Bundles (dark, with the best bundle saving in RM), By Difficulty, and FAQ. The inline featured bundle card shows the bundle price via `<x-ui.price>` and a "Buy bundle" button.

### Player reviews

Public reviews only; hidden when there are none, and centred when there is only one.

### FAQ

Common questions, including shipping within Malaysia and how medals are sent. Copy explains any checkmate solves, hints are free, Show solution is offered after 3 wrong tries (or the challenge's own number) in every challenge and still counts, and free challenges earn a sticker only.

### Final call to action

A brand-lime band with "Get started" (guests) and "Browse Challenges".

## Related Files

- `resources/views/landing/welcome-v2.blade.php` — The landing page template (sections in `resources/views/landing/sections/`)
- `routes/web.php` — Route: `/`
