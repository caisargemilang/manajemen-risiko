<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete(); // user = unit kerja
            $t->string('code')->unique();                 // contoh: ITPLN-STR-01
            $t->unsignedTinyInteger('category');          // 1-14 (KR-01 s/d KR-14)
            $t->string('owner');                          // pemilik risiko (jabatan)
            $t->text('objective');                        // tujuan / sasaran
            $t->text('event');                            // risk event
            $t->text('cause');                            // risk cause
            $t->string('source');                         // Internal / Eksternal
            $t->text('control')->nullable();              // existing control
            $t->unsignedTinyInteger('li'); $t->unsignedTinyInteger('ii'); // inherent
            $t->unsignedTinyInteger('lr'); $t->unsignedTinyInteger('ir'); // residual
            $t->string('option');                         // opsi perlakuan
            $t->text('action')->nullable();
            $t->string('pic')->nullable();
            $t->date('due')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risks');
    }
};
