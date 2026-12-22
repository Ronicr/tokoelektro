<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceAccessTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create([
            'name' => 'Pengguna '.ucfirst($role),
            'email' => $role.'@finance-test.local',
            'password' => 'password',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_finance_user_can_open_finance_and_read_only_reports_but_not_operational_modules(): void
    {
        $finance = $this->user(User::ROLE_KEUANGAN);

        $this->actingAs($finance)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Keuangan')
            ->assertSee('Persetujuan Dana Restock')
            ->assertDontSee('Verifikasi Pembayaran Pelanggan')
            ->assertDontSee('Laporan Penjualan')
            ->assertDontSee('Pembayaran online masuk langsung ke bagian Keuangan')
            ->assertDontSee('Batas Kewenangan');

        $this->actingAs($finance)->get(route('finance.report'))
            ->assertOk()
            ->assertDontSee('Laporan ini bukan laporan penjualan');
        $this->actingAs($finance)->get(route('reports.sales'))->assertForbidden();
        $this->actingAs($finance)->get(route('reports.purchases'))->assertOk();
        $this->actingAs($finance)->get(route('expenses.index'))->assertOk();
        $this->actingAs($finance)->get(route('expenses.create'))->assertOk();

        $this->actingAs($finance)->get(route('reports.stock'))->assertForbidden();
        $this->actingAs($finance)->get(route('sales.create'))->assertForbidden();
        $this->actingAs($finance)->get(route('purchases.create'))->assertForbidden();
        $this->actingAs($finance)->get(route('stock.index'))->assertForbidden();
        $this->actingAs($finance)->get(route('products.index'))->assertForbidden();
        $this->actingAs($finance)->get(route('users.index'))->assertForbidden();
    }

    public function test_finance_user_can_create_an_operational_expense(): void
    {
        $finance = $this->user(User::ROLE_KEUANGAN);

        $this->actingAs($finance)->post(route('expenses.store'), [
            'description' => 'Pembayaran internet toko',
            'category' => 'Internet dan telepon',
            'amount' => 350000,
            'expense_date' => today()->toDateString(),
            'payment_method' => 'transfer',
            'reference_no' => 'INV-INT-001',
            'notes' => 'Tagihan bulanan',
        ])->assertRedirect(route('expenses.index'));

        $this->assertDatabaseHas('expenses', [
            'description' => 'Pembayaran internet toko',
            'category' => 'Internet dan telepon',
            'amount' => 350000,
            'created_by' => $finance->id,
        ]);
    }

    public function test_cashier_and_warehouse_cannot_manage_operational_expenses(): void
    {
        $cashier = $this->user(User::ROLE_KASIR);
        $warehouse = $this->user(User::ROLE_GUDANG);

        $this->actingAs($cashier)->get(route('expenses.index'))->assertForbidden();
        $this->actingAs($warehouse)->get(route('expenses.index'))->assertForbidden();
    }
}
