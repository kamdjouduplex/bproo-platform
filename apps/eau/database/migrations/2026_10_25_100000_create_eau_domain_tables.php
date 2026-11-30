<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('sales')->index();
            $table->boolean('is_active')->default(true);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
        });

        Schema::create('stock_locks', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('token');
            $table->timestamp('updated_at')->nullable();
        });

        DB::table('stock_locks')->insert([
            'id' => 1,
            'token' => 'init',
            'updated_at' => now(),
        ]);

        Schema::create('sequences', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->unsignedInteger('value')->default(0);
        });

        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('sku')->unique();
            $table->string('packaging_format');
            $table->string('volume')->nullable();
            $table->string('unit');
            $table->decimal('selling_price', 14, 2);
            $table->decimal('production_cost', 14, 2)->nullable();
            $table->integer('stock_quantity')->default(0);
            $table->integer('min_stock')->default(0);
            $table->boolean('is_active')->default(true);
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('product_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->unsignedInteger('factor');
            $table->decimal('selling_price', 14, 2)->nullable();
            $table->boolean('is_base')->default(false);
            $table->timestamps();
            $table->unique(['product_id', 'name']);
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable()->index();
            $table->string('address')->nullable();
            $table->string('category')->nullable();
            $table->decimal('opening_balance', 14, 2)->default(0);
            $table->date('opened_on');
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_walk_in')->default(false);
            $table->timestamps();
        });

        Schema::create('customer_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->date('occurred_on');
            $table->decimal('amount', 14, 2);
            $table->string('reason');
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('production_batches', function (Blueprint $table) {
            $table->id();
            $table->date('production_date')->index();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('reference')->unique();
            $table->unsignedInteger('gross_quantity');
            $table->unsignedInteger('rejected_quantity')->default(0);
            $table->unsignedInteger('net_quantity');
            $table->decimal('material_cost', 14, 2)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('confirmed')->index();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('reversal_reason')->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->dateTime('sold_at')->index();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->decimal('subtotal', 14, 2);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('total', 14, 2);
            $table->decimal('amount_paid', 14, 2)->default(0);
            $table->decimal('balance', 14, 2)->default(0);
            $table->string('payment_status', 20)->default('unpaid')->index();
            $table->string('status', 20)->default('confirmed')->index();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('reversed_at')->nullable();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('reversal_reason')->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_unit_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('product_name');
            $table->string('unit_name');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('factor');
            $table->unsignedInteger('stock_quantity');
            $table->decimal('unit_price', 14, 2);
            $table->decimal('unit_cost', 14, 2)->nullable();
            $table->decimal('line_total', 14, 2);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->uuid('batch_key')->nullable()->index();
            $table->dateTime('paid_at')->index();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('amount', 14, 2);
            $table->decimal('applied_to_opening', 14, 2)->default(0);
            $table->string('method', 30);
            $table->string('transaction_reference')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('confirmed')->index();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('reversed_at')->nullable();
            $table->string('reversal_reason')->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->date('expense_date')->index();
            $table->foreignId('category_id')->constrained('expense_categories')->restrictOnDelete();
            $table->string('description');
            $table->decimal('amount', 14, 2);
            $table->string('payment_method', 30)->nullable();
            $table->string('payee')->nullable();
            $table->string('reference')->nullable();
            $table->boolean('is_paid')->default(false);
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('confirmed')->index();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('reversed_at')->nullable();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reversal_reason')->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->dateTime('occurred_at')->index();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->integer('quantity');
            $table->string('type', 40);
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('reason')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->integer('quantity_before');
            $table->integer('quantity_after');
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->timestamps();
            $table->index(['product_id', 'occurred_at']);
            $table->unique(['type', 'reference_type', 'reference_id'], 'stock_movements_source_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('production_batches');
        Schema::dropIfExists('customer_adjustments');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('product_units');
        Schema::dropIfExists('products');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('sequences');
        Schema::dropIfExists('stock_locks');
        Schema::dropIfExists('settings');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'is_active']);
        });
    }
};
