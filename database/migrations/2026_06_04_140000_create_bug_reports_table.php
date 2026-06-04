<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bug_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('url', 1024)->nullable();
            $table->text('user_agent')->nullable();
            $table->text('description');
            $table->string('screenshot_disk')->nullable();
            $table->string('screenshot_path')->nullable();
            $table->string('screenshot_mime', 128)->nullable();
            $table->unsignedBigInteger('screenshot_size_bytes')->nullable();
            $table->string('status')->default('new')->index();
            $table->text('triage_notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('reporter_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bug_reports');
    }
};
