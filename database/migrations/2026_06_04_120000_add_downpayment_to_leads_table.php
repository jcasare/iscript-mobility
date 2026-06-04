<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->bigInteger('downpayment_minor')->nullable()->after('monthly_income_currency');
            $table->char('downpayment_currency', 3)->nullable()->after('downpayment_minor');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn(['downpayment_minor', 'downpayment_currency']);
        });
    }
};
