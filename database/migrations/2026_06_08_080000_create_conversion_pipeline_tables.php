<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->string('kind', 16)->default('individual');
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->string('region')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index('lead_id');
            $table->index('kind');
        });

        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->string('full_name');
            $table->date('dob')->nullable();
            $table->string('license_number')->nullable();
            $table->date('license_expires_at')->nullable();
            $table->string('phone')->nullable();
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_phone')->nullable();
            $table->string('status', 16)->default('active')->index();
            $table->timestamps();
            $table->index('customer_id');
        });

        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->string('reference')->unique();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->nullOnDelete();
            $table->string('type', 32);
            $table->bigInteger('total_amount_minor');
            $table->bigInteger('downpayment_minor')->default(0);
            $table->char('currency_code', 3)->default('GHS');
            $table->string('frequency', 16)->nullable();
            $table->unsignedSmallInteger('installments')->nullable();
            $table->bigInteger('installment_amount_minor')->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('status', 16)->default('draft')->index();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['type', 'status']);
        });

        Schema::create('payment_schedule_items', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->foreignId('contract_id')->constrained('contracts')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->date('due_date');
            $table->bigInteger('amount_minor');
            $table->bigInteger('paid_amount_minor')->default(0);
            $table->char('currency_code', 3)->default('GHS');
            $table->string('status', 16)->default('pending')->index();
            $table->timestamps();
            $table->unique(['contract_id', 'position']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->foreignId('contract_id')->constrained('contracts')->cascadeOnDelete();
            $table->foreignId('schedule_item_id')->nullable()->constrained('payment_schedule_items')->nullOnDelete();
            $table->timestamp('paid_at');
            $table->bigInteger('amount_minor');
            $table->char('currency_code', 3)->default('GHS');
            $table->string('method', 32);
            $table->string('reference')->nullable();
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['contract_id', 'paid_at']);
        });

        Schema::create('vehicle_sales', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->timestamp('sold_at');
            $table->bigInteger('sale_price_minor');
            $table->char('currency_code', 3)->default('GHS');
            $table->string('payment_method', 32)->nullable();
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('rental_agreements', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->bigInteger('rate_minor');
            $table->string('frequency', 16)->default('monthly');
            $table->char('currency_code', 3)->default('GHS');
            $table->string('status', 16)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('fleet_customers', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->string('account_manager_name')->nullable();
            $table->string('account_manager_phone')->nullable();
            $table->unsignedSmallInteger('fleet_size_estimate')->nullable();
            $table->string('status', 16)->default('prospect')->index();
            $table->timestamps();
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('vehicle_id')->constrained('customers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
        });
        Schema::dropIfExists('fleet_customers');
        Schema::dropIfExists('rental_agreements');
        Schema::dropIfExists('vehicle_sales');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('payment_schedule_items');
        Schema::dropIfExists('contracts');
        Schema::dropIfExists('drivers');
        Schema::dropIfExists('customers');
    }
};
