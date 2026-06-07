<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_disk', 32)->nullable()->after('email_verified_at');
            $table->string('avatar_path', 512)->nullable()->after('avatar_disk');
            $table->boolean('is_active')->default(true)->after('avatar_path')->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['avatar_disk', 'avatar_path', 'is_active']);
        });
    }
};
