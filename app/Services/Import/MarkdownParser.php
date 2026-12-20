<?php

namespace App\Services\Import;

use App\Models\Topic;

/**
 * Parser format Markdown / teks tempel untuk import roadmap JalurBelajar.
 */
class MarkdownParser
{
    /**
     * @return array{goal_title: string, stages: array<int, array<string, mixed>>, warnings: array<int, string>, errors: array<int, string>}
     */
    public function parse(string $content): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $content) ?: [];
        $goalTitle = '';
        $stages = [];
        $warnings = [];
        $errors = [];

        $currentStageIndex = null;
        $currentTopicIndex = null;

        foreach ($lines as $index => $rawLine) {
            $lineNumber = $index + 1;
            $trimmed = trim($rawLine);

            if ($trimmed === '') {
                continue;
            }

            if (preg_match('/^#\s+(.+)$/', $trimmed, $m)) {
                if ($goalTitle === '') {
                    $goalTitle = trim($m[1]);
                }

                continue;
            }

            if (preg_match('/^##\s+(.+)$/', $trimmed, $m)) {
                $stages[] = [
                    'title' => trim($m[1]),
                    'description' => null,
                    'topics' => [],
                ];
                $currentStageIndex = count($stages) - 1;
                $currentTopicIndex = null;

                continue;
            }

            // Daftar bertingkat (indentasi >= 2 spasi atau tab) -> sub-tugas
            if (preg_match('/^(?:\t|\s{2,})[-*+]\s+(.+)$/', $rawLine, $m)) {
                if ($currentStageIndex === null || $currentTopicIndex === null) {
                    $warnings[] = "Baris {$lineNumber}: Sub-tugas dilewati karena tidak berada di bawah topik.";
                    continue;
                }

                $taskTitle = trim($m[1]);
                if ($taskTitle !== '') {
                    $stages[$currentStageIndex]['topics'][$currentTopicIndex]['tasks'][] = $taskTitle;
                }

                continue;
            }

            // Item daftar utama -> topik
            if (preg_match('/^[-*+]\s+(.+)$/', $trimmed, $m)) {
                if ($currentStageIndex === null) {
                    $stages[] = [
                        'title' => 'Tanpa tahap',
                        'description' => null,
                        'topics' => [],
                    ];
                    $currentStageIndex = count($stages) - 1;
                }

                $topicText = trim($m[1]);
                $estimatedHours = null;
                $link = null;
                $linkTitle = null;

                if (preg_match('/\[([^\]]+)\]\(([^)]+)\)/', $topicText, $lm)) {
                    $linkTitle = trim($lm[1]);
                    $candidateUrl = trim($lm[2]);
                    if ($this->isSafeHttpUrl($candidateUrl)) {
                        $link = $candidateUrl;
                    } else {
                        $errors[] = "Baris {$lineNumber}: URL '{$candidateUrl}' tidak valid (hanya http atau https yang diterima).";
                    }
                    $topicText = trim(str_replace($lm[0], '', $topicText));
                }

                if (preg_match('/\(\s*([0-9]+(?:[.,][0-9]+)?)\s*jam\s*\)/i', $topicText, $hm)) {
                    $estimatedHours = (float) str_replace(',', '.', $hm[1]);
                    $topicText = trim(str_replace($hm[0], '', $topicText));
                }

                if ($topicText === '') {
                    $errors[] = "Baris {$lineNumber}: Judul topik tidak boleh kosong.";
                    continue;
                }

                $stages[$currentStageIndex]['topics'][] = [
                    'title' => $topicText,
                    'description' => null,
                    'estimated_hours' => $estimatedHours,
                    'due_date' => null,
                    'status' => Topic::STATUS_BELUM_MULAI,
                    'link' => $link,
                    'link_title' => $linkTitle,
                    'tasks' => [],
                ];
                $currentTopicIndex = count($stages[$currentStageIndex]['topics']) - 1;
            }
        }

        $topicsCount = array_sum(array_map(fn ($s) => count($s['topics']), $stages));
        if ($topicsCount === 0) {
            $errors[] = 'Tidak ada topik yang berhasil dibaca dari teks Markdown.';
        }

        return [
            'goal_title' => $goalTitle ?: 'Roadmap Impor',
            'stages' => $stages,
            'warnings' => $warnings,
            'errors' => $errors,
        ];
    }

    private function isSafeHttpUrl(string $url): bool
    {
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = parse_url($url, PHP_URL_HOST);

        return in_array($scheme, ['http', 'https'], true) && ! empty($host);
    }
}
