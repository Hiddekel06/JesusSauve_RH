<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Paramètres saisis dans l'application (identifiants SMTP, fournisseur SMS, clés push…), chiffrés.
        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Appareils (navigateur / PWA) abonnés aux notifications push.
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('endpoint');
            $table->char('endpoint_hash', 64)->unique();
            $table->string('public_key');
            $table->string('auth_token');
            $table->string('content_encoding')->default('aes128gcm');
            $table->string('user_agent')->nullable();
            $table->timestamps();
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('body');
            $table->string('url')->nullable();
            $table->json('audience');
            $table->json('channels');
            $table->string('source')->default('manual'); // manual, pta_new, pta_reminder
            $table->string('source_key')->nullable()->unique();
            $table->unsignedInteger('recipients_count')->default(0);
            $table->json('stats')->nullable();
            $table->string('status')->default('queued'); // queued, sending, sent
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('message_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('push_status')->nullable();  // sent, failed, none (aucun appareil)
            $table->string('sms_status')->nullable();   // sent, failed, none (pas de numéro)
            $table->string('email_status')->nullable(); // sent, failed, none (pas d'email)
            $table->text('error')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->unique(['message_id', 'user_id']);
            $table->index(['user_id', 'read_at']);
        });

        foreach (['admin', 'responsible'] as $slug) {
            $role = DB::table('roles')->where('slug', $slug)->first();
            if ($role) {
                $permissions = array_values(array_unique(array_merge(json_decode($role->permissions ?? '[]', true) ?: [], ['communications.send'])));
                DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode($permissions)]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('message_recipients');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('push_subscriptions');
        Schema::dropIfExists('app_settings');
    }
};
