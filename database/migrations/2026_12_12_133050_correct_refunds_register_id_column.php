<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Change INT UNSIGNED to BIGINT UNSIGNED.
        Schema::table('refunds', function (Blueprint $table) {
            $table->unsignedBigInteger('register_id')
                ->nullable()
                ->change();
        });

        // Link refunds to their actual register sessions.
        Schema::table('refunds', function (Blueprint $table) {
            $table->foreign('register_id')
                ->references('id')
                ->on('register_sessions')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            $table->dropForeign(['register_id']);
        });

        Schema::table('refunds', function (Blueprint $table) {
            $table->unsignedInteger('register_id')
                ->nullable()
                ->change();
        });
    }
};
