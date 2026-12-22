<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rôles paramétrables. users.role garde le « slug » du rôle (aucun changement côté utilisateurs).
 * Les rôles existants sont créés avec les droits qu'ils avaient jusqu'ici.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('description')->nullable();
            $table->string('scope')->default('self');
            $table->json('permissions')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        $members = ['members.view', 'members.create', 'members.edit', 'members.import', 'members.export'];
        $attendance = ['attendance.team', 'attendance.correct', 'attendance.export'];

        $defaults = [
            ['super_admin', 'Super admin', "Tous les droits sur toute l'église, gère les rôles.", 'church', [], true],
            ['admin', 'Admin de site', 'Gère son site : membres, départements, pointage.', 'site', array_merge(
                ['dashboard.stats', 'members.assign_role', 'sites.view', 'departments.manage', 'attendance.configure', 'testimonies.manage'],
                $members, $attendance
            ), false],
            ['responsible', 'Responsable', 'Encadre les ouvriers de ses départements.', 'departments', array_merge(
                ['dashboard.stats', 'sites.view', 'testimonies.manage'],
                $members, $attendance
            ), false],
            ['pastor', 'Pasteur', null, 'self', [], false],
            ['deacon', 'Diacre', null, 'self', [], false],
            ['member', 'Membre', 'Rôle par défaut des nouveaux membres.', 'self', [], true],
        ];

        $now = now();
        foreach ($defaults as [$slug, $name, $description, $scope, $permissions, $system]) {
            DB::table('roles')->insert([
                'slug' => $slug, 'name' => $name, 'description' => $description, 'scope' => $scope,
                'permissions' => json_encode(array_values($permissions)), 'is_system' => $system,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // Rôles inconnus déjà présents en base : créés sans droit, pour pouvoir les régler.
        $known = array_column($defaults, 0);
        foreach (DB::table('users')->whereNotNull('role')->distinct()->pluck('role') as $slug) {
            if (! in_array($slug, $known, true)) {
                DB::table('roles')->insert([
                    'slug' => $slug, 'name' => ucfirst(str_replace('_', ' ', $slug)), 'scope' => 'self',
                    'permissions' => '[]', 'is_system' => false, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
