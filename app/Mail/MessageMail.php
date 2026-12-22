<?php

namespace App\Mail;

use App\Models\Message;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class MessageMail extends Mailable
{
    public function __construct(public Message $messageModel) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->messageModel->title);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.message', with: [
            'item' => $this->messageModel,
            'link' => route('notifications.show', $this->messageModel),
        ]);
    }
}
