<?php

namespace App\Modules\Notifications\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Renders transactional order and alert emails using module Blade templates.
 */
class OrderNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public string $template,
        public string $emailSubject,
        public array $data = [],
        public ?string $recipientName = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->emailSubject,
        );
    }

    public function content(): Content
    {
        $view = view()->exists("notifications::emails.{$this->template}")
            ? "notifications::emails.{$this->template}"
            : 'notifications::emails.generic';

        return new Content(
            view: $view,
            with: [
                'template' => $this->template,
                'data' => $this->data,
                'recipientName' => $this->recipientName,
                'emailSubject' => $this->emailSubject,
            ],
        );
    }
}
