<?php

namespace App\Livewire;

use App\Models\Enrollment;
use App\Models\Fulfillment;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

class MedalRequest extends Component
{
    #[Locked]
    public Enrollment $enrollment;

    #[Locked]
    public $challenge;

    #[Locked]
    public ?Fulfillment $fulfillment = null;

    #[Locked]
    public bool $alreadyRequested = false;

    public string $addressLine1 = '';

    public string $addressLine2 = '';

    public string $city = '';

    public string $state = '';

    public string $postcode = '';

    public string $country = '';

    public bool $saveToProfile = true;

    public function mount(Enrollment $enrollment): void
    {
        $this->enrollment = $enrollment;
        $this->guardPlayer();

        if ($reason = $enrollment->lockedReason()) {
            session()->flash('status', $reason);
            $this->redirect(route('enrollments.show', $enrollment));

            return;
        }

        $this->challenge = $enrollment->challenge()->withCount('puzzles')->first();
        $this->fulfillment = Fulfillment::where('enrollment_id', $enrollment->id)->first();

        if (! $enrollment->earnsMedal()) {
            $this->refuseStickerOnly();

            return;
        }

        if ($this->fulfillment && $this->fulfillment->status !== 'pending') {
            $this->alreadyRequested = true;
        }

        $this->prefillAddress();
    }

    /**
     * Checked on every request: the player may have switched accounts.
     */
    public function hydrate(): void
    {
        $this->guardPlayer();

        abort_if($this->enrollment->lockedReason() !== null, 403);
    }

    private function guardPlayer(): void
    {
        abort_unless(
            auth()->id() !== null
                && auth()->id() === $this->enrollment->user_id
                && $this->enrollment->status === 'completed',
            403,
        );
    }

    protected function prefillAddress(): void
    {
        $user = auth()->user();

        $snapshot = $this->fulfillment?->address_snapshot;

        if (is_array($snapshot) && ! empty(array_filter($snapshot))) {
            $this->addressLine1 = (string) ($snapshot['address_line1'] ?? '');
            $this->addressLine2 = (string) ($snapshot['address_line2'] ?? '');
            $this->city = (string) ($snapshot['city'] ?? '');
            $this->state = (string) ($snapshot['state'] ?? '');
            $this->postcode = (string) ($snapshot['postcode'] ?? '');
            $this->country = (string) ($snapshot['country'] ?? '');

            return;
        }

        $this->addressLine1 = (string) ($user->address_line1 ?? '');
        $this->addressLine2 = (string) ($user->address_line2 ?? '');
        $this->city = (string) ($user->city ?? '');
        $this->state = (string) ($user->state ?? '');
        $this->postcode = (string) ($user->postcode ?? '');
        $this->country = (string) ($user->country ?? '');
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'addressLine1' => ['required', 'string', 'max:255'],
            'addressLine2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'state' => ['required', 'string', 'max:255'],
            'postcode' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'max:255'],
        ];
    }

    protected function refuseStickerOnly(): void
    {
        session()->flash('status', $this->enrollment->challenge->awardsMedal()
            ? 'There is no medal request for this enrollment.'
            : 'This free challenge earns a digital sticker only, so there is no medal to request.');

        $this->redirect(route('enrollments.show', $this->enrollment));
    }

    public function requestMedal(): void
    {
        if (! $this->enrollment->earnsMedal()) {
            $this->refuseStickerOnly();

            return;
        }

        $validated = $this->validate();

        $requested = DB::transaction(function () use ($validated): bool {
            // Read again under lock: staff, or another tab, may have moved it on.
            Enrollment::query()->lockForUpdate()->findOrFail($this->enrollment->id);
            $fulfillment = Fulfillment::where('enrollment_id', $this->enrollment->id)->lockForUpdate()->first()
                ?? new Fulfillment(['enrollment_id' => $this->enrollment->id]);

            if ($fulfillment->exists && $fulfillment->status !== 'pending') {
                $this->fulfillment = $fulfillment;
                $this->alreadyRequested = true;

                return false;
            }

            $user = auth()->user();

            if ($this->saveToProfile) {
                $user->address_line1 = $validated['addressLine1'];
                $user->address_line2 = $validated['addressLine2'];
                $user->city = $validated['city'];
                $user->state = $validated['state'];
                $user->postcode = $validated['postcode'];
                $user->country = $validated['country'];
                $user->save();
            }

            $addressSnapshot = [
                'address_line1' => $validated['addressLine1'],
                'address_line2' => $validated['addressLine2'],
                'city' => $validated['city'],
                'state' => $validated['state'],
                'postcode' => $validated['postcode'],
                'country' => $validated['country'],
            ];

            $fulfillment->status = 'ready_to_ship';
            $fulfillment->address_snapshot = $addressSnapshot;
            $fulfillment->save();

            $this->fulfillment = $fulfillment->fresh();
            $this->alreadyRequested = true;

            return true;
        });

        if ($requested) {
            $this->dispatch('medal-requested');
        }

        $this->redirect(route('dashboard'), navigate: true);
    }

    public function requestLater(): void
    {
        $this->redirect(route('dashboard'), navigate: true);
    }

    #[Layout('layouts.app')]
    public function render()
    {
        return view('livewire.medal-request');
    }
}
