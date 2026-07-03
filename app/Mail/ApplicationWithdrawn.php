<?php

namespace App\Mail;

use App\Models\Applicant;
use App\Models\Job;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ApplicationWithdrawn extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Applicant $applicant,
        public Job $job,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Application Withdrawn — ' . $this->job->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.application-withdrawn',
        );
    }
}
