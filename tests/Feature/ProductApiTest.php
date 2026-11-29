<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_crud_and_partial_update(): void
    {
        $id = $this->postJson('/api/products', ['name' => 'Livre', 'price' => 9.99, 'stock' => 5])->assertCreated()->json('data.id');
        $this->getJson("/api/products/$id")->assertOk()->assertJsonPath('data.price', '9.99');
        $this->patchJson("/api/products/$id", ['price' => 12.50])->assertOk()->assertJsonPath('data.name', 'Livre')->assertJsonPath('data.stock', 5);
        $this->putJson("/api/products/$id", ['name' => 'Livre 2', 'price' => 20, 'stock' => 8])->assertOk();
        $this->deleteJson("/api/products/$id")->assertNoContent();
        $this->getJson("/api/products/$id")->assertNotFound();
    }

    public function test_invalid_product_is_rejected(): void
    {
        $this->postJson('/api/products', ['name' => '', 'price' => -1, 'stock' => -2])->assertUnprocessable()->assertJsonValidationErrors(['name', 'price', 'stock']);
        $this->assertDatabaseCount('products', 0);
    }

    public function test_invalid_category_is_rejected(): void
    {
        $this->postJson('/api/products', ['name' => 'A', 'price' => 10, 'stock' => 1, 'category_id' => 999])->assertUnprocessable()->assertJsonValidationErrors('category_id');
    }

    public function test_pagination_filters_and_multicolumn_sort(): void
    {
        Product::factory()->create(['name' => 'Lenovo A', 'price' => 50, 'stock' => 2]);
        Product::factory()->create(['name' => 'Lenovo B', 'price' => 50, 'stock' => 9]);
        Product::factory()->create(['name' => 'Autre', 'price' => 900]);
        $this->getJson('/api/products?name=Lenovo&price_min=10&price_max=100&sort=price,stock&direction=desc&per_page=1')->assertOk()->assertJsonPath('meta.total', 2)->assertJsonPath('meta.per_page', 1)->assertJsonPath('data.0.name', 'Lenovo B');
        $this->getJson('/api/products?name=Lenovo&per_page=1&page=2')->assertOk()->assertJsonPath('meta.current_page', 2)->assertJsonCount(1, 'data');
    }

    public function test_sort_injection_is_ignored_and_bounds_validated(): void
    {
        Product::factory()->create();
        $this->getJson('/api/products?sort=name%3BDROP%20TABLE%20products')->assertOk();
        $this->assertDatabaseCount('products', 1);
        $this->getJson('/api/products?per_page=1000&direction=invalid')->assertUnprocessable();
        $this->getJson('/api/products?price_min=50&price_max=10')->assertUnprocessable();
    }

    public function test_category_relationship_and_crud(): void
    {
        $id = $this->postJson('/api/categories', ['name' => 'Audio'])->assertCreated()->json('data.id');
        Product::factory()->create(['category_id' => $id]);
        $this->getJson("/api/categories/$id")->assertOk()->assertJsonCount(1, 'data.products');
        $this->patchJson("/api/categories/$id", ['description' => 'Son'])->assertOk();
        $this->deleteJson("/api/categories/$id")->assertNoContent();
        $this->assertDatabaseCount('products', 0);
    }

    public function test_errors_are_json_even_without_accept_header(): void
    {
        $this->get('/api/products/999')->assertNotFound()->assertHeader('Content-Type','application/json');
    }
}
