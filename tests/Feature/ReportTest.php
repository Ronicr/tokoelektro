<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\OrderWorkflowService;
use App\Services\PurchaseService;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $cashier;
    private User $warehouse;
    private User $finance;
    private Product $laptop;

    protected function setUp(): void
    {
        parent::setUp();

        // Penyimpanan bukti pembayaran khusus pengujian.
        Storage::fake();

        $this->admin = $this->makeUser('admin', 'admin@uji.test');
        $this->cashier = $this->makeUser('kasir', 'kasir@uji.test');
        $this->warehouse = $this->makeUser('gudang', 'gudang@uji.test');
        $this->finance = $this->makeUser('keuangan', 'keuangan@uji.test');

        $category = Category::create([
            'name' => 'Laptop Uji',
        ]);

        $this->laptop = Product::create([
            'category_id' => $category->id,
            'sku' => 'TST-LPT-001',
            'name' => 'Laptop Uji',
            'brand' => 'Uji',
            'purchase_price' => 5000000,
            'selling_price' => 6000000,
            'stock' => 50,
            'min_stock' => 2,
            'warranty_months' => 12,
            'is_active' => true,
        ]);
    }

    private function makeUser(string $role, string $email): User
    {
        return User::create([
            'name' => 'Pengguna '.$role,
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    /**
     * Membuat transaksi yang masih menunggu pembayaran.
     * Digunakan juga untuk menguji pembatalan sebelum pembayaran.
     */
    private function createPendingSale(
        int $quantity,
        array $overrides = []
    ): Sale {
        $proofPath = 'payment-proofs/report-test-'.uniqid().'.txt';

        return app(OrderWorkflowService::class)->create(
            $this->cashier,
            array_merge([
                'payment_method' => 'qris',
                'payment_proof_path' => $proofPath,
                'items' => [
                    [
                        'product_id' => $this->laptop->id,
                        'quantity' => $quantity,
                    ],
                ],
            ], $overrides)
        );
    }

    /**
     * Membuat transaksi dan menyelesaikan verifikasi pembayaran
     * menggunakan aktor Keuangan.
     */
    private function sell(int $quantity, array $overrides = []): Sale
    {
        $sale = $this->createPendingSale($quantity, $overrides);

        // Membuat bukti pembayaran palsu khusus pengujian.
        Storage::put(
            $sale->payment_proof_path,
            'Bukti pembayaran untuk pengujian.'
        );

        return app(OrderWorkflowService::class)->verifyPayment(
            $sale,
            $this->finance
        );
    }

    public function test_report_access_rules(): void
    {
        foreach ([
            'reports.sales',
            'reports.purchases',
            'reports.stock',
            'reports.sales.export',
        ] as $name) {
            $this->actingAs($this->cashier)
                ->get(route($name))
                ->assertForbidden();
        }

        $this->actingAs($this->warehouse)
            ->get(route('reports.sales'))
            ->assertForbidden();

        $this->actingAs($this->warehouse)
            ->get(route('reports.sales.export'))
            ->assertForbidden();

        $this->actingAs($this->warehouse)
            ->get(route('reports.purchases'))
            ->assertOk();

        $this->actingAs($this->warehouse)
            ->get(route('reports.stock'))
            ->assertOk();

        foreach ([
            'reports.sales',
            'reports.purchases',
            'reports.stock',
        ] as $name) {
            $this->actingAs($this->admin)
                ->get(route($name))
                ->assertOk();
        }
    }

    public function test_daily_report_calculates_revenue_cost_and_profit(): void
    {
        $this->sell(2, ['discount' => 100000]);
        $this->sell(1);

        // Pesanan ini belum dibayar, sehingga boleh dibatalkan Admin.
        $cancelled = $this->createPendingSale(5);

        app(OrderWorkflowService::class)->cancel(
            $cancelled,
            $this->admin,
            'Salah input'
        );

        $today = now();
        $service = app(ReportService::class);

        $daily = $service->dailySales($today, $today);
        $row = $daily->get($today->toDateString());

        $this->assertNotNull($row);
        $this->assertSame(2, $row['trx']);
        $this->assertSame(100000, $row['discount']);
        $this->assertSame(17900000, $row['revenue']);
        $this->assertSame(15000000, $row['cogs']);
        $this->assertSame(2900000, $row['profit']);

        $summary = $service->summarize($daily);

        $this->assertSame(8950000, $summary['average']);
        $this->assertSame(1, $service->cancelledCount($today, $today));
    }

    public function test_top_products_and_breakdowns(): void
    {
        $this->sell(3);

        $service = app(ReportService::class);

        $top = $service->topProducts(now(), now());

        $this->assertSame('TST-LPT-001', $top->first()['sku']);
        $this->assertSame(3, $top->first()['qty']);

        $this->assertSame(
            'QRIS',
            $service->paymentBreakdown(now(), now())->first()['label']
        );

        $this->assertSame(
            'Pengguna kasir',
            $service->cashierBreakdown(now(), now())->first()['name']
        );
    }

    public function test_sales_report_page_shows_the_numbers(): void
    {
        $this->sell(2);

        $this->actingAs($this->admin)
            ->get(route('reports.sales'))
            ->assertOk()
            ->assertSee('Laporan Penjualan')
            ->assertSee('12.000.000');
    }

    public function test_stock_report_page_shows_inventory_value(): void
    {
        $this->actingAs($this->warehouse)
            ->get(route('reports.stock'))
            ->assertOk()
            ->assertSee('250.000.000');
    }

    public function test_reversed_oversized_or_malformed_periods_are_handled(): void
    {
        $this->actingAs($this->admin)
            ->get(route('reports.sales', [
                'start_date' => '2026-12-31',
                'end_date' => '2026-12-01',
            ]))
            ->assertOk()
            ->assertSee('ditukar otomatis');

        $this->actingAs($this->admin)
            ->get(route('reports.sales', [
                'start_date' => '2020-01-01',
                'end_date' => '2026-12-01',
            ]))
            ->assertOk()
            ->assertSee('maksimal 366 hari');

        $this->actingAs($this->admin)
            ->get(route('reports.sales', [
                'start_date' => 'abc',
                'end_date' => ['x'],
                'user_id' => 'zzz',
                'payment_method' => ['q'],
            ]))
            ->assertOk();
    }

    public function test_csv_exports(): void
    {
        $sale = $this->sell(1);

        $daily = $this->actingAs($this->admin)
            ->get(route('reports.sales.export', ['type' => 'harian']));

        $daily->assertOk();

        $content = $daily->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Tanggal;', $content);
        $this->assertStringContainsString(
            now()->toDateString().';1;',
            $content
        );

        $detail = $this->actingAs($this->admin)
            ->get(route('reports.sales.export', ['type' => 'transaksi']));

        $this->assertStringContainsString(
            $sale->invoice_no,
            $detail->streamedContent()
        );

        $supplier = Supplier::create([
            'name' => 'Supplier Uji',
        ]);

        $purchase = app(PurchaseService::class)->create(
            $this->warehouse,
            [
                'supplier_id' => $supplier->id,
                'purchase_date' => now()->toDateString(),
                'items' => [
                    [
                        'product_id' => $this->laptop->id,
                        'quantity' => 2,
                        'purchase_price' => 5000000,
                    ],
                ],
            ]
        );

        $purchases = $this->actingAs($this->warehouse)
            ->get(route('reports.purchases.export'));

        $this->assertStringContainsString(
            $purchase->reference_no,
            $purchases->streamedContent()
        );

        $stock = $this->actingAs($this->warehouse)
            ->get(route('reports.stock.export'));

        $this->assertStringContainsString(
            'TST-LPT-001',
            $stock->streamedContent()
        );
    }

    public function test_csv_cells_that_look_like_formulas_are_neutralised(): void
    {
        Product::create([
            'category_id' => $this->laptop->category_id,
            'sku' => 'TST-EVIL-001',
            'name' => '=1+1',
            'purchase_price' => 1000,
            'selling_price' => 2000,
            'stock' => 1,
            'min_stock' => 1,
            'warranty_months' => 0,
            'is_active' => true,
        ]);

        $csv = $this->actingAs($this->warehouse)
            ->get(route('reports.stock.export'))
            ->streamedContent();

        $this->assertStringContainsString("'=1+1", $csv);
    }

    public function test_dashboards_render_for_every_role_with_charts(): void
    {
        $this->sell(1);

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('chart-revenue', false)
            ->assertSee('chart-top', false)
            ->assertSee('chart-stock', false);

        $this->actingAs($this->cashier)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('chart-revenue', false)
            ->assertDontSee('chart-top', false);

        $this->actingAs($this->warehouse)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('chart-stock', false)
            ->assertDontSee('chart-revenue', false);
    }
}