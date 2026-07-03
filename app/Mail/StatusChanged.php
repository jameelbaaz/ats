<?php

namespace App\Mail;

use App\Models\Applicant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StatusChanged extends Mailable
{
    use Queueable, SerializesModels;

    public string $statusLabel;

    public function __construct(
        public Applicant $applicant,
        public string $newStatus,
    ) {
        $this->statusLabel = match ($newStatus) {
            'in_review'            => 'In Review',
            'selected'             => 'Selected',
            'not_selected'         => 'Not Selected',
            default                => 'Interview Scheduled',
        };
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Application Status Has Been Updated',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.status-changed',
        );
    }
}
