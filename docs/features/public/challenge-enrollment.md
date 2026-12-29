# Challenge Enrollment

The challenge enrollment flow handles creating an order and enrollment when a player decides to join a challenge.

## Flow

1. Player clicks "Enroll now" on a challenge detail page.
2. If not logged in, they're redirected to register (with a redirect back to the enrollment endpoint).
3. If already enrolled, they're redirected to the puzzle player (if active) or order tracking (if pending).
4. An order is created:
   - **Free challenges** — Enrolling unlocks the challenge at once and opens the play screen, with no checkout, even while online payment is closed. No payment is needed.
   - **Admin users** — Order is created with status `paid` (instant enrollment, no payment needed).
   - **Regular users on paid challenges** — Order is created with status `pending`.
5. An enrollment is created linked to the order item.
6. If sandbox payment mode is enabled (paid challenges), the player is redirected to the checkout page.
7. Otherwise, the player is redirected to their dashboard (paid) or the play screen (free).

## Admin Enrollment

Admin users bypass payment entirely. When an admin clicks "Enroll now":
- The order is created as `paid`.
- The enrollment is created as `active`.
- The player is redirected directly to the puzzle player.

## Free Challenges

A free challenge (at least one price set and every price set 0) earns a digital sticker only. **Enrolling in a free challenge unlocks it at once and opens the play screen, with no checkout**, even while online payment is closed; paid challenges still need payment.

On a free challenge's page the button is **"Start for free"** for signed-in players and **"Get started"** for guests, with "Free to play. No payment needed." A player who has an old unpaid order for a free challenge also sees "Start for free" linking to the enroll route rather than "Complete payment". Players already enrolled keep their usual states (Continue playing when active, View details when completed).

## Duplicate Prevention

If a player tries to enroll in a challenge they're already enrolled in:
- **Active enrollment** → Redirected to the puzzle player.
- **Free challenge with a pending/unpaid old order** → Unlocked at once and redirected to the puzzle player.
- **Other statuses** → Redirected to order tracking.

## Related Files

- `app/Http/Controllers/ChallengeEnrollmentController.php` — The enrollment controller
- `routes/web.php` — Route: `/challenges/{challenge}/enroll`
