<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('owner_token', 64)->index();   // anonymous owner (session), no auth needed
            $table->string('business_name');
            $table->string('city')->nullable();
            $table->string('status', 24)->default('draft')->index();
            // draft | resolving | extracting | needs_input | generating | ready | published | failed
            $table->string('status_message')->nullable();
            $table->json('candidate')->nullable();         // the business the user confirmed (name, address, place url...)
            $table->string('slug')->nullable()->unique();
            $table->string('theme', 24)->default('modern');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sites');
    }
};
