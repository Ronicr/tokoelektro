<?php

namespace Tests\Feature;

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