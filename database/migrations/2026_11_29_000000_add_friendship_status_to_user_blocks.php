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
            $table->enum('friendship_status', ['pending', 'accepted'])->nullable()->after('were_friends');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_blocks', function (Blueprint $table): void {
            $table->dropColumn('friendship_status');
        });
    }
};
