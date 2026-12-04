<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InventoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_the_standard_response_envelope(): void
    {
        User::factory()->create([
            'email' => 'headadmin@example.com',
            'password' => 'password123',
            'role' => User::ROLE_HEAD_ADMIN,
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'headadmin@example.com',
            'password' => 'password123',
            'device_name' => 'phpunit',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('code', 200)
            ->assertJsonStructure(['success', 'code', 'message', 'data' => ['token_type', 'access_token', 'user']]);
    }

    public function test_admin_can_create_product_and_product_list_is_paginated(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        Sanctum::actingAs($admin);

        $this->postJson('/api/v1/products', [
            'sku' => 'SNK-001',
            'name' => 'Popcorn Caramel',
            'category' => 'Snack',
            'unit' => 'pcs',
            'stock_initial' => 20,
            'minimum_stock' => 5,
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.stock_current', 20)
            ->assertJsonPath('data.version', 1);

        $this->getJson('/api/v1/products?per_page=10')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.pagination.current_page', 1)
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.sku', 'SNK-001');
    }

    public function test_stock_update_creates_movement_and_audit_log(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER, 'is_active' => true]);
        $product = Product::create([
            'sku' => 'SNK-002',
            'name' => 'Nachos',
            'category' => 'Snack',
            'unit' => 'pcs',
            'stock_current' => 10,
            'minimum_stock' => 3,
            'version' => 1,
        ]);
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/products/{$product->id}/stock-movements", [
            'type' => 'stock_out',
            'quantity' => 3,
            'reason' => 'Penjualan internal',
            'version' => 1,
        ])->assertOk()
            ->assertJsonPath('data.product.stock_current', 7)
            ->assertJsonPath('data.product.version', 2)
            ->assertJsonPath('data.movement.quantity_delta', -3);

        $this->assertDatabaseHas('stock_movements', ['product_id' => $product->id, 'stock_after' => 7]);
        $this->assertDatabaseHas('audit_logs', ['entity_type' => 'product', 'entity_id' => $product->id]);
    }

    public function test_standard_error_envelope_is_returned_for_validation_failures(): void
    {
        $response = $this->postJson('/api/v1/auth/login', []);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 422)
            ->assertJsonStructure(['success', 'code', 'message', 'data' => ['errors']]);
    }
}
