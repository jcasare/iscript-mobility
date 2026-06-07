<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StaffInvitation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $resetUrl,
        public string $invitedBy,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'You\'ve been invited to '.config('branding.name', config('app.name')),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.staff-invitation',
            with: [
                'brand' => (string) config('branding.name', config('app.name')),
                'name' => $this->user->name,
                'email' => $this->user->email,
                'resetUrl' => $this->resetUrl,
                'invitedBy' => $this->invitedBy,
            ],
        );
    }
}
