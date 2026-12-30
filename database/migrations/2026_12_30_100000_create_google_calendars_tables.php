<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('google_calendars', function (Blueprint $table) {
            $table->id();
            // Null once the group is gone: the next sync then deletes the calendar on Google.
            $table->foreignId('group_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('calendar_id')->unique();
            $table->string('summary');
            $table->dateTime('published_at')->nullable();   // when it became publicly readable
            $table->timestamps();
        });

        // What we last wrote, so a run only sends the differences.
        Schema::create('google_calendar_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('google_calendar_id')->constrained()->cascadeOnDelete();
            $table->string('event_id', 40);
            $table->string('payload_hash', 40);
            $table->timestamps();
            $table->unique(['google_calendar_id', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('google_calendar_events');
        Schema::dropIfExists('google_calendars');
    }
};
