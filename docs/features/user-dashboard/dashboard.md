# User Dashboard

The user dashboard is the main hub for logged-in players. It shows their challenge enrollments, progress, and order history. Earned stickers live in the [Hall of Fame](hall-of-fame.md).

## Tabs

The dashboard has two tabs: **Challenges** and **Orders**. Arrow keys move between them. An unknown tab value (including the old `collection`) falls back to Challenges.

### Challenges

In this order:

1. **Medals to claim**: one row per completed challenge whose medal has not been requested. This is the only place on the dashboard with the "Request medal" action.
2. **In progress**: most recently played first. Shows a progress bar, solved/total puzzles, "Continue playing" (or "Start challenge") and "View details".
3. **Awaiting payment**: orders not yet paid, with "Complete payment".
4. **Completed**: each card has a status badge: Medal to claim, Being prepared, Shipped, Delivered or Completed. Shipped medals with a tracking link show "Track package".

Cards show the challenge poster (or medal artwork) as a thumbnail when available. A section with one card uses a wide layout.

### Orders

Every order placed by the player:

- Order number and date
- Status badge (Pending, Paid, Failed, Refunded)
- Total and line totals in the order's own currency (never converted)
- Items with SKU, quantity and linked enrollments

## Related Files

- `app/Livewire/Dashboard.php`: the Livewire component
- `resources/views/livewire/dashboard.blade.php`: the template
- `routes/web.php`: route definition
