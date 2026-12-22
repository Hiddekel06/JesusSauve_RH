<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Destinataire d'un message : état de chaque canal, et lecture dans l'application. */
class MessageRecipient extends Model
{
    protected $fillable = ['message_id', 'user_id', 'push_status', 'sms_status', 'email_status', 'error', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
