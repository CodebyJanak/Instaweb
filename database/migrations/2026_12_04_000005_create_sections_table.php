<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('type', 24);                     // hero | about | services | ...
            $table->unsignedSmallInteger('position')->default(0);
            $table->json('content');
            $table->unsignedInteger('version')->default(1);
            $table->boolean('edited_by_user')->default(false);
            $table->timestamps();

            $table->unique(['site_id', 'type']);
            $table->index(['site_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sections');
    }
};
