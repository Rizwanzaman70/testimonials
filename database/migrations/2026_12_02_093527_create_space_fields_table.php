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
        Schema::create('space_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('space_id')->constrained()->cascadeOnDelete();
            $table->string('field_key', 64);
            $table->string('label', 120);
            $table->string('field_type', 24);
            $table->boolean('is_predefined')->default(false);
            $table->string('mode', 16)->default('off');
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_public_displayable')->default(false);
            $table->string('lifecycle', 16)->default('active');
            $table->timestamps();

            $table->unique(['space_id', 'field_key']);
            $table->index(['space_id', 'display_order']);

            // Target for the `testimonial_values` and `embed_field_visibility`
            // composite foreign keys over (id, space_id).
            $table->unique(['id', 'space_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('space_fields');
    }
};
