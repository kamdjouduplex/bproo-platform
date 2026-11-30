<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reference_items', function (Blueprint $table) {
            $table->id();
            $table->string('group', 40);
            $table->string('name');
            $table->string('code', 40)->nullable();
            $table->unsignedInteger('factor')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['group', 'name']);
            $table->unique(['group', 'code']);
            $table->index(['group', 'is_active']);
        });

        Schema::table('product_units', function (Blueprint $table) {
            $table->foreignId('reference_item_id')->nullable()->after('product_id')->constrained('reference_items')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('product_units', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reference_item_id');
        });

        Schema::dropIfExists('reference_items');
    }
};
