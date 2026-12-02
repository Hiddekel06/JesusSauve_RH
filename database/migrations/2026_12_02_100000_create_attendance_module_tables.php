<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module Pointage : chaque ouvrier (membre d'au moins un département) pointe son
 * entrée et sa sortie en scannant le QR code de son site, avec contrôle GPS.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('address');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->unsignedInteger('attendance_radius')->default(150)->after('longitude');      // mètres
            $table->unsignedInteger('attendance_max_accuracy')->default(150)->after('attendance_radius'); // mètres
            $table->string('timezone', 64)->nullable()->after('attendance_max_accuracy');
            $table->string('attendance_token', 64)->nullable()->unique()->after('timezone');
            $table->boolean('attendance_enabled')->default(true)->after('attendance_token');
        });

        // Horaires attendus (ex. culte du dimanche 8h) : servent à signaler retards et absences.
        Schema::create('attendance_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->cascadeOnDelete(); // null = tous les ouvriers du site
            $table->string('label');
            $table->unsignedTinyInteger('weekday');          // 0 = dimanche … 6 = samedi
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('tolerance_minutes')->default(10);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['site_id', 'weekday']);
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->date('date');                              // jour local du site
            $table->foreignId('attendance_schedule_id')->nullable()->constrained()->nullOnDelete();

            $table->timestamp('check_in_at');
            $table->decimal('check_in_latitude', 10, 7)->nullable();
            $table->decimal('check_in_longitude', 10, 7)->nullable();
            $table->unsignedInteger('check_in_accuracy')->nullable();
            $table->unsignedInteger('check_in_distance')->nullable();

            $table->timestamp('check_out_at')->nullable();
            $table->decimal('check_out_latitude', 10, 7)->nullable();
            $table->decimal('check_out_longitude', 10, 7)->nullable();
            $table->unsignedInteger('check_out_accuracy')->nullable();
            $table->unsignedInteger('check_out_distance')->nullable();
            // null = encore présent ; scanned ; forgotten (sortie oubliée) ; corrected (corrigée par un responsable)
            $table->string('check_out_status', 20)->nullable();

            $table->unsignedInteger('late_minutes')->nullable(); // > 0 = en retard
            $table->foreignId('corrected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('corrected_at')->nullable();
            $table->string('correction_note')->nullable();
            $table->timestamps();

            $table->index(['site_id', 'date']);
            $table->index(['user_id', 'date']);
            $table->index(['user_id', 'check_out_status']);
        });

        // Journal des pointages refusés (hors zone, GPS imprécis, QR invalide…).
        Schema::create('attendance_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 10)->nullable();         // in / out
            $table->string('reason', 40);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('accuracy')->nullable();
            $table->unsignedInteger('distance')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['site_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_attempts');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('attendance_schedules');

        Schema::table('sites', function (Blueprint $table) {
            $table->dropUnique(['attendance_token']);
            $table->dropColumn([
                'latitude', 'longitude', 'attendance_radius', 'attendance_max_accuracy',
                'timezone', 'attendance_token', 'attendance_enabled',
            ]);
        });
    }
};
