<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();

            $table->string('quotation_number', 60)->unique();
            $table->string('status', 30)->default('draft')->index();
            // draft, pending_approval, approved, rejected, sent, accepted,
            // converted, expired, cancelled

            $table->date('quotation_date');
            $table->date('valid_until')->nullable();
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('discount', 18, 2)->default(0);
            $table->decimal('tax', 18, 2)->default(0);
            $table->decimal('total', 18, 2)->default(0);

            $table->text('customer_notes')->nullable();
            $table->text('terms_and_conditions')->nullable();
            $table->text('internal_notes')->nullable();

            $table->decimal('approval_threshold_snapshot', 18, 2)->nullable();
            $table->foreignId('submitted_for_approval_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_for_approval_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->timestamp('sent_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->string('accepted_by_name')->nullable();
            $table->text('acceptance_notes')->nullable();
            $table->timestamp('converted_at')->nullable();
            // Populated when the accepted quotation is converted to the existing sales table.
            $table->unsignedBigInteger('converted_sale_id')->nullable()->unique();

            $table->unsignedInteger('revision_number')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'branch_id', 'status']);
            $table->index(['customer_id', 'quotation_date']);
            $table->index('valid_until');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotations');
    }
};
