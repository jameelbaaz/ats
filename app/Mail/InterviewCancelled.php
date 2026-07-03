<?php

namespace App\Mail;

use App\Models\Applicant;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InterviewCancelled extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Applicant $applicant,
        public ?Carbon $previousScheduledAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Interview Cancelled — ' . ($this->applicant->job->title ?? 'Position'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.interview-cancelled',
        );
    }
}
