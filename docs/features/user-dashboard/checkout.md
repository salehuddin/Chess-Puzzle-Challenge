# Checkout

The checkout page handles payment for challenge and bundle purchases. Online card payment isn't available yet: no card details are collected, and the only way to pay is the sandbox button used for development and demos.

## Flow

1. A player clicks "Enroll now" on a challenge or "Buy bundle" on a bundle.
2. If not logged in, they're redirected to register or log in first.
3. An order is created with status `pending`.
4. If online payment is open, the player lands on the checkout page showing their order summary. When payment is closed, a new order goes to the dashboard with a message that the order was saved but online payment is not open yet.
5. With sandbox mode on, they press the sandbox pay button. Opening a pending order while payment is closed shows the "not open yet" page ("Online payment isn't open yet. Your order is saved.") with no pay button.
6. On success, the order status changes to `paid` and enrollments are generated.

## Payment Methods

- **Online card payment** — Not available yet.
- **Sandbox Mode** — A dummy "Pay" button for development and demos. No real money is charged. Enabled/disabled in Settings → Payments. Never available in production; while it is off, buyers are told online payment is not open yet and their order stays pending.

## Order Summary

The checkout page shows:
- The items being purchased (challenge name or bundle name), with the SKU as secondary text.
- The total amount in the order's own currency (for example `RM 79.90` or `USD 19.99`), never converted.
- What happens next: the purchase unlocks once payment succeeds, and the medal is requested after finishing.
- In sandbox mode, a "Test mode" badge and the pay button. While sandbox is off, a notice and a link back to the dashboard replace the pay button.

## After Payment

Once payment is confirmed:
1. Order status → `paid`.
2. Enrollment records are created for each challenge in the order.
3. If it's a bundle, enrollments are created for all challenges in the bundle.
4. The player is redirected to their dashboard or order tracking page.

## Related Files

- `app/Http/Controllers/CheckoutController.php` — The checkout controller
- `resources/views/checkout/show.blade.php` — The checkout template
- `routes/web.php` — Route: `/checkout/{order}`
