
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registration_setup_tokens', function (Blueprint $table) {
            $table->id();

            $table->unsignedInteger('user_id')->unique();

            // SHA-256 hash of the actual setup token
            $table->string('token', 64);

            $table->timestamp('expires_at');

            $table->timestamps();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_setup_tokens');
    }
};
