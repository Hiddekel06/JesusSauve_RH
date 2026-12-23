<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Events\Dispatcher;

/** Connexions, refus et mots de passe : tout ce qui passe par l'authentification est noté au journal. */
class AuthAuditSubscriber
{
    public function onLogin(Login $event): void
    {
        $user = $event->user instanceof User ? $event->user : null;
        $ip = request()->ip();

        // Première connexion depuis cette adresse, alors que la personne s'était déjà connectée ailleurs.
        $newIp = false;
        if ($user && $ip) {
            $known = AuditLog::where('user_id', $user->id)->where('event', 'auth.login');
            $newIp = (clone $known)->exists() && ! (clone $known)->where('ip', $ip)->exists();
        }

        Audit::record('auth.login', null, null, array_filter([
            'remember' => $event->remember ?: null,
            'new_ip' => $newIp ?: null,
        ]), $user);
    }

    public function onLogout(Logout $event): void
    {
        if ($event->user instanceof User) {
            Audit::record('auth.logout', null, null, [], $event->user);
        }
    }

    public function onFailed(Failed $event): void
    {
        $user = $event->user instanceof User ? $event->user : null;

        Audit::record(
            'auth.failed',
            null,
            $user ? 'Mot de passe incorrect' : 'Adresse inconnue',
            ['reason' => $user ? 'password' : 'unknown_email'],
            $user,
            (string) ($event->credentials['email'] ?? ''),
        );
    }

    public function onLockout(Lockout $event): void
    {
        $email = (string) $event->request->input('email');

        Audit::record('auth.lockout', null, 'Trop de tentatives : connexion suspendue quelques minutes', [],
            $email !== '' ? User::where('email', $email)->first() : null, $email);
    }

    public function onPasswordReset(PasswordReset $event): void
    {
        if ($event->user instanceof User) {
            // Le lien reçu par email vaut choix d'un mot de passe personnel.
            $event->user->forceFill(['must_change_password' => false])->save();
            Audit::record('auth.password_reset', null, 'Par le lien reçu par email', [], $event->user);
        }
    }

    public function onResetLinkSent(PasswordResetLinkSent $event): void
    {
        if ($event->user instanceof User) {
            Audit::record('auth.reset_link', null, null, [], $event->user, $event->user->email);
        }
    }


    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'onLogin',
            Logout::class => 'onLogout',
            Failed::class => 'onFailed',
            Lockout::class => 'onLockout',
            PasswordReset::class => 'onPasswordReset',
            PasswordResetLinkSent::class => 'onResetLinkSent',
        ];
    }
}
