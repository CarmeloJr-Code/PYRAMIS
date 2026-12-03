<?php

use App\Models\Category;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::storefront')] #[Title('Purple Yam Malaybalay')] class extends Component {
    /**
     * Categories that have something to show, each with how many cards it
     * puts on the menu — one per size, sold out or not, of its active products.
     *
     * @return Collection<int, Category>
     */
    #[Computed]
    public function categories(): Collection
    {
        return Category::query()
            ->whereHas('products', fn ($query) => $query->where('is_active', true))
            ->withCount(['variants' => fn ($query) => $query->where('products.is_active', true)])
            ->orderBy('name')
            ->get();
    }
}; ?>

<div class="flex flex-col gap-16">
    <section class="flex flex-col items-start gap-6 rounded-2xl bg-orchid-800 px-8 py-14 text-white sm:px-14">
        <p class="text-xs font-medium tracking-[0.2em] text-orchid-200 uppercase">{{ __('Home made since 2013') }}</p>

        <h1 class="max-w-2xl text-4xl leading-tight font-semibold tracking-tight sm:text-5xl">
            {{ __('Ube cakes and pastries, baked in Malaybalay.') }}
        </h1>

        <p class="max-w-xl text-lg text-orchid-100">
            {{ __('Browse the menu, pre-order what you need, and pick it up at the outlet nearest you. No account required.') }}
        </p>

        {{-- A plain GET form: the menu below reads ?q= and does the searching. --}}
        <form action="{{ route('home') }}#menu" method="get" role="search" class="flex w-full max-w-xl flex-col gap-3 sm:flex-row">
            <label for="menu-search" class="sr-only">{{ __('Search the menu') }}</label>
            <input
                id="menu-search"
                type="search"
                name="q"
                placeholder="{{ __('Search for a cake, a pastry, a size…') }}"
                class="min-w-0 flex-1 rounded-lg border border-white/20 bg-white px-4 py-3 text-sm text-snow-800 placeholder:text-snow-400 focus:outline-2 focus:outline-orchid-300"
            >
            <button type="submit" class="rounded-lg bg-orchid-600 px-5 py-3 text-sm font-semibold text-white ring-1 ring-white/30 transition hover:bg-orchid-500">
                {{ __('Search') }}
            </button>
        </form>
    </section>

    @if ($this->categories->isNotEmpty())
        <section class="flex flex-col gap-6">
            <h2 class="text-2xl font-semibold tracking-tight">{{ __('What we bake') }}</h2>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($this->categories as $category)
                    {{-- Opens the menu below, already narrowed to this category. --}}
                    <a
                        href="{{ route('home', ['category' => $category->slug]) }}#menu"
                        class="flex flex-col overflow-hidden rounded-xl border border-snow-200 bg-white transition hover:border-orchid-300"
                    >
                        <img src="{{ $category->imageUrl() }}" alt="" width="400" height="300" loading="lazy" class="aspect-4/3 w-full border-b border-snow-200 object-cover">

                        <span class="flex flex-col gap-2 p-6">
                            <span class="font-semibold text-orchid-700">{{ $category->name }}</span>
                            <span class="text-sm text-snow-500">
                                {{ trans_choice('{1} :count product|[2,*] :count products', $category->variants_count, ['count' => $category->variants_count]) }}
                            </span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- The whole menu, right on the landing page: the same component as the
         menu page, so search, filters and stock behave the same in both. --}}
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
