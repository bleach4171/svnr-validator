<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('svnr_validations', function (Blueprint $table) {
            $table->id();
            $table->string('svnr', 10);
            $table->string('birthdate', 10);
            $table->boolean('is_valid');
            $table->text('qr_data')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('svnr_validations');
    }
};
