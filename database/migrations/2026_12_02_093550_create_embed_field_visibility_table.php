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
        Schema::create('embed_field_visibility', function (Blueprint $table) {
            $table->id();
            $table->foreignId('embed_id')->constrained()->cascadeOnDelete();
            $table->foreignId('space_field_id')->constrained()->cascadeOnDelete();
            $table->foreignId('space_id')->constrained()->cascadeOnDelete();
            $table->boolean('visible')->default(false);
            $table->timestamps();

            $table->unique(['embed_id', 'space_field_id']);
            $table->index('space_field_id');

            // The row is bound to its embed, and cannot reference another
            // space's embed.
            $table->foreign(['embed_id', 'space_id'])
                ->references(['id', 'space_id'])
                ->on('embeds')
                ->cascadeOnDelete();

            // The row is bound to its field definition, and cannot reference
            // another space's field.
            //
            // This key is CASCADE, and deliberately so. A visibility row is a
            // rendering preference — "show this field in this embed" — and
            // not historical evidence. Once the embed is gone, or the field
            // definition is permanently removed, the preference has no
            // meaning and nothing is lost by removing it.
            //
            // This is deliberately *not* the same rule as the answer store.
            // `testimonial_values` holds the respondent's actual answers, so
            // its key to `space_fields` is RESTRICT and refuses to remove an
            // answered field. `embed_field_visibility` holds no respondent
            // data, so its key cascades. The two rules differ because the
            // retention requirements differ, not for symmetry's sake.
            $table->foreign(['space_field_id', 'space_id'])
                ->references(['id', 'space_id'])
                ->on('space_fields')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('embed_field_visibility');
    }
};
