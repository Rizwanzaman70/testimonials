<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('space_id')->constrained()->restrictOnDelete();
            $table->string('name', 160);
            $table->string('email', 255);
            $table->string('email_normalized', 255)->index();
            $table->text('text');
            $table->unsignedTinyInteger('rating')->nullable();
            $table->timestamp('consented_at')->nullable();
            $table->string('consent_text_version', 50)->nullable();
            $table->timestamp('consent_withdrawn_at')->nullable();
            $table->boolean('is_favourite')->default(false);
            $table->boolean('is_wall_of_love')->default(false);
            $table->boolean('is_hidden')->default(false);
            $table->timestamp('created_at')->nullable()->index();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();

            // Supports the canonical public visibility predicate.
            $table->index(['space_id', 'is_wall_of_love', 'is_hidden', 'deleted_at']);

            // Supports favourite-first ordering.
            $table->index(['space_id', 'is_favourite']);

            // Target for the `testimonial_values` composite foreign key over
            // (id, space_id).
            $table->unique(['id', 'space_id']);
        });

        // The rating is a score on a five-point scale. The constraint is
        // enforced by the database rather than only by application
        // validation, so a write path that forgets the range check cannot
        // store a rating of zero or of two hundred. A null rating is allowed:
        // the rating is optional unless the parent space enables it.
        //
        // The schema builder of this framework version has no `check()`
        // helper, so the constraint is declared explicitly.
        DB::statement(
            'ALTER TABLE `testimonials` ADD CONSTRAINT `testimonials_rating_range_check` '
            .'CHECK (`rating` IS NULL OR `rating` BETWEEN 1 AND 5)',
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('testimonials');
    }
};
