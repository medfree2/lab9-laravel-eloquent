<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_relations_total_and_stock(): void
    {
        $c = Client::factory()->create();
        $p = Product::factory()->create(['price' => '0.10', 'stock' => 10]);
        $id = $this->postJson('/api/orders', ['client_id' => $c->id, 'items' => [['product_id' => $p->id, 'quantity' => 3]]])->assertCreated()->assertJsonPath('data.total_amount', '0.30')->json('data.id');
        $this->getJson("/api/orders/$id")->assertOk()->assertJsonPath('data.items.0.product.id', $p->id);
        $this->assertEquals(7, $p->fresh()->stock);
        $this->assertCount(1, Order::find($id)->products);
        $this->assertCount(1, $c->orders);
    }

    public function test_transaction_rolls_back_all_lines_and_stock(): void
    {
        $c = Client::factory()->create();
        $a = Product::factory()->create(['stock' => 10]);
        $b = Product::factory()->create(['stock' => 0]);
        $this->postJson('/api/orders', ['client_id' => $c->id, 'items' => [['product_id' => $a->id, 'quantity' => 2], ['product_id' => $b->id, 'quantity' => 1]]])->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertEquals(10, $a->fresh()->stock);
    }

    public function test_duplicate_products_and_missing_relations_rejected(): void
    {
        $c = Client::factory()->create();
        $p = Product::factory()->create();
        $this->postJson('/api/orders', ['client_id' => $c->id, 'items' => [['product_id' => $p->id, 'quantity' => 1], ['product_id' => $p->id, 'quantity' => 1]]])->assertUnprocessable();
        $this->postJson('/api/orders', ['client_id' => 999, 'items' => []])->assertUnprocessable();
    }

    public function test_order_history_blocks_product_deletion(): void
    {
        $c = Client::factory()->create();
        $p = Product::factory()->create();
        $this->postJson('/api/orders', ['client_id' => $c->id, 'items' => [['product_id' => $p->id, 'quantity' => 1]]])->assertCreated();
        $this->deleteJson('/api/products/'.$p->id)->assertStatus(409);
        $this->assertDatabaseHas('products', ['id' => $p->id]);
    }

    public function test_client_crud_and_unique_email(): void
    {
        $v = ['first_name' => 'Alice', 'last_name' => 'Martin', 'email' => 'alice@example.test'];
        $id = $this->postJson('/api/clients', $v)->assertCreated()->json('data.id');
        $this->postJson('/api/clients', $v)->assertUnprocessable();
        $this->patchJson("/api/clients/$id", ['phone' => '0600000000'])->assertOk();
        $this->getJson("/api/clients/$id")->assertOk();
        $this->deleteJson("/api/clients/$id")->assertNoContent();
    }

    public function test_eager_loading_query_count_is_bounded(): void
    {
        $c = Client::factory()->create();
        foreach (range(1, 5) as $i) {
            $p = Product::factory()->create();
            $o = Order::factory()->create(['client_id' => $c->id]);
            $o->items()->create(['product_id' => $p->id, 'quantity' => 1, 'unit_price' => 10]);
        }
        DB::enableQueryLog();
        $this->getJson('/api/orders')->assertOk()->assertJsonCount(5, 'data');
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $this->assertLessThanOrEqual(6,count($queries),'Le nombre de requêtes doit rester borné indépendamment du nombre de commandes.');
    }
}
