<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guarantor_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guarantor_id')->constrained()->cascadeOnDelete();
            $table->string('kind');
            $table->string('disk')->default('r2');
            $table->string('path');
            $table->string('original_filename')->nullable();
            $table->string('mime', 128)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->timestamps();

            $table->unique(['guarantor_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guarantor_documents');
    }
};
