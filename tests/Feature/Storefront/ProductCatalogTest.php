<?php

namespace Tests\Feature\Storefront;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class ProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Build an active product with one available size.
     */
    protected function product(string $name, ?Category $category = null): Product
    {
        $product = Product::factory()->create([
            'name' => $name,
            'slug' => str($name)->slug()->value(),
            'category_id' => $category?->id ?? Category::factory(),
        ]);

        ProductVariant::factory()->for($product)->create([
            'name' => 'Round',
            'price' => '460.00',
        ]);

        return $product;
    }

    public function test_a_guest_can_browse_the_catalogue(): void
    {
        $this->product('Ube Custard Cake');

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSeeText('Ube Custard Cake')
            ->assertSeeText('460.00');
    }

    public function test_every_size_gets_its_own_card_on_the_menu(): void
    {
        $product = Product::factory()->create(['name' => 'Chocolate Cake', 'slug' => 'chocolate-cake']);
        $small = ProductVariant::factory()->for($product)->create(['name' => 'Small', 'price' => '350.00']);
        $large = ProductVariant::factory()->for($product)->create(['name' => 'Large', 'price' => '900.00']);
        $tincan = ProductVariant::factory()->for($product)->unavailable()->create(['name' => 'Tincan', 'price' => '120.00']);

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSeeHtmlInOrder([
                'href="'.route('products.show', ['product' => $product, 'size' => $tincan->id]).'"', 'Tincan Chocolate Cake', '120.00', 'Sold out',
                'href="'.route('products.show', ['product' => $product, 'size' => $small->id]).'"', 'Small Chocolate Cake', '350.00',
                'href="'.route('products.show', ['product' => $product, 'size' => $large->id]).'"', 'Large Chocolate Cake', '900.00',
            ])
            ->assertDontSeeText('from');
    }

    public function test_a_menu_card_names_the_size_and_product_on_one_line(): void
    {
        $cakes = Category::factory()->create(['name' => 'Chocolate Cakes', 'slug' => 'chocolate-cakes']);
        $merchandise = Category::factory()->create(['name' => 'Merchandise', 'slug' => 'merchandise']);
        $cake = Product::factory()->for($cakes)->create(['name' => 'Chocolate Cake', 'slug' => 'chocolate-cake']);
        $bag = Product::factory()->for($merchandise)->create(['name' => 'Tote Bag', 'slug' => 'tote-bag']);

        ProductVariant::factory()->for($cake)->create(['name' => 'Heart (6" dia)']);
        ProductVariant::factory()->for($cake)->create(['name' => 'Messy Cup (12 oz)']);
        ProductVariant::factory()->for($bag)->create(['name' => 'Large (1 large cake)']);

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSeeText('Heart (6") Chocolate Cake')
            ->assertSeeText('Messy Cup (12 oz) Chocolate Cake')
            ->assertSeeText('Tote Bag Large (1 large cake)')
            ->assertDontSeeText('6" dia');
    }

    public function test_a_size_card_opens_a_page_about_that_size_alone(): void
    {
        $product = Product::factory()->create(['name' => 'Chocolate Cake', 'slug' => 'chocolate-cake']);
        $small = ProductVariant::factory()->for($product)->create(['name' => 'Small', 'price' => '350.00']);
        $large = ProductVariant::factory()->for($product)->create(['name' => 'Large', 'price' => '900.00']);

        // Asked for both ways round, so neither can pass by being the default.
        foreach ([[$small, $large], [$large, $small]] as [$shown, $other]) {
            $this->get(route('products.show', ['product' => $product, 'size' => $shown->id]))
                ->assertOk()
                ->assertSeeText('Chocolate Cake - '.config('app.name'))
                ->assertSeeText($shown->name)
                ->assertSeeText(number_format((float) $shown->price, 2))
                ->assertDontSeeText($other->name)
                ->assertDontSeeText(number_format((float) $other->price, 2))
                ->assertDontSeeHtml('type="radio"')
                ->assertSee(route('products.index', ['q' => 'Chocolate Cake']), false)
                ->assertSeeText('See the other sizes');
        }
    }

    public function test_adding_to_the_order_puts_the_size_on_the_page_in_the_cart(): void
    {
        $product = Product::factory()->create(['name' => 'Chocolate Cake', 'slug' => 'chocolate-cake']);
        ProductVariant::factory()->for($product)->create(['name' => 'Small']);
        $large = ProductVariant::factory()->for($product)->create(['name' => 'Large']);

        Livewire::withQueryParams(['size' => $large->id])
            ->test('pages::storefront.product', ['product' => $product])
            ->assertSet('variantId', $large->id)
            ->call('addToOrder', 'later')
            ->assertRedirect(route('order'));

        $this->assertSame([$large->id => 1], session('cart'));
        $this->assertSame('later', session('cart_pickup'));
    }

    public function test_the_size_on_the_page_cannot_be_swapped_from_the_browser(): void
    {
        $product = Product::factory()->create(['name' => 'Chocolate Cake', 'slug' => 'chocolate-cake']);
        $round = ProductVariant::factory()->for($product)->create(['name' => 'Round']);
        $elsewhere = ProductVariant::factory()->create();

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::withQueryParams(['size' => $round->id])
            ->test('pages::storefront.product', ['product' => $product])
            ->set('variantId', $elsewhere->id);
    }

    public function test_without_a_size_of_its_own_the_page_shows_the_first_that_can_be_sold(): void
    {
        $product = Product::factory()->create(['name' => 'Chocolate Cake', 'slug' => 'chocolate-cake']);
        ProductVariant::factory()->for($product)->unavailable()->create(['name' => 'Tincan']);
        $round = ProductVariant::factory()->for($product)->create(['name' => 'Round']);
        $elsewhere = ProductVariant::factory()->create();

        foreach ([null, $elsewhere->id, 'abc'] as $size) {
            Livewire::withQueryParams(array_filter(['size' => $size]))
                ->test('pages::storefront.product', ['product' => $product])
                ->assertSet('variantId', $round->id)
                ->assertSeeText('Pre-order');
        }
    }

    public function test_a_product_with_no_sizes_offers_nothing_to_order(): void
    {
        $product = Product::factory()->create(['name' => 'Chocolate Cake', 'slug' => 'chocolate-cake']);

        Livewire::test('pages::storefront.product', ['product' => $product])
            ->assertSet('variantId', null)
            ->assertSeeText('There is nothing to order here yet.')
            ->assertDontSeeText('Buy now')
            ->call('addToOrder', 'later')
            ->assertNoRedirect();

        $this->assertNull(session('cart'));
    }

    public function test_the_home_page_lists_categories_that_have_products(): void
    {
        $stocked = Category::factory()->create(['name' => 'Ube Cakes']);
        Category::factory()->create(['name' => 'Empty Shelf']);

        $this->product('Ube Cake', $stocked);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Ube Cakes')
            ->assertDontSeeText('Empty Shelf');
    }

    public function test_the_home_page_counts_every_size_on_the_menu(): void
    {
        $cakes = Category::factory()->create(['name' => 'Ube Cakes']);
        $ube = Product::factory()->for($cakes)->create(['name' => 'Ube Cake', 'slug' => 'ube-cake']);
        $chobe = Product::factory()->for($cakes)->create(['name' => 'Chobe Cake', 'slug' => 'chobe-cake']);
        $withdrawn = Product::factory()->for($cakes)->create(['name' => 'Old Cake', 'slug' => 'old-cake', 'is_active' => false]);

        ProductVariant::factory()->for($ube)->count(2)->create();
        ProductVariant::factory()->for($ube)->unavailable()->create();
        ProductVariant::factory()->for($chobe)->create();
        ProductVariant::factory()->for($withdrawn)->count(5)->create();

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('4 products');
    }

    public function test_the_home_page_shows_each_categorys_illustration(): void
    {
        $this->product('Ube Cake', Category::factory()->create(['name' => 'Ube Cakes', 'slug' => 'ube-cakes']));
        $this->product('Seasonal Roll', Category::factory()->create(['name' => 'Seasonal', 'slug' => 'seasonal']));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(asset('images/categories/ube-cakes.svg'), false)
            ->assertSee(asset('images/product.svg'), false)
            ->assertDontSee('images/categories/seasonal.svg', false);
    }

    public function test_every_category_on_the_menu_board_has_its_own_illustration(): void
    {
        $this->seed(CatalogSeeder::class);

        Category::all()->each(function (Category $category): void {
            $this->assertSame(asset("images/categories/{$category->slug}.svg"), $category->imageUrl(), $category->name);
        });
    }

    public function test_a_product_shows_its_own_illustration(): void
    {
        $product = $this->product('Tote Bag');

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee(asset('images/products/tote-bag.svg'), false);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSeeInOrder([asset('images/products/tote-bag.svg'), '<h1 class=', 'Tote Bag</h1>'], false);
    }

    public function test_a_photographed_product_shows_its_photograph_over_its_drawing(): void
    {
        $product = $this->product('Ube Custard Cake');

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee(asset('images/products/ube-custard-cake.webp'), false)
            ->assertDontSee('images/products/ube-custard-cake.svg', false);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee(asset('images/products/ube-custard-cake.webp'), false);
    }

    public function test_the_pistacio_bar_added_after_the_menu_board_is_photographed(): void
    {
        $this->product('Pistacio Bar', Category::factory()->create(['name' => 'Bars', 'slug' => 'bars']));

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee(asset('images/products/pistacio-bar.webp'), false)
            ->assertDontSee('images/products/pistacio-bar.svg', false);
    }

    public function test_a_size_photographed_on_its_own_shows_its_own_photograph(): void
    {
        $product = Product::factory()->create(['name' => 'Ube Cake', 'slug' => 'ube-cake']);
        $heart = ProductVariant::factory()->for($product)->create(['name' => 'Heart (6" dia)']);
        ProductVariant::factory()->for($product)->create(['name' => 'Messy Cup (8 oz)']);
        $round = ProductVariant::factory()->for($product)->create(['name' => 'Round (7x3)']);

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee(asset('images/products/ube-cake-heart.webp'), false)
            ->assertSee(asset('images/products/ube-cake-messy-cup.webp'), false)
            // The round has no photograph of its own, so it takes the product's.
            ->assertSee(asset('images/products/ube-cake.webp'), false);

        $this->get(route('products.show', ['product' => $product, 'size' => $heart->id]))
            ->assertOk()
            ->assertSee(asset('images/products/ube-cake-heart.webp'), false);

        $this->get(route('products.show', ['product' => $product, 'size' => $round->id]))
            ->assertOk()
            ->assertSee(asset('images/products/ube-cake.webp'), false)
            ->assertDontSee('images/products/ube-cake-heart.webp', false);
    }

    public function test_a_product_without_its_own_illustration_borrows_its_categorys(): void
    {
        $bars = Category::factory()->create(['name' => 'Bars', 'slug' => 'bars']);

        $this->product('Ube Langka Bar', $bars);

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee(asset('images/categories/bars.svg'), false)
            ->assertDontSee('images/products/ube-langka-bar.svg', false);
    }

    public function test_a_product_with_no_illustration_anywhere_falls_back_to_the_generic_one(): void
    {
        $shelf = Category::factory()->create(['name' => 'Seasonal', 'slug' => 'seasonal']);

        $product = $this->product('Ube Langka Bar', $shelf);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee(asset('images/product.svg'), false);
    }

    public function test_every_product_on_the_menu_board_has_its_own_illustration(): void
    {
        $this->seed(CatalogSeeder::class);

        Product::with(['category', 'photo'])->get()->each(function (Product $product): void {
            $this->assertStringStartsWith(asset("images/products/{$product->slug}"), $product->imageUrl(), $product->name);
        });
    }

    public function test_every_size_on_the_menu_board_but_the_tote_bags_is_photographed(): void
    {
        $this->seed(CatalogSeeder::class);

        ProductVariant::with(['product.category', 'product.photo', 'photo'])->get()->each(function (ProductVariant $size): void {
            $url = $size->product->imageUrl($size);

            $size->product->slug === 'tote-bag'
                ? $this->assertSame(asset('images/products/tote-bag.svg'), $url, $size->menuName())
                : $this->assertStringEndsWith('.webp', $url, $size->menuName());
        });
    }

    public function test_each_shape_of_the_layered_cakes_on_the_menu_board_has_a_photograph_of_its_own(): void
    {
        $this->seed(CatalogSeeder::class);

        foreach (['ube-cake', 'chocolate-cake', 'ube-custard-cake'] as $slug) {
            $product = Product::with(['category', 'photo', 'variants.photo'])->where('slug', $slug)->sole();

            $photos = $product->variants->map(fn (ProductVariant $size): string => $product->imageUrl($size));

            // Only the two messy cups, 12 oz and 8 oz, share a photograph.
            $this->assertCount($product->variants->count() - ($slug === 'ube-custard-cake' ? 0 : 1), $photos->unique(), $slug);
        }
    }

    public function test_a_sold_out_size_cannot_be_put_in_the_cart(): void
    {
        $product = Product::factory()->create(['name' => 'Ube Cake', 'slug' => 'ube-cake']);
        ProductVariant::factory()->for($product)->create(['name' => 'Round']);
        $tincan = ProductVariant::factory()->for($product)->unavailable()->create(['name' => 'Tincan']);

        // The card for a sold-out size opens on that size, not on another one.
        Livewire::withQueryParams(['size' => $tincan->id])
            ->test('pages::storefront.product', ['product' => $product])
            ->assertSet('variantId', $tincan->id)
            ->assertSeeText('This size is sold out right now.')
            ->assertDontSeeText('Buy now')
            ->call('addToOrder', 'later')
            ->assertNoRedirect();

        $this->assertNull(session('cart'));
    }

    public function test_an_inactive_product_is_hidden_from_the_catalogue_and_not_reachable(): void
    {
        $product = Product::factory()->inactive()->create([
            'name' => 'Withdrawn Cake',
            'slug' => 'withdrawn-cake',
        ]);
        ProductVariant::factory()->for($product)->create(['name' => 'Round', 'price' => '100.00']);

        $this->get(route('products.index'))
            ->assertOk()
            ->assertDontSeeText('Withdrawn Cake');

        $this->get(route('products.show', $product))->assertNotFound();
    }

    public function test_a_sold_out_product_stays_visible_and_is_marked(): void
    {
        $product = Product::factory()->create(['name' => 'Chobe Cake', 'slug' => 'chobe-cake']);
        ProductVariant::factory()->for($product)->unavailable()->create([
            'name' => 'Tincan',
            'price' => '340.00',
        ]);

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSeeText('Chobe Cake')
            ->assertSeeText('Sold out');

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSeeText('Tincan')
            ->assertSeeText('Sold out');
    }

    public function test_the_category_filter_narrows_the_catalogue(): void
    {
        $bars = Category::factory()->create(['name' => 'Bars', 'slug' => 'bars']);
        $cakes = Category::factory()->create(['name' => 'Cakes', 'slug' => 'cakes']);

        $this->product('Ube Calamansi Bar', $bars);
        $this->product('Ube Cake', $cakes);

        $this->get(route('products.index', ['category' => 'bars']))
            ->assertOk()
            ->assertSeeText('Ube Calamansi Bar')
            ->assertDontSeeText('Ube Cake');
    }

    public function test_the_storefront_never_exposes_the_employee_workspace(): void
    {
        // BR-012 — customer-facing pages must not leak employee-only surfaces.
        $this->product('Ube Cake');

        $response = $this->get(route('products.index'));

        $response->assertOk()
            ->assertDontSee(route('employee.products.index'))
            ->assertDontSee(route('employee.dashboard'));
    }

    public function test_the_home_page_shows_the_whole_menu_without_a_button_to_reach_it(): void
    {
        $this->product('Ube Cake');
        $this->product('Chobe Cake');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="menu"', false)
            ->assertSee('<h2 class="text-3xl font-semibold tracking-tight">The menu</h2>', false)
            ->assertSeeText('Ube Cake')
            ->assertSeeText('Chobe Cake')
            ->assertDontSeeText('See the menu');
    }

    public function test_a_category_on_the_home_page_opens_the_menu_below_narrowed_to_it(): void
    {
        $this->product('Ube Cake', Category::factory()->create(['name' => 'Ube Cakes', 'slug' => 'ube-cakes']));
        $this->product('Ensaymada', Category::factory()->create(['name' => 'Breads', 'slug' => 'breads']));

        $this->get(route('home'))
            ->assertSee('href="'.e(route('home', ['category' => 'ube-cakes'])).'#menu"', false);

        $this->get(route('home', ['category' => 'ube-cakes']))
            ->assertOk()
            ->assertSeeText('Ube Cake')
            ->assertDontSeeText('Ensaymada');
    }

    public function test_the_menu_page_on_its_own_keeps_its_main_heading(): void
    {
        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('<h1 class="text-3xl font-semibold tracking-tight">The menu</h1>', false);
    }
}
