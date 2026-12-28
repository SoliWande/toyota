<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class StaffAccountApproved extends Mailable
{
    public function __construct(public string $staffName, public string $dealerName)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[Toyota Community] Tài khoản của bạn đã được phê duyệt');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.staff-account-approved', with: [
            'loginUrl' => rtrim(config('app.url'), '/').route('login', [], false),
        ]);
    }
}
