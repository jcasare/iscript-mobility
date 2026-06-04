<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lead_documents', function (Blueprint $table) {
            $table->dropUnique(['lead_id', 'kind']);
            $table->string('description')->nullable()->after('kind');
        });

        Schema::table('guarantor_documents', function (Blueprint $table) {
            $table->dropUnique(['guarantor_id', 'kind']);
            $table->string('description')->nullable()->after('kind');
        });
    }

    public function down(): void
    {
        Schema::table('lead_documents', function (Blueprint $table) {
            $table->dropColumn('description');
            $table->unique(['lead_id', 'kind']);
        });

        Schema::table('guarantor_documents', function (Blueprint $table) {
            $table->dropColumn('description');
            $table->unique(['guarantor_id', 'kind']);
        });
    }
};
