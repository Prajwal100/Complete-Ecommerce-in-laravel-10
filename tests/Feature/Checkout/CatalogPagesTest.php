<?php

namespace Tests\Feature\Checkout;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Issues #104 (category/brand pages loaded every product) and #106 (no page links). */
class CatalogPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_page_is_paginated_with_links(): void
    {
        for ($i = 1; $i <= 14; $i++) {
            $this->product(['title' => "Item {$i}"]);
        }
        $category = Category::firstOrFail();

        $first = $this->get("/product-cat/{$category->slug}")->assertOk();
        $this->assertCount(12, $first->viewData('products'));
        $first->assertSee('page=2', false);

        $this->assertCount(2, $this->get("/product-cat/{$category->slug}?page=2")->viewData('products'));
        $this->get('/product-cat/does-not-exist')->assertNotFound();
    }

    public function test_product_list_and_blog_show_page_links(): void
    {
        for ($i = 1; $i <= 8; $i++) {
            $this->product(['title' => "Item {$i}"]);
        }

        $this->get('/product-lists')->assertOk()->assertSee('page=2', false);
        $this->get('/blog')->assertOk();
    }
}
