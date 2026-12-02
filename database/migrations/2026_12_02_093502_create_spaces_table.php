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
        Schema::create('spaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 160);
            $table->string('subtitle', 255)->nullable();
            $table->string('prompt', 500)->nullable();
            $table->string('slug', 120)->nullable()->unique();
            $table->string('deleted_slug', 120)->nullable()->index();
            $table->char('public_id', 26)->unique();
            $table->string('theme', 32)->default('minimal');
            $table->boolean('rating_enabled')->default(false);
            $table->string('status', 16)->default('active');
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status', 'deleted_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spaces');
    }
};
