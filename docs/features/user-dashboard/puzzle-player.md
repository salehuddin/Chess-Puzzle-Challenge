# Puzzle Player

The puzzle player is the interactive chess board where players solve puzzles to progress through a challenge. It's the core gameplay experience.

## Board

- The board is rendered with **cm-chessboard** (MIT licence) and the **Wikimedia chess piece set** (CC BY-SA 3.0, credited in the project).
- Chessground and the Staunty piece set are not used or shipped.
- A promotion move opens a piece picker: the player chooses the promotion piece, and a wrong piece counts as a wrong move.
- A wrong move costs nothing, names no piece and no square, and does not cover the board.
- Hints and wrong moves are recorded accurately on the player's account.

## How It Works

1. The player opens a challenge they're enrolled in (only the signed-in owner of an `active` or `completed` enrollment can open it).
2. The chess board loads the current puzzle position.
3. The player plays a move. **Any legal checkmate solves the puzzle**, even when it is not the stored solution move. Otherwise the stored move is required.
4. A solve is saved to the account immediately, and the mode's order rule decides which puzzle loads next.
5. Solving the last puzzle completes the challenge immediately; there is no separate "Complete Challenge" step.

## Solving and Help

- **Hints are free.** The hint button helps the player without any penalty, and helps never stop a puzzle counting as solved.
- **Show solution** is offered in **every** navigation mode after a number of wrong moves: `autosolve_threshold` when the challenge sets it, otherwise **3**. A shown solution still counts as the puzzle being solved (`solved_with_help`).
- Skip tokens remain available only in the skip-token mode; `skip-denied` is shown when the player is out of tokens.
- Theme tags for a puzzle are shown only after it is solved.
- There are **no proof tokens** and no client-held completion tokens. The signed-in owner of an active enrollment may mark a puzzle of that challenge solved within the mode's order rule; repeating the action is harmless.

## Progress and Completion

- Solved puzzles are saved to the account as soon as they are solved.
- A progress bar and the puzzle grid show solved / total puzzles.
- When all puzzles are solved:
  1. Enrollment status becomes `completed` and `completed_at` is recorded.
  2. A `Sticker` record is created for the player.
  3. A `Fulfillment` record is created with status `pending` **only when the challenge awards a medal** (`Enrollment::earnsMedal()`): a paid challenge, an enrollment whose order item `line_total` is above 0, or one whose fulfillment record already exists. A **free challenge earns the digital sticker only**.
  4. A `Review` record is created with status `pending`.
  5. The player sees the completion card (confetti respecting `prefers-reduced-motion`, stats, sticker badge, piece-rating CTA, review form, share buttons). The medal CTA is shown only when the enrollment earns a medal.
- Solving the last puzzle does this automatically — the player does not press a separate completion button.

## Free challenges

A challenge is **free** when at least one price is set and every price that is set is `0` (`Challenge::isFree()`). A free challenge earns a **digital sticker only**; it does not promise or create a physical medal.

Enrolling in a free challenge **unlocks it at once and opens the play screen, with no checkout**, even while online payment is closed. Paid challenges still require payment before the play screen opens. On the challenge page the button is "Start for free" for signed-in players and "Get started" for guests, with "Free to play. No payment needed."

## Access Control

- Only the enrolled user can access the puzzle player (enforced by `user_id` check).
- The enrollment must be `active` or `completed` — pending or other statuses are blocked.
- Every solve action requires the signed-in owner of an active enrollment on that challenge and the challenge's mode/order rule.

## Related Files

- `app/Livewire/PuzzlePlayer.php` — The Livewire component with game logic, solve/hint/attempt/skip actions, and completion handling
- `resources/views/livewire/puzzle-player.blade.php` — The player template
- `resources/js/puzzle-*.js`, `resources/js/board/**` — Board and play-screen scripts (cm-chessboard)
- `resources/views/components/challenge/piece-rating.blade.php` — Chess-piece rating selector (pawn → queen)
- `resources/views/layouts/play.blade.php` — Play-screen layout
- `routes/web.php` — Route: `/play/{enrollment}`
