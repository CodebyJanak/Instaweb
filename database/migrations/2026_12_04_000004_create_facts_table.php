<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Every claim that may appear on the website lives here with its provenance.
        Schema::create('facts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_id')->nullable()->constrained()->nullOnDelete();
            $table->string('field', 40);                    // phone, email, address, hours, about, service, price, tagline, social...
            $table->text('value');
            $table->string('status', 16)->default('auto');  // auto | confirmed | conflict | rejected
            $table->text('evidence')->nullable();           // short quote/snippet the value came from
            $table->timestamps();

            $table->index(['site_id', 'field']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facts');
    }
};
