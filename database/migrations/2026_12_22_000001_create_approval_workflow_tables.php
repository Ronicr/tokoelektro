<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Produk lama tetap aktif; produk baru ditetapkan PENDING_ADMIN oleh ProductController.
            $table->string('approval_status', 30)->default('ACTIVE')->index();
            $table->string('rejection_reason')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedInteger('reserved_stock')->default(0);
            $table->boolean('tracks_serial')->default(false);
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->string('channel', 20)->default('POS')->index();
            $table->unsignedBigInteger('cash_tendered_amount')->default(0);
            $table->string('payment_proof_path')->nullable();
            $table->foreignId('payment_verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('payment_verified_at')->nullable();
            $table->foreignId('packed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('packed_at')->nullable();
            $table->foreignId('shipped_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('shipping_tracking_no', 100)->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('completed_at')->nullable();
        });

        DB::table('sales')->where('status', 'completed')->update(['status' => 'COMPLETED']);
        DB::table('sales')->where('status', 'cancelled')->update(['status' => 'CANCELLED']);
        // Historical completed sales predate this workflow; preserve their revenue date.
        DB::table('sales')->where('status', 'COMPLETED')->whereNull('payment_verified_at')
            ->update(['payment_verified_at' => DB::raw('sale_date')]);

        Schema::create('restock_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no', 40)->unique();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->string('status', 30)->default('SUBMITTED_TO_ADMIN')->index();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('approved_by_admin')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('admin_approved_at')->nullable();
            $table->foreignId('approved_by_finance')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finance_approved_at')->nullable();
            $table->string('payment_proof_path')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('received_at')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('total')->default(0);
            $table->timestamps();
        });

        Schema::create('restock_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restock_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('subtotal');
            $table->timestamps();
        });

        Schema::create('product_serials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('restock_request_item_id')->nullable()->constrained('restock_request_items')->nullOnDelete();
            $table->foreignId('sale_item_id')->nullable()->constrained('sale_items')->nullOnDelete();
            $table->string('serial_number', 120)->unique();
            $table->string('status', 20)->default('AVAILABLE')->index();
            $table->timestamps();
            $table->index(['product_id', 'status']);
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 80)->index();
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('description', 500);
            $table->json('properties')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->index(['subject_type', 'subject_id']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('product_serials');
        Schema::dropIfExists('restock_request_items');
        Schema::dropIfExists('restock_requests');

        Schema::table('sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_verified_by');
            $table->dropConstrainedForeignId('packed_by');
            $table->dropConstrainedForeignId('shipped_by');
            $table->dropColumn([
                'channel', 'cash_tendered_amount', 'payment_proof_path', 'payment_verified_at', 'packed_at',
                'shipping_tracking_no', 'shipped_at', 'completed_at',
            ]);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('submitted_by');
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn([
                'approval_status', 'rejection_reason', 'approved_at',
                'reserved_stock', 'tracks_serial',
            ]);
        });
    }
};