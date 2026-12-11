<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_terms', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique(); // e.g. 2526-A, generated from start_year + semester
            $table->unsignedSmallInteger('start_year'); // 2025 for school year 2025-2026
            $table->char('semester', 1); // A = First Sem, B = Second Sem
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_current')->default(false);
            $table->timestamps();
        });

        Schema::table('projects', function (Blueprint $table) {
            // Nullable for projects made before terms existed. Deleting a term in use is blocked in the app.
            $table->foreignId('school_term_id')->nullable()->after('department')->constrained('school_terms')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('school_term_id');
        });

        Schema::dropIfExists('school_terms');
    }
};
