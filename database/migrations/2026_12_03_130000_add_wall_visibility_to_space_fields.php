<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('space_fields', function (Blueprint $table): void {
            $table->boolean('show_on_wall')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('space_fields', function (Blueprint $table): void {
            $table->dropColumn('show_on_wall');
        });
    }
};
