<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotation_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('acted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('revision_number')->default(1);
            $table->string('decision', 30)->default('pending'); // pending, approved, rejected, returned
            $table->text('comments')->nullable();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('acted_at')->nullable();
            $table->timestamps();

            $table->index(['quotation_id', 'revision_number']);
            $table->index(['reviewer_id', 'decision']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_approvals');
    }
};
