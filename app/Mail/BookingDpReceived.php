<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingDpReceived extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "DP diterima – Booking {$this->booking->code}");
    }

    public function content(): Content
    {
        $this->booking->loadMissing(['customer', 'package.service', 'photographer']);

        return new Content(markdown: 'emails.booking-dp', with: ['booking' => $this->booking]);
    }
}
