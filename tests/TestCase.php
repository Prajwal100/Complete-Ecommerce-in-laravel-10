<?php

namespace Tests;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\Settings;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function customer(array $attributes = []): User
    {
        return User::factory()->create($attributes);
    }

    protected function admin(array $attributes = []): User
    {
        return User::factory()->admin()->create($attributes);
    }

    protected function product(array $attributes = []): Product
    {
        static $category = null;
        $catId = DB::table('categories')->value('id') ?? DB::table('categories')->insertGetId([
            'title' => 'Cat', 'slug' => 'cat', 'is_parent' => 1, 'status' => 'active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $title = $attributes['title'] ?? 'Product '.Str::random(6);

        return Product::create(array_merge([
            'title' => $title,
            'slug' => Str::slug($title),
            'summary' => 'A short summary.',
            'description' => '<p>A longer description.</p>',
            'photo' => '/storage/photos/1/Products/a.jpg',
            'stock' => 50,
            'size' => '',
            'condition' => 'default',
            'status' => 'active',
            'price' => 100,
            'discount' => 0,
            'is_featured' => 0,
            'cat_id' => $catId,
        ], $attributes));
    }

    protected function cartRow(User $user, Product $product, int $quantity = 1, array $attributes = []): Cart
    {
        return Cart::create(array_merge([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => $quantity,
            'price' => $product->finalPrice(),
            'amount' => $product->finalPrice() * $quantity,
        ], $attributes));
    }

    protected function order(User $user, array $attributes = []): Order
    {
        return Order::forceCreate(array_merge([
            'order_number' => 'ORD-'.Str::upper(Str::random(10)),
            'user_id' => $user->id,
            'sub_total' => 100,
            'total_amount' => 100,
            'quantity' => 1,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'status' => 'new',
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'email' => 'jane@example.com',
            'phone' => '+977 9800000000',
            'country' => 'NP',
            'address1' => 'Street 1',
        ], $attributes));
    }

    protected function settings(array $attributes = []): Settings
    {
        $settings = Settings::first() ?? new Settings([
            'description' => 'About', 'short_des' => 'Short', 'logo' => '/logo.png',
            'photo' => '/photo.png', 'address' => 'Address', 'phone' => '123', 'email' => 'shop@example.com',
        ]);
        $settings->fill($attributes)->save();

        return $settings->fresh();
    }
}
