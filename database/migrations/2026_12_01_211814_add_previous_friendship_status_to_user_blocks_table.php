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
        Schema::table('user_blocks', function (Blueprint $table) {
            $table->string('previous_friendship_status')->nullable()->after('were_friends');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_blocks', function (Blueprint $table) {
            $table->dropColumn('previous_friendship_status');
        });
    }
};
