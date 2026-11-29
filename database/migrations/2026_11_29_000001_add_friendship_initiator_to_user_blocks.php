<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('user_blocks', function (Blueprint $table): void {
            $table->foreignId('friendship_initiator_id')
                ->nullable()
                ->constrained('users')
                ->after('friendship_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_blocks', function (Blueprint $table): void {
            $table->dropForeign(['friendship_initiator_id']);
            $table->dropColumn('friendship_initiator_id');
        });
    }
};
