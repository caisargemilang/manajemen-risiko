<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('risks', 'evidence_label')) {
            Schema::table('risks', function (Blueprint $table) {
                $table->string('evidence_label', 255)->nullable()->after('evidence_original_name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('risks', 'evidence_label')) {
            Schema::table('risks', function (Blueprint $table) {
                $table->dropColumn('evidence_label');
            });
        }
    }
};
