
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('login_logs', function (Blueprint $table) {
            $table->unsignedInteger('user_id')
                ->nullable()
                ->after('id');

            $table->timestamp('login_at')
                ->nullable()
                ->after('user_id');

            $table->timestamp('logout_at')
                ->nullable()
                ->after('login_at');

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('login_logs', function (Blueprint $table) {
            $table->dropForeign(['user_id']);

            $table->dropColumn([
                'user_id',
                'login_at',
                'logout_at',
            ]);
        });
    }
};
