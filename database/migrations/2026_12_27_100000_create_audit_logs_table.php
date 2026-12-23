<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Journal d'activité : connexions, refus, actions sensibles. Jamais de mot de passe ni de secret.
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('event', 60);
            // Auteur (null pour une tentative sur une adresse inconnue). Gardé même si le compte est supprimé.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // Adresse saisie lors d'une tentative de connexion.
            $table->string('email')->nullable();
            $table->nullableMorphs('subject');
            $table->string('description', 500)->nullable();
            $table->json('properties')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['event', 'created_at']);
            $table->index(['ip', 'created_at']);
            $table->index(['user_id', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
