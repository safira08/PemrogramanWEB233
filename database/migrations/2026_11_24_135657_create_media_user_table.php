<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        //Migration Pivot
        Schema::create('media_user', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->foreignId('media_id')->constrained('media')->cascadeOnDelete();

            $table->text('notes')->nullable();

            $table->timestamps();
            $table->unique(['user_id', 'media_id']);
        });
    }


    //Batalkan migrasi (rollback) dengan menghapus tabel media_user.

    public function down(): void
    {
        Schema::dropIfExists('media_user');
    }
};

