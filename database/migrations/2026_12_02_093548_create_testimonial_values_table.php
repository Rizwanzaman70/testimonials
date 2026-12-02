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
        Schema::create('testimonial_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('testimonial_id')->constrained()->cascadeOnDelete();
            $table->foreignId('space_field_id')->constrained()->restrictOnDelete();
            $table->foreignId('space_id')->constrained()->cascadeOnDelete();
            $table->text('value')->nullable();
            $table->timestamps();

            $table->unique(['testimonial_id', 'space_field_id']);
            $table->index('space_field_id');
            $table->index('space_id');

            // Target for the composite foreign keys below.
            $table->unique(['id', 'space_id']);

            // The answer's testimonial must belong to the same space.
            $table->foreign(['testimonial_id', 'space_id'])
                ->references(['id', 'space_id'])
                ->on('testimonials')
                ->cascadeOnDelete();

            // The answered field must belong to the same space.
            //
            // This key is RESTRICT, not CASCADE: an answered field carries
            // historical answers that must survive. The database refuses to
            // remove a field that has been answered, so the only way to purge
            // those answers is to remove the testimonial that holds them
            // first — which is exactly the ordering the permanent purge
            // needs. Retirement (`lifecycle = 'retired'`) is a state change
            // rather than a row removal, so the answers are preserved there
            // too.
            $table->foreign(['space_field_id', 'space_id'])
                ->references(['id', 'space_id'])
                ->on('space_fields')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('testimonial_values');
    }
};
