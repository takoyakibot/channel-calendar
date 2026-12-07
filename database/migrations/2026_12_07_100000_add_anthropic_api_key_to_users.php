<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Each user's own Claude API key, for reading a pasted schedule announcement
     * into manual entries. Stored encrypted (the model casts it), so it is text.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('anthropic_api_key')->nullable()->after('preferences');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('anthropic_api_key');
        });
    }
};
