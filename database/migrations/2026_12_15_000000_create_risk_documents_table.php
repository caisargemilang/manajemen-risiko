<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('risk_documents')) {
            Schema::create('risk_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('risk_id')->constrained('risks')->cascadeOnDelete();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('label', 255)->nullable();
                $table->string('file_path', 500)->nullable();
                $table->string('original_name', 255)->nullable();
                $table->string('external_url', 1000)->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->timestamps();

                $table->index(['risk_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_documents');
    }
};
