{{-- Board theme picker: hidden until resources/js/theme-picker.js runs, so it never shows without JS.
     Keep this element inside wire:ignore on Livewire pages: its open state and radios are client-side only. --}}
@php
    $boardThemes = [
        ['key' => 'classic', 'label' => 'Classic', 'light' => '#ececea', 'dark' => '#a3a3a0'],
        ['key' => 'wood', 'label' => 'Wood', 'light' => '#ecd9b9', 'dark' => '#ae7d55'],
        ['key' => 'ocean', 'label' => 'Ocean', 'light' => '#dfe7f0', 'dark' => '#5f7f9f'],
    ];
@endphp

<div {{ $attributes->class('min-w-0') }} wire:ignore>
    <details data-board-theme-picker hidden class="group rounded-xl bg-white ring-1 ring-neutral-900/10">
        <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-2 rounded-xl px-3 py-1.5 text-sm font-semibold text-neutral-900 hover:bg-neutral-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 [&::-webkit-details-marker]:hidden">
            <span>Board theme: <span data-theme-current>Classic</span></span>
            <svg class="h-4 w-4 shrink-0 transition-transform group-open:rotate-180 motion-reduce:transition-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </summary>

        <fieldset class="border-t border-neutral-200 px-2 pb-2 pt-2">
            <legend class="sr-only">Board theme</legend>
            <div class="grid gap-1.5">
                @foreach ($boardThemes as $theme)
                    <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg px-2 py-1 ring-1 ring-neutral-200 hover:bg-neutral-50 has-[:checked]:bg-neutral-50 has-[:checked]:ring-2 has-[:checked]:ring-neutral-900 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-neutral-900">
                        <input type="radio" name="board-theme" value="{{ $theme['key'] }}" class="peer sr-only" @checked($theme['key'] === 'classic')>
                        <span aria-hidden="true" class="relative grid h-9 w-12 shrink-0 grid-cols-2 overflow-hidden rounded-md ring-1 ring-neutral-900/15">
                            <span style="background-color: {{ $theme['light'] }}"></span>
                            <span style="background-color: {{ $theme['dark'] }}"></span>
                            <span data-theme-piece="{{ $theme['key'] }}" class="absolute inset-0 grid place-items-center"></span>
                        </span>
                        <span class="min-w-0 flex-1 text-sm font-semibold text-neutral-900">{{ $theme['label'] }}</span>
                        <svg class="hidden h-4 w-4 shrink-0 text-neutral-900 peer-checked:block" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                    </label>
                @endforeach
            </div>
        </fieldset>
    </details>
</div>
