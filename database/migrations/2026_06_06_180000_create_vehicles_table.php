<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();

            $table->string('slug')->unique();
            $table->string('make');
            $table->string('model');
            $table->smallInteger('year_made');
            $table->string('trim')->nullable();

            $table->string('vin')->nullable()->unique();
            $table->string('registration_number')->nullable()->unique();
            $table->string('color')->nullable();
            $table->unsignedInteger('mileage_km')->default(0);

            $table->string('condition', 32)->default('used');
            $table->string('body_type', 32)->nullable();
            $table->string('fuel_type', 32)->nullable();
            $table->string('transmission', 32)->nullable();
            $table->unsignedSmallInteger('seats')->nullable();

            $table->bigInteger('price_minor')->nullable();
            $table->bigInteger('work_and_pay_price_minor')->nullable();
            $table->char('currency_code', 3)->default('GHS');

            $table->string('status', 32)->default('draft')->index();

            $table->text('description')->nullable();
            $table->json('features')->nullable();

            $table->foreignId('created_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('listed_at')->nullable();
            $table->timestamps();

            $table->index(['make', 'model']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
