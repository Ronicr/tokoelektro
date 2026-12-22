<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\RestockRequest;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\OrderWorkflowService;
use App\Services\RestockWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WorkflowStateMachineTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create([
            'name' => 'Workflow '.ucfirst($role),
            'email' => $role.'@state-test.local',
            'password' => 'password',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function product(int $stock = 5): Product
    {
        $category = Category::create(['name' => 'Kategori Uji']);

        return Product::create([
            'category_id' => $category->id,
            'sku' => 'SKU-WORKFLOW-'.uniqid(),
            'name' => 'Produk Uji Workflow',
            'purchase_price' => 50000,
            'selling_price' => 100000,
            'stock' => $stock,
            'min_stock' => 1,
            'is_active' => true,
        ]);
    }

    private function restock(User $warehouse, string $status): RestockRequest
    {
        $supplier = Supplier::create(['name' => 'Supplier Test']);
        return RestockRequest::create([
            'reference_no' => 'RST-TEST-'.strtoupper($status),
            'supplier_id' => $supplier->id,
            'requested_by' => $warehouse->id,
            'status' => $status,
            'submitted_at' => now(),
            'total' => 100000,
        ]);
    }

    public function test_finance_cannot_approve_restock_before_admin_approval(): void
    {
        $warehouse = $this->user(User::ROLE_GUDANG);
        $finance = $this->user(User::ROLE_KEUANGAN);
        $request = $this->restock($warehouse, RestockRequest::SUBMITTED_TO_ADMIN);

        try {
            app(RestockWorkflowService::class)->approveByFinance($request, $finance, 'payment-proof.pdf');
            $this->fail('Finance approval must reject a request that has not passed Admin.');
        } catch (ValidationException) {
            $this->assertDatabaseHas('restock_requests', [
                'id' => $request->id,
                'status' => RestockRequest::SUBMITTED_TO_ADMIN,
                'approved_by_finance' => null,
            ]);
        }
    }

    public function test_warehouse_cannot_receive_restock_before_finance_approval(): void
    {
        $warehouse = $this->user(User::ROLE_GUDANG);
        $request = $this->restock($warehouse, RestockRequest::ADMIN_APPROVED);

        try {
            app(RestockWorkflowService::class)->receive($request, $warehouse, []);
            $this->fail('Warehouse receipt must require FINANCE_APPROVED.');
        } catch (ValidationException) {
            $this->assertDatabaseHas('restock_requests', [
                'id' => $request->id,
                'status' => RestockRequest::ADMIN_APPROVED,
                'received_at' => null,
            ]);
        }
    }

    public function test_warehouse_can_restock_any_active_product_even_when_stock_is_above_minimum(): void
    {
        $warehouse = $this->user(User::ROLE_GUDANG);
        $product = $this->product(5); // stok 5, sedangkan stok minimum 1
        $supplier = Supplier::create(['name' => 'Supplier Restock Test']);

        // Produk dengan stok di atas minimum tetap tersedia pada pilihan form restock.
        $this->actingAs($warehouse)
            ->get(route('restocks.create'))
            ->assertOk()
            ->assertSee($product->sku)
            ->assertSee($product->name)
            ->assertDontSee('Semua produk aktif yang telah disetujui Admin dapat dipilih.');

        $response = $this->actingAs($warehouse)->post(route('restocks.store'), [
            'supplier_id' => $supplier->id,
            'notes' => 'Restock terencana untuk persediaan',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 3,
                'unit_price' => 50000,
            ]],
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect();
        $request = RestockRequest::query()->latest('id')->firstOrFail();

        $this->assertSame(RestockRequest::SUBMITTED_TO_ADMIN, $request->status);
        $this->assertSame(150000, (int) $request->total);
        $this->assertDatabaseHas('restock_requests', [
            'id' => $request->id,
            'status' => RestockRequest::SUBMITTED_TO_ADMIN,
            'total' => 150000,
        ]);

        // Stok hanya bertambah saat Gudang menerima barang setelah persetujuan.
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 5,
            'reserved_stock' => 0,
        ]);
    }

    public function test_pos_sale_is_completed_when_cashier_receives_payment(): void
    {
        $cashier = $this->user(User::ROLE_KASIR);
        $product = $this->product();

        $sale = app(OrderWorkflowService::class)->create($cashier, [
            'channel' => 'POS',
            'payment_method' => 'tunai',
            'paid_amount' => 120000,
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 1,
            ]],
        ]);

        $this->assertSame(Sale::STATUS_COMPLETED, $sale->status);
        $this->assertSame($cashier->id, $sale->payment_verified_by);
        $this->assertNotNull($sale->payment_verified_at);
        $this->assertNotNull($sale->completed_at);
        $this->assertSame(20000, $sale->change_amount);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 4,
            'reserved_stock' => 0,
        ]);
    }

    public function test_online_payment_is_confirmed_by_cashier_not_finance(): void
    {
        $cashier = $this->user(User::ROLE_KASIR);
        $finance = $this->user(User::ROLE_KEUANGAN);
        $product = $this->product();

        $sale = app(OrderWorkflowService::class)->create($cashier, [
            'channel' => 'ONLINE',
            'payment_method' => 'qris',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 1,
            ]],
        ]);

        $this->assertSame(Sale::STATUS_PENDING_PAYMENT, $sale->status);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 5,
            'reserved_stock' => 1,
        ]);

        $this->actingAs($finance)
            ->post(route('sales.confirm-payment', $sale))
            ->assertForbidden();

        $this->actingAs($cashier)
            ->post(route('sales.confirm-payment', $sale))
            ->assertRedirect(route('sales.show', $sale));

        $this->assertDatabaseHas('sales', [
            'id' => $sale->id,
            'status' => Sale::STATUS_PAID,
            'payment_verified_by' => $cashier->id,
        ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 4,
            'reserved_stock' => 0,
        ]);
    }

    public function test_warehouse_cannot_pack_an_unpaid_sale(): void
    {
        $cashier = $this->user(User::ROLE_KASIR);
        $warehouse = $this->user(User::ROLE_GUDANG);
        $sale = Sale::create([
            'invoice_no' => 'INV-STATE-TEST-001',
            'user_id' => $cashier->id,
            'sale_date' => now(),
            'total' => 100000,
            'status' => Sale::STATUS_PENDING_PAYMENT,
        ]);

        try {
            app(OrderWorkflowService::class)->pack($sale, $warehouse);
            $this->fail('A pending-payment sale cannot enter PACKING.');
        } catch (ValidationException) {
            $this->assertDatabaseHas('sales', [
                'id' => $sale->id,
                'status' => Sale::STATUS_PENDING_PAYMENT,
                'packed_at' => null,
            ]);
        }
    }

    public function test_paid_sale_cannot_be_cancelled_without_finance_refund_flow(): void
    {
        $cashier = $this->user(User::ROLE_KASIR);
        $admin = $this->user(User::ROLE_ADMIN);
        $sale = Sale::create([
            'invoice_no' => 'INV-STATE-TEST-002',
            'user_id' => $cashier->id,
            'sale_date' => now(),
            'total' => 100000,
            'status' => Sale::STATUS_PAID,
        ]);

        try {
            app(OrderWorkflowService::class)->cancel($sale, $admin, 'Pembatalan pengujian');
            $this->fail('A paid sale must not be cancelled as an unpaid order.');
        } catch (ValidationException) {
            $this->assertDatabaseHas('sales', [
                'id' => $sale->id,
                'status' => Sale::STATUS_PAID,
                'cancelled_at' => null,
            ]);
        }
    }
}
