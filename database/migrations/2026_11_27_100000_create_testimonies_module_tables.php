<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module Témoignages (département Médias).
 *
 * Flux : export WhatsApp (.zip) -> whatsapp_imports -> whatsapp_messages (bruts, dédoublonnés)
 *        -> tri humain -> testimonies (+ testimony_audios transcrits par Whisper).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Paramètres du module, un jeu par département (JSON fusionné avec les valeurs par défaut).
        Schema::create('testimony_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('settings')->nullable();
            $table->timestamps();
        });

        Schema::create('testimony_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('color', 20)->default('emerald');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['department_id', 'name']);
        });

        Schema::create('whatsapp_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('original_name');
            $table->string('archive_path');
            $table->char('file_hash', 64);
            $table->string('status', 20)->default('pending'); // pending, processing, completed, failed
            $table->string('platform', 20)->nullable();       // android, ios
            $table->json('stats')->nullable();
            $table->dateTime('period_start')->nullable();
            $table->dateTime('period_end')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['department_id', 'file_hash']);
        });

        Schema::create('testimonies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 40)->unique();
            $table->dateTime('received_at');
            $table->string('posted_by')->nullable();     // membre du groupe qui a posté
            $table->string('witness_name')->nullable();  // personne qui témoigne (souvent annoncée)
            $table->text('content')->nullable();
            $table->foreignId('testimony_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('to_review'); // to_review, validated, archived
            $table->string('source', 20)->default('whatsapp');  // whatsapp, manual
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['department_id', 'status', 'received_at']);
        });

        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->foreignId('whatsapp_import_id')->constrained()->cascadeOnDelete();
            $table->dateTime('sent_at');
            $table->string('sender')->nullable();
            $table->text('body')->nullable();
            $table->string('type', 20)->default('text'); // text, audio, image, video, document, sticker, system, deleted
            $table->string('media_filename')->nullable();
            $table->string('media_path')->nullable();
            $table->char('media_hash', 64)->nullable();
            $table->boolean('media_missing')->default(false);
            $table->char('fingerprint', 64);
            $table->boolean('is_candidate')->default(false);
            $table->string('candidate_reason', 30)->nullable(); // announcement, announced, audio, long_text, keyword
            $table->string('suggested_group', 40)->nullable();
            $table->string('suggested_witness')->nullable();
            $table->string('triage_status', 20)->default('pending'); // pending, linked, ignored
            $table->foreignId('testimony_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['department_id', 'fingerprint']);
            $table->index(['department_id', 'triage_status', 'sent_at']);
        });

        Schema::create('testimony_audios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('testimony_id')->constrained()->cascadeOnDelete();
            $table->foreignId('whatsapp_message_id')->nullable()->constrained()->nullOnDelete();
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 100)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->char('hash', 64)->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->string('transcription_status', 20)->default('pending'); // pending, processing, done, failed, disabled
            $table->longText('transcription_raw')->nullable(); // sortie brute de Whisper (jamais modifiée)
            $table->longText('transcription')->nullable();     // version corrigée à la main
            $table->string('transcription_model', 50)->nullable();
            $table->string('transcription_language', 10)->nullable();
            $table->text('transcription_error')->nullable();
            $table->timestamp('transcribed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('testimony_audios');
        Schema::dropIfExists('whatsapp_messages');
        Schema::dropIfExists('testimonies');
        Schema::dropIfExists('whatsapp_imports');
        Schema::dropIfExists('testimony_categories');
        Schema::dropIfExists('testimony_settings');
    }
};
