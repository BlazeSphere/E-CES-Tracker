<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        // Backfill every category already used by a project, so existing
        // projects still pass `exists:categories,name` validation when edited.
        $now = now();
        DB::table('projects')
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category')
            ->each(fn ($name) => DB::table('categories')->insert([
                'name' => $name,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
