{{--
    Shell of a trust page.

    Props:
        page  (string) — key of App\Support\Legal::PAGES.
        title (string)
        draft (bool)   — only staff can reach a draft.
--}}
@props(['page', 'title', 'draft' => false])

<x-marketing-layout :title="$title.' — '.config('app.name')">
    <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
        @if($draft)
            <div role="status" class="mb-8 rounded-2xl border-l-4 border-brand bg-neutral-50 p-5 ring-1 ring-neutral-900/10">
                <p class="font-bold text-neutral-900">Draft, not public</p>
                <p class="mt-1 text-sm text-neutral-600">
                    Only staff can see this page.
                    @if(($missing = \App\Support\Legal::missing($page)) !== [])
                        Still missing: {{ implode(', ', array_map(fn ($key) => \App\Support\Legal::FIELDS[$key]['label'], $missing)) }}.
                    @else
                        Nothing is missing. Set LEGAL_PUBLISHED to true when you have checked the text.
                    @endif
                </p>
                @if(($optional = array_filter(\App\Support\Legal::OPTIONAL, fn ($key) => \App\Support\Legal::value($key) === null)) !== [])
                    <p class="mt-1 text-sm text-neutral-600">Optional, will be left out if empty: {{ implode(', ', array_map(fn ($key) => \App\Support\Legal::FIELDS[$key]['label'], $optional)) }}.</p>
                @endif
                @if($confirm = \App\Support\Legal::PAGES[$page]['confirm'] ?? [])
                    <p class="mt-3 text-sm font-semibold text-neutral-900">Please confirm these choices in the text:</p>
                    <ul class="list-disc pl-5 text-sm text-neutral-600">
                        @foreach($confirm as $choice)
                            <li>{{ $choice }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif

        <x-ui.page-header :title="$title" />

        @if(in_array('effective_date', \App\Support\Legal::PAGES[$page]['needs'], true))
            <p class="mb-8 text-sm text-neutral-600">Effective from: <x-legal.value field="effective_date" /></p>
        @endif

        <div class="space-y-8 break-words leading-relaxed text-neutral-700 [&_a]:underline [&_h2]:mb-2 [&_h2]:text-xl [&_h2]:font-bold [&_h2]:text-neutral-900 [&_li]:mt-1 [&_p]:mt-2 [&_ul]:mt-2 [&_ul]:list-disc [&_ul]:pl-5">
            {{ $slot }}
        </div>
    </div>
</x-marketing-layout>
