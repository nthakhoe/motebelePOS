<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_document_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained()->cascadeOnDelete();

            // A quotation with total below this amount is automatically approved.
            // A quotation at or above the threshold requires manager approval.
            $table->decimal('quotation_approval_threshold', 18, 2)->default(10000.00);
            $table->string('quotation_number_prefix', 20)->default('QUO');
            $table->unsignedTinyInteger('quotation_number_padding')->default(6);
            $table->boolean('quotation_approval_enabled')->default(true);
            $table->boolean('require_customer_before_quotation')->default(true);
            $table->unsignedSmallInteger('default_validity_days')->default(30);
            $table->text('default_terms_and_conditions')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_document_settings');
    }
};
