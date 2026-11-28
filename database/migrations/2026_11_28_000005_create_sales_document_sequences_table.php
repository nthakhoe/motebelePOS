<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_document_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            // 0 means company-wide sequence; otherwise this is a branch ID.
            // Deliberately not a nullable FK so the unique key works consistently in MySQL.
            $table->unsignedBigInteger('branch_id')->default(0);
            $table->string('document_type', 30); // quotation, delivery_note, etc.
            $table->unsignedBigInteger('next_number')->default(1);
            $table->timestamps();

            $table->unique(['company_id', 'branch_id', 'document_type'], 'sales_doc_sequence_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_document_sequences');
    }
};
