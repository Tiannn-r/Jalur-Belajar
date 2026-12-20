<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email cadangan pengingat belajar & streak terancam (tanpa memerlukan template Blade baru).
 */
class StudyReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $reminderTitle,
        public readonly string $reminderBody,
        public readonly string $actionUrl,
        public readonly string $userName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[JalurBelajar] {$this->reminderTitle}",
        );
    }

    public function content(): Content
    {
        $html = sprintf(
            '<div style="font-family:sans-serif;max-width:520px;margin:0 auto;padding:24px;color:#1f2937;">'
            .'<h2 style="margin:0 0 12px;color:#b84a45;">%s</h2>'
            .'<p style="margin:0 0 12px;">Halo %s,</p>'
            .'<p style="margin:0 0 20px;line-height:1.6;">%s</p>'
            .'<p style="margin:0 0 20px;"><a href="%s" style="display:inline-block;background:#b84a45;color:#ffffff;padding:10px 18px;border-radius:8px;text-decoration:none;font-weight:600;">Buka JalurBelajar</a></p>'
            .'<p style="font-size:12px;color:#6b7280;">Kamu dapat mengubah jadwal pengingat kapan saja di menu Notifikasi.</p>'
            .'</div>',
            e($this->reminderTitle),
            e($this->userName),
            e($this->reminderBody),
            e($this->actionUrl),
        );

        return new Content(
            htmlString: $html,
        );
    }
}
