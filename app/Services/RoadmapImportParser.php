<?php

namespace App\Services;

use App\Models\Topic;

/**
 * Parser roadmap dari Markdown/teks tempel, CSV (template), dan JSON.
 * Menerapkan batas item, validasi UTF-8, validasi URL http/https,
 * dan netralisasi sel CSV berbahaya (=, +, -, @) sesuai PRD bagian 2.6.
 */
class RoadmapImportParser
{
    public const MAX_STAGES = 20;
    public const MAX_TOPICS = 300;
    public const MAX_TASKS = 1000;

    /**
     * Parse konten berdasarkan format ('markdown', 'csv', atau 'json').
     *
     * @return array<string, mixed>
     */
    public function parse(string $content, string $format, string $sourceType = 'text'): array
    {
        $format = strtolower($format);

        if (! mb_check_encoding($content, 'UTF-8')) {
            return $this->emptyResult($format, $sourceType, [
                'File harus menggunakan encoding UTF-8 yang valid.',
            ]);
        }

        // Hapus UTF-8 BOM jika ada
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;

        if (trim($content) === '') {
            return $this->emptyResult($format, $sourceType, [
                'Isi roadmap kosong. Masukkan minimal satu topik.',
            ]);
        }

        $result = match ($format) {
            'csv' => $this->parseCsv($content, $sourceType),
            'json' => $this->parseJson($content, $sourceType),
            default => $this->parseMarkdown($content, $sourceType),
        };

        return $this->enforceLimits($result);
    }

    /**
     * Parse format Markdown / teks tempel:
     * # Judul Tujuan, ## Tahap, - Topik (10 jam) [Label](https://...), indentasi - Sub-tugas.
     *
     * @return array<string, mixed>
     */
    private function parseMarkdown(string $content, string $sourceType): array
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

            // Heading level 1 -> judul tujuan
            if (preg_match('/^#\s+(.+)$/', $trimmed, $m)) {
                if ($goalTitle === '') {
                    $goalTitle = trim($m[1]);
                }

                continue;
            }

            // Heading level 2 -> tahap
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

            // Item daftar bertingkat (indentasi >= 2 spasi atau tab) -> sub-tugas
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
                    // Item tanpa tahap masuk ke tahap otomatis bernama "Tanpa tahap" (PRD 2.6)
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

                // Ekstrak link Markdown [Teks](URL)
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

                // Ekstrak estimasi jam dalam kurung, misal (10 jam) atau (2.5 jam)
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

        if ($this->countTopics($stages) === 0) {
            $errors[] = 'Tidak ada topik yang berhasil dibaca dari teks Markdown.';
        }

