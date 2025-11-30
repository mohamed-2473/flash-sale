<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('webhook_events_processed', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('provider_event_id');
            $table->longText('payload_json');
            $table->timestamp('processed_at');
            $table->timestamps();

            $table->unique(['provider_event_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('webhook_events_processed');
    }
};
