<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16);                     // social | gbp | link | file | web | manual
            $table->string('label')->nullable();            // e.g. instagram, original filename
            $table->text('url')->nullable();
            $table->string('file_path')->nullable();
            $table->string('mime', 100)->nullable();
            $table->string('status', 16)->default('pending'); // pending | ok | blocked | failed | skipped
            $table->longText('raw_text')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index(['site_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sources');
    }
};
