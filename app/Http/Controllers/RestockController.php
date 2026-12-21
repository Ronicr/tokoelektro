<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\RestockRequest;
use App\Models\Supplier;
use App\Services\RestockWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class RestockController extends Controller
{
    public function __construct(private readonly RestockWorkflowService $workflow) {}

    public function index(Request $request): View
    {
        $role = $request->user()->role;
        $query = RestockRequest::query()->with(['supplier', 'requester', 'items']);
        if ($role === 'admin') {
            // Admin memantau semua status dan hanya dapat memutuskan yang SUBMITTED_TO_ADMIN.
        } elseif ($role === 'keuangan') {
            $query->whereIn('status', [
                RestockRequest::ADMIN_APPROVED,
                RestockRequest::FINANCE_APPROVED,
                RestockRequest::FINANCE_REJECTED,
            ]);
        } else {
            $query->where('requested_by', $request->user()->id);
        }
        $requests = $query->latest()->paginate(15)->withQueryString();
        return view('restocks.index', compact('requests', 'role'));
    }

    public function create(): View
    {
        $products = Product::active()->needsRestock()->orderBy('name')->get(['id', 'sku', 'name', 'purchase_price', 'tracks_serial', 'stock', 'min_stock']);
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->pluck('name', 'id');
        return view('restocks.create', compact('products', 'suppliers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.unit_price' => ['required', 'integer', 'min:0', 'max:999999999'],
        ]);
        $created = $this->workflow->create($request->user(), $data);
        return redirect()->route('restocks.show', $created)->with('success', 'Pengajuan dikirim ke Admin untuk persetujuan awal.');
    }

    public function show(Request $request, RestockRequest $restock): View
    {
        $role = $request->user()->role;
        if ($role === 'gudang') {
            abort_unless((int) $restock->requested_by === (int) $request->user()->id, 403);
        } elseif ($role === 'keuangan') {
            abort_unless(in_array($restock->status, [
                RestockRequest::ADMIN_APPROVED,
                RestockRequest::FINANCE_APPROVED,
                RestockRequest::FINANCE_REJECTED,
            ], true), 403);
        }
        $restock->load(['supplier', 'requester', 'adminApprover', 'financeApprover', 'receiver', 'items.product', 'items.serials']);
        return view('restocks.show', compact('restock', 'role'));
    }

    public function adminApprove(Request $request, RestockRequest $restock): RedirectResponse
    {
        $this->workflow->approveByAdmin($restock, $request->user());
        return back()->with('success', 'Pengajuan disetujui dan masuk antrean Keuangan.');
    }

    public function adminReject(Request $request, RestockRequest $restock): RedirectResponse
    {
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'min:5', 'max:500']]);
        $this->workflow->rejectByAdmin($restock, $request->user(), $data['rejection_reason']);
        return back()->with('success', 'Pengajuan ditolak Admin.');
    }

    public function financeApprove(Request $request, RestockRequest $restock): RedirectResponse
    {
        $data = $request->validate([
            'payment_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);
        $path = $request->file('payment_proof')->store('restock-payment-proofs');
        try {
            $this->workflow->approveByFinance($restock, $request->user(), $path);
        } catch (\Throwable $exception) {
            Storage::delete($path);
            throw $exception;
        }
        return back()->with('success', 'Dana disetujui, bukti pembayaran supplier tersimpan, dan pengajuan menunggu penerimaan Gudang.');
    }

    public function financeReject(Request $request, RestockRequest $restock): RedirectResponse
    {
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'min:5', 'max:500']]);
        $this->workflow->rejectByFinance($restock, $request->user(), $data['rejection_reason']);
        return back()->with('success', 'Pencairan dana ditolak Keuangan.');
    }

    public function paymentProof(Request $request, RestockRequest $restock)
    {
        $role = $request->user()->role;
        if ($role === 'gudang') {
            abort_unless((int) $restock->requested_by === (int) $request->user()->id, 403);
        } elseif ($role === 'keuangan') {
            abort_unless(in_array($restock->status, [
                RestockRequest::FINANCE_APPROVED,
                RestockRequest::RECEIVED,
            ], true), 403);
        }

        abort_unless($restock->payment_proof_path && Storage::exists($restock->payment_proof_path), 404);
        return Storage::download($restock->payment_proof_path);
    }

    public function receive(Request $request, RestockRequest $restock): RedirectResponse
    {
        $data = $request->validate([
            'serial_numbers' => ['nullable', 'array'],
            'serial_numbers.*' => ['nullable', 'string', 'max:20000'],
        ]);
        $this->workflow->receive($restock, $request->user(), $data['serial_numbers'] ?? []);
        return back()->with('success', 'Barang diterima. Stok diperbarui satu kali dan kartu stok dicatat.');
    }
}