<?php

namespace Tests\Feature\Admin;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Shipping;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Category, brand, banner, shipping, coupon and user admin pages: they render with the new
 * layout, their lists can be searched and filtered, and their forms still match the controllers.
 */
class CatalogAdminPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->settings();
        $this->adminUser = $this->admin(['name' => 'Ada Admin', 'email' => 'ada@example.com']);
    }

    /** Titles (or another column) of the rows a list page shows for a query string. */
    private function listed(string $url, string $key, string $column): array
    {
        return collect($this->actingAs($this->adminUser)->get($url)->assertOk()->viewData($key)->items())
            ->pluck($column)->sort()->values()->all();
    }

    private function assertModernPage(string $url, string ...$needles): void
    {
        $response = $this->actingAs($this->adminUser)->get($url)->assertOk()
            ->assertDontSee('dataTable', false)
            ->assertDontSee('summernote', false)
            ->assertDontSee('filemanager(', false)
            ->assertDontSee('fa-', false);

        foreach ($needles as $needle) {
            $response->assertSee($needle, false);
        }
    }

    private function category(string $title, array $attributes = []): Category
    {
        return Category::create(array_merge([
            'title' => $title, 'slug' => \Illuminate\Support\Str::slug($title), 'is_parent' => 1, 'status' => 'active',
        ], $attributes));
    }

    // Categories

    public function test_category_pages_render(): void
    {
        $parent = $this->category('Clothing');
        $child = $this->category('Shirts', ['is_parent' => 0, 'parent_id' => $parent->id]);

        $this->assertModernPage('/admin/category', 'Clothing', 'Shirts', 'name="search"', 'name="type"', 'name="parent"');
        $this->assertModernPage('/admin/category/create', 'name="title"', 'name="is_parent"', 'name="parent_id"', '<trix-editor', 'name="photo"');
        $this->assertModernPage("/admin/category/{$child->id}/edit", 'value="Shirts"', 'name="parent_id"', "<option value=\"{$parent->id}\" selected>Clothing</option>");

        // A category cannot be its own parent.
        $this->actingAs($this->adminUser)->get("/admin/category/{$parent->id}/edit")->assertOk()
            ->assertDontSee("<option value=\"{$parent->id}\"", false);
    }

    public function test_category_list_search_and_filters(): void
    {
        $clothing = $this->category('Clothing');
        $shoes = $this->category('Shoes', ['status' => 'inactive']);
        $this->category('Shirts', ['is_parent' => 0, 'parent_id' => $clothing->id]);
        $this->category('Boots', ['is_parent' => 0, 'parent_id' => $shoes->id]);
        $this->category('100% Wool', ['is_parent' => 0, 'parent_id' => $clothing->id]);

        $titles = fn (string $query) => $this->listed('/admin/category'.$query, 'categories', 'title');

        $this->assertSame(['100% Wool', 'Boots', 'Clothing', 'Shirts', 'Shoes'], $titles(''));
        $this->assertSame(['Shirts'], $titles('?search=shir'));
        // "%" is searched for literally, not as a wildcard that matches everything.
        $this->assertNotContains('Clothing', $titles('?search='.urlencode('%')));
        $this->assertSame(['Clothing', 'Shoes'], $titles('?type=parent'));
        $this->assertSame(['100% Wool', 'Boots', 'Shirts'], $titles('?type=child'));
        $this->assertSame(['100% Wool', 'Shirts'], $titles('?parent='.$clothing->id));
        $this->assertSame(['Shoes'], $titles('?status=inactive'));
    }

    public function test_category_create_and_update_keep_field_names(): void
    {
        $parent = $this->category('Clothing');

        $this->actingAs($this->adminUser)->post('/admin/category', [
            'title' => 'Jackets', 'summary' => '<div>Warm</div>', 'photo' => '/storage/photos/1/j.jpg',
            'status' => 'active', 'parent_id' => $parent->id,
        ])->assertRedirect(route('category.index'))->assertSessionHasNoErrors();

        $jackets = Category::where('title', 'Jackets')->firstOrFail();
        $this->assertSame(0, (int) $jackets->is_parent);
        $this->assertSame($parent->id, (int) $jackets->parent_id);
        $this->assertSame('/storage/photos/1/j.jpg', $jackets->photo);

        // Switching it to a top-level category sends an empty parent, which clears the old one.
        $this->actingAs($this->adminUser)->patch("/admin/category/{$jackets->id}", [
            'title' => 'Outerwear', 'summary' => '', 'photo' => '', 'status' => 'inactive', 'is_parent' => '1', 'parent_id' => '',
        ])->assertRedirect(route('category.index'))->assertSessionHasNoErrors();

        $jackets->refresh();
        $this->assertSame('Outerwear', $jackets->title);
        $this->assertSame(1, (int) $jackets->is_parent);
        $this->assertNull($jackets->parent_id);
        $this->assertSame('inactive', $jackets->status);
    }

    // Brands

    public function test_brand_pages_list_and_forms(): void
    {
        $nike = Brand::create(['title' => 'Nike', 'slug' => 'nike', 'status' => 'active']);
        Brand::create(['title' => 'Puma', 'slug' => 'puma', 'status' => 'inactive']);
        $this->product(['title' => 'Runner', 'brand_id' => $nike->id]);

        $this->assertModernPage('/admin/brand', 'Nike', 'Puma', 'name="status"');
        $this->assertModernPage('/admin/brand/create', 'name="title"', 'name="status"');
        $this->assertModernPage("/admin/brand/{$nike->id}/edit", 'value="Nike"');

        $this->assertSame(['Nike'], $this->listed('/admin/brand?search=nik', 'brands', 'title'));
        $this->assertSame(['Puma'], $this->listed('/admin/brand?status=inactive', 'brands', 'title'));
        $this->assertSame(1, $this->actingAs($this->adminUser)->get('/admin/brand?search=nike')->viewData('brands')->first()->products_count);

        $this->actingAs($this->adminUser)->post('/admin/brand', ['title' => 'Adidas', 'status' => 'active'])
            ->assertRedirect(route('brand.index'))->assertSessionHasNoErrors();
        $adidas = Brand::where('title', 'Adidas')->firstOrFail();

        $this->actingAs($this->adminUser)->patch("/admin/brand/{$adidas->id}", ['title' => 'Adidas Originals', 'status' => 'inactive'])
            ->assertRedirect(route('brand.index'))->assertSessionHasNoErrors();
        $this->assertSame(['Adidas Originals', 'inactive'], [$adidas->fresh()->title, $adidas->fresh()->status]);
    }

    // Banners

    public function test_banner_pages_list_and_forms(): void
    {
        $sale = Banner::create(['title' => 'Summer sale', 'slug' => 'summer-sale', 'photo' => '/b/1.jpg', 'description' => '<p>Up to 50% off</p>', 'status' => 'active']);
        Banner::create(['title' => 'Winter', 'slug' => 'winter', 'photo' => '/b/2.jpg', 'status' => 'inactive']);

        $this->assertModernPage('/admin/banner', 'Summer sale', 'Up to 50% off', 'src="/b/1.jpg"');
        $this->assertModernPage('/admin/banner/create', 'name="title"', 'name="description"', 'name="photo"', '<trix-editor');
        $this->assertModernPage("/admin/banner/{$sale->id}/edit", 'value="Summer sale"');

        $this->assertSame(['Summer sale'], $this->listed('/admin/banner?search=summer', 'banners', 'title'));
        $this->assertSame(['Winter'], $this->listed('/admin/banner?status=inactive', 'banners', 'title'));

        $this->actingAs($this->adminUser)->post('/admin/banner', [
            'title' => 'New arrivals', 'description' => '<div>Fresh</div>', 'photo' => '/b/3.jpg', 'status' => 'active',
        ])->assertRedirect(route('banner.index'))->assertSessionHasNoErrors();
        $banner = Banner::where('title', 'New arrivals')->firstOrFail();

        $this->actingAs($this->adminUser)->patch("/admin/banner/{$banner->id}", [
            'title' => 'Just in', 'description' => '', 'photo' => '/b/4.jpg', 'status' => 'inactive',
        ])->assertRedirect(route('banner.index'))->assertSessionHasNoErrors();
        $this->assertSame(['Just in', '/b/4.jpg', 'inactive'], [$banner->fresh()->title, $banner->fresh()->photo, $banner->fresh()->status]);
    }

    // Shipping

    public function test_shipping_pages_list_and_forms(): void
    {
        $standard = Shipping::create(['type' => 'Standard', 'price' => 5, 'status' => 'active']);
        Shipping::create(['type' => 'Express', 'price' => 15.5, 'status' => 'inactive']);

        $this->assertModernPage('/admin/shipping', 'Standard', '$5.00', '$15.50');
        $this->assertModernPage('/admin/shipping/create', 'name="type"', 'name="price"', 'name="status"');
        $this->assertModernPage("/admin/shipping/{$standard->id}/edit", 'value="Standard"');

        $this->assertSame(['Express'], $this->listed('/admin/shipping?search=expr', 'shippings', 'type'));
        $this->assertSame(['Standard'], $this->listed('/admin/shipping?status=active', 'shippings', 'type'));

        $this->actingAs($this->adminUser)->post('/admin/shipping', ['type' => 'Pickup', 'price' => '0', 'status' => 'active'])
            ->assertRedirect(route('shipping.index'))->assertSessionHasNoErrors();
        $pickup = Shipping::where('type', 'Pickup')->firstOrFail();

        $this->actingAs($this->adminUser)->patch("/admin/shipping/{$pickup->id}", ['type' => 'Store pickup', 'price' => '2.50', 'status' => 'inactive'])
            ->assertRedirect(route('shipping.index'))->assertSessionHasNoErrors();
        $this->assertSame(['Store pickup', 2.5, 'inactive'], [$pickup->fresh()->type, (float) $pickup->fresh()->price, $pickup->fresh()->status]);
    }

    // Coupons

    public function test_coupon_pages_list_and_forms(): void
    {
        $tenOff = Coupon::create(['code' => 'TENOFF', 'type' => 'fixed', 'value' => 10, 'status' => 'active']);
        Coupon::create(['code' => 'HALF', 'type' => 'percent', 'value' => 50, 'status' => 'inactive']);
        Coupon::create(['code' => 'OLD20', 'type' => 'percent', 'value' => 20, 'status' => 'active', 'expires_at' => now()->subDay()]);

        $this->assertModernPage('/admin/coupon', 'TENOFF', '$10.00', '50%', 'Expired');
        $this->assertModernPage('/admin/coupon/create', 'name="code"', 'name="type"', 'name="value"', 'name="expires_at"', 'name="max_uses"');
        $this->assertModernPage("/admin/coupon/{$tenOff->id}/edit", 'value="TENOFF"');

        $codes = fn (string $query) => $this->listed('/admin/coupon'.$query, 'coupons', 'code');
        $this->assertSame(['TENOFF'], $codes('?search=ten'));
        $this->assertSame(['HALF', 'OLD20'], $codes('?type=percent'));
        $this->assertSame(['HALF'], $codes('?status=inactive'));
        $this->assertSame(['OLD20'], $codes('?status=expired'));

        $this->actingAs($this->adminUser)->post('/admin/coupon', [
            'code' => 'WELCOME', 'type' => 'percent', 'value' => '15', 'status' => 'active', 'expires_at' => '2030-01-31', 'max_uses' => '100',
        ])->assertRedirect(route('coupon.index'))->assertSessionHasNoErrors();
        $welcome = Coupon::where('code', 'WELCOME')->firstOrFail();
        $this->assertSame(100, $welcome->max_uses);

        // The edit form shows the saved date in the date input's format.
        $this->actingAs($this->adminUser)->get("/admin/coupon/{$welcome->id}/edit")->assertSee('value="2030-01-31"', false);

        $this->actingAs($this->adminUser)->patch("/admin/coupon/{$welcome->id}", [
            'code' => 'WELCOME5', 'type' => 'fixed', 'value' => '5', 'status' => 'inactive', 'expires_at' => '', 'max_uses' => '',
        ])->assertRedirect(route('coupon.index'))->assertSessionHasNoErrors();
        $welcome->refresh();
        $this->assertSame(['WELCOME5', 'fixed', 'inactive'], [$welcome->code, $welcome->type, $welcome->status]);
        $this->assertNull($welcome->expires_at);
        $this->assertNull($welcome->max_uses);
    }

    // Users

    public function test_user_pages_list_and_forms(): void
    {
        $bob = $this->customer(['name' => 'Bob Buyer', 'email' => 'bob@example.com']);
        $this->customer(['name' => 'Carol', 'email' => 'carol@shop.test'])->forceFill(['status' => 'inactive'])->save();

        $this->assertModernPage('/admin/users', 'Bob Buyer', 'bob@example.com', 'name="role"');
        $this->assertModernPage('/admin/users/create', 'name="name"', 'name="email"', 'name="password"', 'name="password_confirmation"', 'name="role"', 'name="status"');
        $this->assertModernPage("/admin/users/{$bob->id}/edit", 'value="Bob Buyer"', 'value="bob@example.com"');

        $names = fn (string $query) => $this->listed('/admin/users'.$query, 'users', 'name');
        $this->assertSame(['Bob Buyer'], $names('?search=bob'));
        $this->assertSame(['Carol'], $names('?search=shop.test'));
        $this->assertSame(['Ada Admin'], $names('?role=admin'));
        $this->assertSame(['Bob Buyer', 'Carol'], $names('?role=user'));
        $this->assertSame(['Carol'], $names('?status=inactive'));

        // The signed-in admin has no delete button for their own account.
        $this->actingAs($this->adminUser)->get('/admin/users')
            ->assertDontSee('action="'.route('users.destroy', $this->adminUser->id).'"', false)
            ->assertSee('action="'.route('users.destroy', $bob->id).'"', false);

        $this->actingAs($this->adminUser)->post('/admin/users', [
            'name' => 'Dan', 'email' => 'dan@example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123',
            'role' => 'admin', 'status' => 'active', 'photo' => '',
        ])->assertRedirect(route('users.index'))->assertSessionHasNoErrors();
        $dan = User::where('email', 'dan@example.com')->firstOrFail();
        $this->assertSame('admin', $dan->role);
        $this->assertTrue(Hash::check('secret123', $dan->password));

        // Saving without a new password keeps the old one.
        $this->actingAs($this->adminUser)->patch("/admin/users/{$dan->id}", [
            'name' => 'Daniel', 'email' => 'dan@example.com', 'password' => '', 'password_confirmation' => '',
            'role' => 'user', 'status' => 'inactive', 'photo' => '/p/dan.jpg',
        ])->assertRedirect(route('users.index'))->assertSessionHasNoErrors();
        $dan->refresh();
        $this->assertSame(['Daniel', 'user', 'inactive', '/p/dan.jpg'], [$dan->name, $dan->role, $dan->status, $dan->photo]);
        $this->assertTrue(Hash::check('secret123', $dan->password));
    }

    public function test_profile_page_renders_and_saves(): void
    {
        $this->assertModernPage('/admin/profile', 'value="Ada Admin"', 'name="email"', 'name="photo"', route('profile-update'));

        $this->actingAs($this->adminUser)->from('/admin/profile')->post('/admin/profile', [
            'name' => 'Ada L.', 'email' => 'ada@example.com', 'photo' => '/p/ada.jpg',
        ])->assertRedirect('/admin/profile')->assertSessionHasNoErrors();

        $this->assertSame(['Ada L.', '/p/ada.jpg'], [$this->adminUser->fresh()->name, $this->adminUser->fresh()->photo]);
    }
}
