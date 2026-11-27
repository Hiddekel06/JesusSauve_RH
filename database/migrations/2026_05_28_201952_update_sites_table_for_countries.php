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
        Schema::table('sites', function (Blueprint $table) {
            $table->foreignId('country_id')->nullable()->after('name')->constrained()->nullOnDelete();
            // On garde 'country' temporairement ou on le supprime si on repart de zéro
            $table->dropColumn('country');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->string('country')->after('name');
            $table->dropConstrainedForeignId('country_id');
        });
    }
};
