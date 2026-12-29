# Hall of Fame

The Hall of Fame is the signed-in player's own sticker collection. It is private to that player and is the only collection page.

## What It Shows

- A "x of y collected" count.
- Earned stickers first, newest first, in full colour with the date earned.
- Locked stickers, muted, with their names and a "View challenge" link.

The list covers all public (published and switched on) challenges, plus any hidden challenge whose sticker the player already earned. Medals are not shown here; medal status is on the dashboard and each challenge status page.

## How Stickers Are Earned

Solving every puzzle in a challenge creates a sticker record with `unlocked_at` set, saved at once when the final puzzle is solved. Records without `unlocked_at` count as locked. Every challenge (paid or free) earns the digital sticker; free challenges earn the sticker only and no physical medal. Enrolling in a free challenge unlocks it at once and opens the play screen, with no checkout, even while online payment is closed; paid challenges still need payment.

## Related Files

- `app/Livewire/HallOfFame.php`: the Livewire component
- `resources/views/livewire/hall-of-fame.blade.php`: the template
- `routes/web.php`: route `/hall-of-fame`
