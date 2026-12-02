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
        Schema::create('embeds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('space_id')->constrained()->cascadeOnDelete();
            $table->char('public_id', 26)->unique();
            $table->string('name', 120);
            $table->string('layout', 16)->default('masonry');
            $table->string('theme_mode', 8)->default('light');
            $table->string('background_color', 20)->default('#ffffff');
            $table->boolean('animation_enabled')->default(false);
            $table->string('spacing_preset', 16)->default('comfortable');
            $table->string('card_style', 16)->default('elevated');
            $table->unsignedSmallInteger('item_limit')->default(12);
            $table->json('display_options')->nullable();
            $table->timestamps();

            // Target for the `embed_field_visibility` composite foreign key
            // over (id, space_id).
            $table->unique(['id', 'space_id']);
        });

        // The number of testimonials an embed renders at most. The bounds are
        // enforced by the database so that a write path which forgets the
        // range check cannot store an unusable limit.
        //
        // The schema builder of this framework version has no `check()`
        // helper, so the constraint is declared explicitly.
        DB::statement(
            'ALTER TABLE `embeds` ADD CONSTRAINT `embeds_item_limit_range_check` '
            .'CHECK (`item_limit` BETWEEN 1 AND 50)',
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('embeds');
    }
};
