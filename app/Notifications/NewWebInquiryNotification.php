<?php

namespace App\Notifications;

use App\Filament\Resources\Inquiries\InquiryResource;
use App\Models\Inquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// Tells the office about a new inquiry from the website; replying goes straight to the client.
class NewWebInquiryNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Inquiry $inquiry) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $i = $this->inquiry;

        $lines = collect([
            'Výlet' => $i->proposed_program_name,
            'Termín' => $i->approximate_dates,
            'Vybavení' => $i->itemsLabel(),
            'Jméno' => $i->client_name,
            'E-mail' => $i->client_email,
            'Telefon' => $i->client_phone,
            'Počet osob' => $i->people_count,
            'Jazyk' => $i->lang === 'en' ? 'angličtina' : null,
            'Poznámka' => $i->note,
        ])->filter()->map(fn ($value, $label) => "{$label}: {$value}")->implode("\n");

        $subject = 'Nová poptávka z webu – '.($i->proposed_program_name ?: $i->client_name);

        return (new MailMessage)
            ->subject($subject)
            ->replyTo($i->client_email, $i->client_name)
            ->view('emails.templated', [
                'subject' => $subject,
                'body' => $lines."\n\nOtevřít v systému: ".InquiryResource::getUrl('edit', ['record' => $i], panel: 'admin'),
            ]);
    }
}
