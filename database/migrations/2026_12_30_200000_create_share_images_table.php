<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('share_images', function (Blueprint $table) {
            $table->id();
            $table->string('key', 16)->unique();   // the part after /s/
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 200);
            $table->string('image_path');
            $table->string('target', 2048);        // path on this site the card leads to
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('share_images');
    }
};
