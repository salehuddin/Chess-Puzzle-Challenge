# Challenge Management

Challenges are the core product. Each challenge is a series of chess puzzles that a player works through. A paid challenge earns a physical medal shipped to the player's door; a free challenge (at least one price set and every price set 0) earns the digital sticker only. This page covers how to create, configure, and manage challenges in the admin panel.

## Creating a Challenge

1. Go to **Challenges** in the sidebar and click **New Challenge**.
2. Fill in the form:
   - **Name** — The display name shown to players (e.g. "Winter Beginner Series").
   - **Slug** — Auto-generated from the name. Used in URLs. Must be unique.
   - **SKU** — Auto-generated as `CHAL-00001`, `CHAL-00002`, etc. You can override it if needed.
   - **Description** — A short summary of the challenge. Appears on the Browse Challenges cards and the challenge detail page.
   - **Price** — USD and MYR. 0 in both makes the challenge free.
   - **Who can see it** and **How players move through the puzzles** — see below.
3. Click **Create**.

After creation, you'll land on the **Details** tab where you can configure the rest.

## Editing a Challenge

Each challenge has six sub-pages accessible via tabs at the top:

### Details

The main configuration page. Fields include:

- **Name / Slug** — Core identity.
- **Who can see it** — **Status** (Draft, Published, Archived) and the **Switched on** toggle. A challenge is public only when it is Published and switched on. Otherwise it is left off every public list, cannot be enrolled in, and its page returns 404, except for staff and players already enrolled. A bundle containing it is hidden too.
- **How players move through the puzzles** — Puzzle order, skips allowed, and wrong moves before "Show solution" (3 when empty).
- **Puzzle Count** — Auto-calculated from attached puzzles. You can't edit this directly.
- **Pricing** — USD and MYR prices displayed on the storefront. Setting a price to 0 while at least one price is set and every set price is 0 makes the challenge free (`Challenge::isFree()`): it earns the digital sticker only and its public page drops the medal and shipping copy.
- **Meta Title / Meta Description** — SEO fields for the challenge page.
- **Description** — The short summary text.
- **Visual Assets** — Upload poster image, medal artwork, medal gallery images, and sticker artwork.
- **Medal / Fulfillment** — Physical dimensions (weight, length, width, height) used for shipping calculations.
- **Medal Inventory** — Stock on hand, reorder threshold, and reorder quantity for physical medals.

### Content

Rich content for the challenge detail page, managed with a block editor:

- **Content Blocks** — Headings, paragraphs, lists, and delimiters rendered on the public challenge page.
- **Image Gallery** — Additional images displayed in a grid below the main content.
- **Videos** — YouTube or Vimeo links embedded on the page.
- **Terms & Conditions** — Shown in a collapsible section at the bottom.

### Puzzles

A table of all puzzles attached to this challenge. Each puzzle has a Lichess ID, rating, themes, and a sequence number.

- **Attach Puzzles** — Opens a dedicated page to browse and add puzzles from the Lichess database.
- **Randomize Sequence** — Shuffles the puzzle order randomly.
- **Sort Rating ASC/DESC** — Orders puzzles by rating (easiest-first or hardest-first).
- **Drag to reorder** — Manually reorder puzzles by dragging rows.
- **Click a row** — Opens a chess board preview on the right side showing the puzzle position and solution moves.
- **Detach** — Remove individual puzzles or bulk-detach selected ones.

### Players

A list of all enrolled users with their progress:

- **Player name and email** — Searchable.
- **Challenge Start Date** — When they enrolled.
- **Status** — Active, completed, or pending.
- **Progress** — Shows solved count, total puzzles, and percentage (e.g. "45 / 100 (45%)").

### Medal Status

Tracks the fulfillment lifecycle for each completed player:

- **Player / Email** — Who it is.
- **Progress** — Completion percentage as a badge.
- **Address** — The shipping address on file.
- **Shipment Status** — Editable inline: Pending → Ready to Ship → Shipped → Delivered. Setting to Shipped auto-records the timestamp.
- **Courier / Tracking # / Tracking URL** — Editable inline. Fill these in when dispatching.
- **Filters** — Filter by shipment status or completion bucket (Almost Complete 80%+, Fully Complete 100%).

### Analytics

Performance metrics for the challenge with a configurable date range:

- **Sign Ups Chart** — A line chart showing daily enrollments over the selected period.
- **KPI Snapshot** — Total players, estimated USD revenue, completed count, and average puzzles completed per player.

## Challenge List Table

The main Challenges page shows a table with:

- Name, description, medal/sticker artwork thumbnails, pricing (USD/MYG), puzzle count, and whether each challenge is public (or why it is hidden).
- Columns are toggleable — click the column toggle to show/hide description, slug, or timestamps.
- Each row has a **Manage** dropdown with quick links to Details, Analytics, Content, Puzzles, Players, and Medal Status.
- Bulk delete is available via checkboxes.

## Related Files

- `app/Filament/Resources/Challenges/ChallengeResource.php` — Resource definition, routes, and sub-navigation
- `app/Filament/Resources/Challenges/Schemas/ChallengeForm.php` — Create form schema
- `app/Filament/Resources/Challenges/Pages/EditChallenge.php` — Details tab
- `app/Filament/Resources/Challenges/Pages/ChallengeContent.php` — Content tab
- `app/Filament/Resources/Challenges/Pages/ChallengePuzzles.php` — Puzzles tab
- `app/Filament/Resources/Challenges/Pages/ChallengePlayers.php` — Players tab
- `app/Filament/Resources/Challenges/Pages/ChallengeMedalStatus.php` — Medal Status tab
- `app/Filament/Resources/Challenges/Pages/ChallengeAnalytics.php` — Analytics tab
- `app/Filament/Resources/Challenges/Tables/ChallengesTable.php` — List table configuration

## Image Upload Storage

All artwork uploaded in the admin panel (poster images, medal artwork, sticker artwork, image gallery, Editor.js content blocks) is stored in the `public` disk under `artworks/challenges/...`. Final paths:

| Field                       | Storage path                                |
| :-------------------------- | :------------------------------------------ |
| Poster image                | `storage/app/public/artworks/challenges/posters/`  |
| Medal artwork               | `storage/app/public/artworks/medals/`                |
| Medal images (gallery)      | `storage/app/public/artworks/medals/gallery/`        |
| Sticker artwork             | `storage/app/public/artworks/stickers/`              |
| Image gallery (Content tab) | `storage/app/public/artworks/challenges/gallery/`    |
| Editor.js content images    | `storage/app/public/artworks/challenges/content/YYYY/MM/` |

> **Production note (July 11, 2026):** Livewire (which Filament uses for file uploads) requires a dedicated `livewire-tmp` disk. The `config/filesystems.php` defines it at `storage/app/private/livewire-tmp/` and the `LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK` env var must be set to `livewire-tmp` in any environment where uploads occur. See `DEPLOYMENT.md` §8.1 for details.
