<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Module PTA (Plan de Travail Annuel) : calendrier du ministère. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pta_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('color')->default('slate');
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('pta_activities', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('pta_category_id')->nullable()->constrained('pta_categories')->nullOnDelete();
            // Niveau : toute l'église, un site ou un département.
            $table->string('level')->default('church');
            $table->foreignId('site_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('location')->nullable();
            $table->foreignId('responsible_id')->nullable()->constrained('users')->nullOnDelete();
            // planned, done, postponed, cancelled (activité ponctuelle ; pour une série : par occurrence).
            $table->string('status')->default('planned');
            $table->text('status_note')->nullable();
            // Récurrence : null, weekly, monthly_day, monthly_nth, yearly.
            $table->string('recurrence')->nullable();
            $table->unsignedTinyInteger('recurrence_interval')->default(1);
            $table->json('recurrence_days')->nullable();
            $table->tinyInteger('recurrence_nth')->nullable();
            $table->date('recurrence_until')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['start_date', 'end_date']);
            $table->index('level');
        });

        // Occurrence d'une série modifiée : statut propre, bilan, ou déplacée à une autre date.
        Schema::create('pta_occurrences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pta_activity_id')->constrained('pta_activities')->cascadeOnDelete();
            $table->date('date');
            $table->date('new_date')->nullable();
            $table->string('status')->default('planned');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['pta_activity_id', 'date']);
        });

        $now = now();
        foreach ([
            ['Culte', 'green'], ['Prière', 'teal'], ['Conférence / Convention', 'indigo'],
            ['Formation', 'blue'], ['Évangélisation', 'ochre'], ['Réunion', 'slate'],
            ['Jeunesse', 'plum'], ['Action sociale', 'rose'], ['Autre', 'brown'],
        ] as $i => [$name, $color]) {
            DB::table('pta_categories')->insert(['name' => $name, 'color' => $color, 'position' => $i, 'created_at' => $now, 'updated_at' => $now]);
        }

        // Admins de site et responsables : gestion du calendrier dans leur périmètre.
        if (Schema::hasTable('roles')) {
            foreach (['admin' => ['pta.manage', 'pta.categories'], 'responsible' => ['pta.manage']] as $slug => $add) {
                $role = DB::table('roles')->where('slug', $slug)->first();
                if ($role) {
                    $permissions = array_values(array_unique(array_merge(json_decode($role->permissions ?? '[]', true) ?: [], $add)));
                    DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode($permissions)]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pta_occurrences');
        Schema::dropIfExists('pta_activities');
        Schema::dropIfExists('pta_categories');
    }
};
