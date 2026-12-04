<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Golden rule: never invent facts. When unsure, we ask the user here.
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 16);                     // candidate | conflict | missing
            $table->string('field', 40)->nullable();
            $table->text('prompt');
            $table->json('options')->nullable();            // choices for the user (may be empty for free text)
            $table->text('answer')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['site_id', 'resolved_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
