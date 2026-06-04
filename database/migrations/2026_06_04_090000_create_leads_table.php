<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 32);

            $table->string('lead_type');
            $table->string('status')->default('new')->index();

            $table->string('source')->nullable();
            $table->string('region')->nullable();
            $table->string('occupation')->nullable();

            $table->bigInteger('monthly_income_minor')->nullable();
            $table->char('monthly_income_currency', 3)->nullable();

            $table->string('vehicle_preference')->nullable();
            $table->text('notes')->nullable();

            $table->foreignId('assigned_to_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('converted_at')->nullable();
            $table->timestamp('rejected_at')->nullable();

            $table->timestamps();

            $table->index(['status', 'lead_type']);
            $table->index('phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