        return $this->buildResult($goalTitle ?: 'Roadmap Impor', 'markdown', $sourceType, $stages, $warnings, $errors);
    }

    /**
     * Parse format CSV sesuai template PRD 2.6.
     *
     * @return array<string, mixed>
     */
    private function parseCsv(string $content, string $sourceType): array
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $header = fgetcsv($handle);
        if (! is_array($header) || count($header) === 0) {
            fclose($handle);

            return $this->emptyResult('csv', $sourceType, ['Header CSV tidak terbaca.']);
        }

        $columns = array_map(fn ($col) => strtolower(trim((string) $col)), $header);
        if (! in_array('tahap', $columns, true) || ! in_array('topik', $columns, true)) {
            fclose($handle);

            return $this->emptyResult('csv', $sourceType, [
                'File CSV wajib memiliki kolom "tahap" dan "topik".',
            ]);
        }

        $stagesMap = [];
        $warnings = [];
        $errors = [];
        $rowNumber = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;

            // Lewati baris kosong sepenuhnya
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $assoc = [];
            foreach ($columns as $i => $colName) {
                $assoc[$colName] = isset($row[$i]) ? trim((string) $row[$i]) : '';
            }

            $stageTitle = $this->neutralizeCsvCell($assoc['tahap'] ?? '', $rowNumber, 'tahap', $warnings);
            $topicTitle = $this->neutralizeCsvCell($assoc['topik'] ?? '', $rowNumber, 'topik', $warnings);
            $description = $this->neutralizeCsvCell($assoc['deskripsi'] ?? '', $rowNumber, 'deskripsi', $warnings);

            if ($stageTitle === '') {
                $stageTitle = 'Tanpa tahap';
                $warnings[] = "Baris {$rowNumber}: Kolom tahap kosong, dimasukkan ke \"Tanpa tahap\".";
            }

            if ($topicTitle === '') {
                $errors[] = "Baris {$rowNumber}: Kolom topik wajib diisi.";
                continue;
            }

            $estimatedHours = null;
            if (($assoc['estimasi_jam'] ?? '') !== '') {
                $normalized = str_replace(',', '.', $assoc['estimasi_jam']);
                if (is_numeric($normalized) && (float) $normalized >= 0) {
                    $estimatedHours = (float) $normalized;
                } else {
                    $errors[] = "Baris {$rowNumber}: Nilai estimasi_jam harus berupa angka.";
                }
            }

            $dueDate = null;
            if (($assoc['tanggal_target'] ?? '') !== '') {
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $assoc['tanggal_target'])) {
                    $dueDate = $assoc['tanggal_target'];
                } else {
                    $errors[] = "Baris {$rowNumber}: Format tanggal_target harus YYYY-MM-DD.";
                }
            }

            $status = strtolower($assoc['status'] ?? '');
            if ($status === '') {
                $status = Topic::STATUS_BELUM_MULAI;
            } elseif (! in_array($status, Topic::STATUSES, true)) {
                $warnings[] = "Baris {$rowNumber}: Status \"{$status}\" tidak dikenal, diubah ke \"belum mulai\".";
                $status = Topic::STATUS_BELUM_MULAI;
            }

            $link = null;
            if (($assoc['link'] ?? '') !== '') {
                if ($this->isSafeHttpUrl($assoc['link'])) {
                    $link = $assoc['link'];
                } else {
                    $errors[] = "Baris {$rowNumber}: URL link tidak valid (hanya http atau https).";
                }
            }

            $tasks = [];
            if (($assoc['sub_tugas'] ?? '') !== '') {
                foreach (explode(';', $assoc['sub_tugas']) as $part) {
                    $taskText = $this->neutralizeCsvCell(trim($part), $rowNumber, 'sub_tugas', $warnings);
                    if ($taskText !== '') {
                        $tasks[] = $taskText;
                    }
                }
            }

            if (! isset($stagesMap[$stageTitle])) {
                $stagesMap[$stageTitle] = [
                    'title' => $stageTitle,
                    'description' => null,
                    'topics' => [],
                ];
            }

            $stagesMap[$stageTitle]['topics'][] = [
                'title' => $topicTitle,
                'description' => $description !== '' ? $description : null,
                'estimated_hours' => $estimatedHours,
                'due_date' => $dueDate,
                'status' => $status,
                'link' => $link,
                'link_title' => $link ? 'Sumber Belajar' : null,
                'tasks' => $tasks,
            ];
        }

        fclose($handle);

        $stages = array_values($stagesMap);
        if ($this->countTopics($stages) === 0) {
            $errors[] = 'Tidak ada baris topik yang ditemukan pada file CSV.';
        }

        return $this->buildResult('Roadmap Impor CSV', 'csv', $sourceType, $stages, $warnings, $errors);
    }

    /**
     * Parse format JSON JalurBelajar.
     *
     * @return array<string, mixed>
     */
    private function parseJson(string $content, string $sourceType): array
    {
        $decoded = json_decode($content, true);
        if (! is_array($decoded)) {
            return $this->emptyResult('json', $sourceType, ['Format JSON tidak valid atau rusak.']);
        }

        $goalTitle = trim((string) ($decoded['title'] ?? 'Roadmap Impor JSON'));
        $rawStages = $decoded['stages'] ?? null;

        if (! is_array($rawStages) || count($rawStages) === 0) {
            return $this->emptyResult('json', $sourceType, ['JSON wajib memiliki daftar "stages".']);
        }

        $stages = [];
        $warnings = [];
        $errors = [];

        foreach ($rawStages as $sIdx => $rawStage) {
            $stageNo = $sIdx + 1;
            $stageTitle = trim((string) ($rawStage['title'] ?? ''));
            if ($stageTitle === '') {
                $errors[] = "Tahap #{$stageNo}: Judul tahap wajib diisi.";
                continue;
            }

            $topics = [];
            foreach (($rawStage['topics'] ?? []) as $tIdx => $rawTopic) {
                $topicNo = $tIdx + 1;
                $topicTitle = trim((string) ($rawTopic['title'] ?? ''));
                if ($topicTitle === '') {
                    $errors[] = "Tahap #{$stageNo}, Topik #{$topicNo}: Judul topik wajib diisi.";
                    continue;
                }

                $status = strtolower(trim((string) ($rawTopic['status'] ?? Topic::STATUS_BELUM_MULAI)));
                if (! in_array($status, Topic::STATUSES, true)) {
                    $warnings[] = "Tahap #{$stageNo}, Topik #{$topicNo}: Status tidak dikenal, diubah ke \"belum mulai\".";
                    $status = Topic::STATUS_BELUM_MULAI;
                }

                $link = null;
                if (! empty($rawTopic['link'])) {
                    $candidate = trim((string) $rawTopic['link']);
                    if ($this->isSafeHttpUrl($candidate)) {
                        $link = $candidate;
                    } else {
                        $errors[] = "Tahap #{$stageNo}, Topik #{$topicNo}: URL tidak valid (hanya http atau https).";
                    }
                }

                $tasks = [];
                foreach (($rawTopic['tasks'] ?? []) as $rawTask) {
                    $taskTitle = is_array($rawTask) ? trim((string) ($rawTask['title'] ?? '')) : trim((string) $rawTask);
                    if ($taskTitle !== '') {
                        $tasks[] = $taskTitle;
                    }
                }

                $topics[] = [
                    'title' => $topicTitle,
                    'description' => isset($rawTopic['description']) ? trim((string) $rawTopic['description']) : null,
                    'estimated_hours' => isset($rawTopic['estimated_hours']) && is_numeric($rawTopic['estimated_hours'])
                        ? (float) $rawTopic['estimated_hours']
                        : null,
                    'due_date' => isset($rawTopic['due_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $rawTopic['due_date'])
                        ? (string) $rawTopic['due_date']
                        : null,
                    'status' => $status,
                    'link' => $link,
                    'link_title' => $link ? 'Sumber Belajar' : null,
                    'tasks' => $tasks,
                ];
            }

            $stages[] = [
                'title' => $stageTitle,
                'description' => isset($rawStage['description']) ? trim((string) $rawStage['description']) : null,
                'topics' => $topics,
            ];
        }

        if ($this->countTopics($stages) === 0) {
            $errors[] = 'JSON tidak memiliki topik yang dapat diimpor.';
        }

        return $this->buildResult($goalTitle, 'json', $sourceType, $stages, $warnings, $errors);
    }

    /**
     * Netralkan sel CSV yang diawali =, +, -, atau @ agar tidak terbaca sebagai formula.
     *
     * @param array<int, string> $warnings
     */
    private function neutralizeCsvCell(string $value, int $rowNumber, string $column, array &$warnings): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
            $warnings[] = "Baris {$rowNumber} ({$column}): Awalan formula dinetralkan untuk keamanan.";

            return "'".$value;
        }

        return $value;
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

    /**
     * Terapkan batas item per import (20 tahap, 300 topik, 1.000 sub-tugas).
     *
     * @param array<string, mixed> $result
     * @return array<string, mixed>
     */
    private function enforceLimits(array $result): array
    {
        $summary = $result['summary'];

        if ($summary['stages'] > self::MAX_STAGES) {
            $result['errors'][] = 'Jumlah tahap melebihi batas maksimal ('.self::MAX_STAGES.' tahap per import).';
        }
        if ($summary['topics'] > self::MAX_TOPICS) {
            $result['errors'][] = 'Jumlah topik melebihi batas maksimal ('.self::MAX_TOPICS.' topik per import).';
        }
        if ($summary['tasks'] > self::MAX_TASKS) {
            $result['errors'][] = 'Jumlah sub-tugas melebihi batas maksimal ('.self::MAX_TASKS.' sub-tugas per import).';
        }

        $result['summary']['errors'] = count($result['errors']);

        return $result;
    }

    /**
     * @param array<int, array<string, mixed>> $stages
     */
    private function countTopics(array $stages): int
    {
        return array_sum(array_map(fn ($stage) => count($stage['topics']), $stages));
    }

    /**
     * @param array<int, array<string, mixed>> $stages
     * @param array<int, string> $warnings
     * @param array<int, string> $errors
     * @return array<string, mixed>
     */
    private function buildResult(string $goalTitle, string $format, string $sourceType, array $stages, array $warnings, array $errors): array
    {
        $topicsCount = $this->countTopics($stages);
        $tasksCount = 0;

        foreach ($stages as $stage) {
            foreach ($stage['topics'] as $topic) {
                $tasksCount += count($topic['tasks']);
            }
        }

        return [
            'goal_title' => $goalTitle,
            'start_date' => now()->toDateString(),
            'target_goal_id' => null,
            'format' => $format,
            'source_type' => $sourceType,
            'summary' => [
                'stages' => count($stages),
                'topics' => $topicsCount,
                'tasks' => $tasksCount,
                'warnings' => count($warnings),
                'errors' => count($errors),
            ],
            'warnings' => $warnings,
            'errors' => $errors,
            'items' => $stages,
        ];
    }

    /**
     * @param array<int, string> $errors
     * @return array<string, mixed>
     */
    private function emptyResult(string $format, string $sourceType, array $errors): array
    {
        return $this->buildResult('', $format, $sourceType, [], [], $errors);
    }
}
