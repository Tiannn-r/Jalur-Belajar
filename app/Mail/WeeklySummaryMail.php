<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email ringkasan belajar mingguan opsional (Paket B, default mati per pengguna).
 */
class WeeklySummaryMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param array<string, mixed> $summary
     */
    public function __construct(
        public readonly string $userName,
        public readonly array $summary,
        public readonly string $summaryUrl,
    ) {}

    public function envelope(): Envelope
    {
        $label = $this->summary['period_label'] ?? 'Minggu Ini';

        return new Envelope(
            subject: "[JalurBelajar] Ringkasan Belajar — {$label}",
        );
    }

    public function content(): Content
    {
        $metrics = $this->summary['metrics'] ?? [];
        $totalMinutes = (int) ($metrics['total_minutes'] ?? 0);
        $tasksCompleted = (int) ($metrics['tasks_completed'] ?? 0);
        $litDays = (int) ($metrics['lit_days'] ?? 0);
        $topGoal = $metrics['top_goal']['title'] ?? '-';
        $periodLabel = (string) ($this->summary['period_label'] ?? 'Minggu Ini');

        $html = sprintf(
            '<div style="font-family:sans-serif;max-width:520px;margin:0 auto;padding:24px;color:#1f2937;">'
            .'<h2 style="margin:0 0 8px;color:#b84a45;">Ringkasan Belajar Mingguan</h2>'
            .'<p style="margin:0 0 16px;color:#6b7280;font-size:14px;">%s</p>'
            .'<p style="margin:0 0 12px;">Halo %s, berikut catatan belajarmu selama sepekan terakhir:</p>'
            .'<ul style="padding-left:20px;line-height:1.8;margin:0 0 20px;">'
            .'<li><strong>Total waktu belajar:</strong> %d menit</li>'
            .'<li><strong>Sub-tugas selesai:</strong> %d</li>'
            .'<li><strong>Hari menyala:</strong> %d hari</li>'
            .'<li><strong>Tujuan terbanyak:</strong> %s</li>'
            .'</ul>'
            .'<p style="margin:0 0 20px;"><a href="%s" style="display:inline-block;background:#b84a45;color:#ffffff;padding:10px 18px;border-radius:8px;text-decoration:none;font-weight:600;">Lihat Ringkasan Lengkap</a></p>'
            .'<p style="font-size:12px;color:#6b7280;">Kamu dapat mematikan email ringkasan mingguan kapan saja di menu Notifikasi.</p>'
            .'</div>',
            e($periodLabel),
            e($this->userName),
            $totalMinutes,
            $tasksCompleted,
            $litDays,
            e($topGoal),
            e($this->summaryUrl),
        );

        return new Content(
            htmlString: $html,
        );
    }
}
