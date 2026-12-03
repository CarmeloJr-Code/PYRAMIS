<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::storefront')] #[Title('Purple Yam Malaybalay')] class extends Component {
    //
}; ?>

<div class="flex flex-col gap-10">
    {{-- Kept short, so the products are in view as soon as the page opens. --}}
    <section class="flex flex-col gap-4 rounded-2xl bg-orchid-800 px-6 py-6 text-white sm:px-10 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-col gap-1">
            <p class="text-xs font-medium tracking-[0.2em] text-orchid-200 uppercase">{{ __('Home made since 2013') }}</p>

            <h1 class="text-2xl leading-tight font-semibold tracking-tight sm:text-3xl">
                {{ __('Ube cakes and pastries, baked in Malaybalay.') }}
            </h1>

            <p class="text-sm text-orchid-100">
                {{ __('Pre-order and pick up at the outlet nearest you. No account required.') }}
            </p>
        </div>

        {{-- A plain GET form: the menu below reads ?q= and does the searching. --}}
        <form action="{{ route('home') }}#menu" method="get" role="search" class="flex w-full flex-col gap-2 sm:flex-row lg:max-w-md">
            <label for="menu-search" class="sr-only">{{ __('Search the menu') }}</label>
            <input
                id="menu-search"
                type="search"
                name="q"
                value="{{ request()->query('q') }}"
                placeholder="{{ __('Search for a cake, a pastry, a size…') }}"
                class="min-w-0 flex-1 rounded-lg border border-white/20 bg-white px-4 py-2.5 text-sm text-snow-800 placeholder:text-snow-400 focus:outline-2 focus:outline-orchid-300"
            >
            <button type="submit" class="rounded-lg bg-orchid-600 px-5 py-2.5 text-sm font-semibold text-white ring-1 ring-white/30 transition hover:bg-orchid-500">
                {{ __('Search') }}
            </button>
        </form>
    </section>

    {{-- The whole menu, straight under the banner: the same component as the
         menu page, so filters and stock behave the same in both. The banner
         above is its search box here. --}}
    <section id="menu" class="scroll-mt-24">
        <livewire:pages::storefront.products :embedded="true" />
    </section>

    <section class="flex flex-col gap-6">
        <h2 class="text-2xl font-semibold tracking-tight">{{ __('How ordering works') }}</h2>

        <ol class="grid gap-4 sm:grid-cols-3">
            @foreach ([
                ['1', __('Choose your cake'), __('Pick a product and the size you need. Prices are per size.')],
                ['2', __('Tell us the details'), __('Fill in a short form when you order — no account to create.')],
                ['3', __('Pick it up'), __('Choose a pickup outlet and collect your order there.')],
            ] as [$step, $heading, $body])
                <li class="flex flex-col gap-2 rounded-xl border border-snow-200 bg-white p-6">
                    <span class="flex size-8 items-center justify-center rounded-full bg-orchid-100 text-sm font-semibold text-orchid-700">{{ $step }}</span>
                    <span class="font-semibold">{{ $heading }}</span>
                    <span class="text-sm text-snow-500">{{ $body }}</span>
                </li>
            @endforeach
        </ol>
    </section>
</div>
