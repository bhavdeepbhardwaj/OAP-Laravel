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
        Schema::table('users_password_histories', function (Blueprint $table) {
            $table->index(
                ['user_id', 'id'],
                'uph_user_id_id_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users_password_histories', function (Blueprint $table) {
            $table->dropIndex('uph_user_id_id_index');
        });
    }
};
