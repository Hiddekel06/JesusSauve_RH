<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Validation automatique : chaque date passée compte comme réalisée, sauf si on indique le contraire. */
    public function up(): void
    {
        Schema::table('pta_activities', function (Blueprint $table) {
            $table->boolean('auto_validate')->default(false)->after('status_note');
        });
    }

    public function down(): void
    {
        Schema::table('pta_activities', function (Blueprint $table) {
            $table->dropColumn('auto_validate');
        });
    }
};
