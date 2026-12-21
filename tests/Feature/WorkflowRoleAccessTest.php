<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create([
            'name' => 'Staff '.ucfirst($role),
            'email' => $role.'@workflow-test.local',
            'password' => 'password',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_admin_is_monitor_and_approver_not_daily_cashier_or_warehouse_operator(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);

        $this->actingAs($admin)->get(route('products.index'))->assertOk();
        $this->actingAs($admin)->get(route('restocks.index'))->assertOk();
        $this->actingAs($admin)->get(route('sales.index'))->assertOk();

        $this->actingAs($admin)->get(route('sales.create'))->assertForbidden();
        $this->actingAs($admin)->get(route('customers.create'))->assertForbidden();
        $this->actingAs($admin)->get(route('restocks.create'))->assertForbidden();
        $this->actingAs($admin)->get(route('stock.adjust'))->assertForbidden();
        $this->actingAs($admin)->get(route('warehouse.shipments'))->assertForbidden();
        $this->actingAs($admin)->get(route('finance.payments'))->assertForbidden();
    }

    public function test_warehouse_can_manage_inventory_and_fulfillment_but_not_payment_or_sales(): void
    {
        $warehouse = $this->user(User::ROLE_GUDANG);

        $this->actingAs($warehouse)->get(route('products.index'))->assertOk();
        $this->actingAs($warehouse)->get(route('products.create'))->assertOk();
        $this->actingAs($warehouse)->get(route('restocks.index'))->assertOk();
        $this->actingAs($warehouse)->get(route('restocks.create'))->assertOk();
        $this->actingAs($warehouse)->get(route('stock.adjust'))->assertOk();
        $this->actingAs($warehouse)->get(route('warehouse.shipments'))->assertOk();

        $this->actingAs($warehouse)->get(route('sales.create'))->assertForbidden();
        $this->actingAs($warehouse)->get(route('finance.payments'))->assertForbidden();
        $this->actingAs($warehouse)->get(route('users.index'))->assertForbidden();
    }

    public function test_finance_can_verify_and_reconcile_but_cannot_operate_stock_or_pos(): void
    {
        $finance = $this->user(User::ROLE_KEUANGAN);

        $this->actingAs($finance)->get(route('finance.payments'))->assertOk();
        $this->actingAs($finance)->get(route('restocks.index'))->assertOk();
        $this->actingAs($finance)->get(route('finance.report'))->assertOk();
        $this->actingAs($finance)->get(route('finance.report.export'))->assertOk();

        $this->actingAs($finance)->get(route('sales.create'))->assertForbidden();
        $this->actingAs($finance)->get(route('restocks.create'))->assertForbidden();
        $this->actingAs($finance)->get(route('warehouse.shipments'))->assertForbidden();
        $this->actingAs($finance)->get(route('stock.adjust'))->assertForbidden();
        $this->actingAs($finance)->get(route('products.index'))->assertForbidden();
        $this->actingAs($finance)->get(route('users.index'))->assertForbidden();
    }

    public function test_cashier_can_create_sales_but_cannot_access_internal_approval_queues(): void
    {
        $cashier = $this->user(User::ROLE_KASIR);

        $this->actingAs($cashier)->get(route('sales.create'))->assertOk();
        $this->actingAs($cashier)->get(route('sales.index'))->assertOk();
        $this->actingAs($cashier)->get(route('customers.create'))->assertOk();

        $this->actingAs($cashier)->get(route('finance.payments'))->assertForbidden();
        $this->actingAs($cashier)->get(route('restocks.index'))->assertForbidden();
        $this->actingAs($cashier)->get(route('warehouse.shipments'))->assertForbidden();
        $this->actingAs($cashier)->get(route('stock.adjust'))->assertForbidden();
        $this->actingAs($cashier)->get(route('users.index'))->assertForbidden();
    }
}