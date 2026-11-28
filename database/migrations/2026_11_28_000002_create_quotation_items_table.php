<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained()->cascadeOnDelete();
            // Product may later be archived/deleted; retain the commercial snapshot.
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();

            $table->string('description');
            $table->decimal('quantity', 18, 3);
            $table->decimal('unit_price', 18, 2);
            $table->decimal('discount', 18, 2)->default(0);
            $table->decimal('tax_rate', 8, 2)->default(0);

            $table->unsignedInteger('lekuka_tax_id')->nullable();
            $table->string('lekuka_tax_type', 50)->nullable();
            $table->string('lekuka_tax_code', 20)->nullable();
            $table->unsignedInteger('lekuka_additional_tax_id')->nullable();
            $table->string('lekuka_additional_tax_type', 50)->nullable();
            $table->string('lekuka_additional_tax_code', 20)->nullable();
            $table->decimal('lekuka_additional_tax_rate', 15, 4)->nullable();

            $table->decimal('tax_amount', 18, 2)->default(0);
            $table->decimal('line_total', 18, 2)->default(0);
            $table->decimal('cost_price', 18, 2)->default(0);
            $table->text('remarks')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['quotation_id', 'sort_order']);
            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_items');
    }
};
