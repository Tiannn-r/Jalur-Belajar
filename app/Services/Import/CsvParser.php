<?php

namespace App\Services\Import;

use App\Models\Topic;

/**
 * Parser format CSV untuk import roadmap JalurBelajar.
 * Menerapkan netralisasi sel berbahaya (=, +, -, @) dan validasi URL http/https.
 */
class CsvParser
{
    /**
     * @return array{goal_title: string, stages: array<int, array<string, mixed>>, warnings: array<int, string>, errors: array<int, string>}
     */
    public function parse(string $content): array
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $header = fgetcsv($handle);
        if (! is_array($header) || count($header) === 0) {
            fclose($handle);

            return [
                'goal_title' => '',
                'stages' => [],
                'warnings' => [],
                'errors' => ['Header CSV tidak terbaca.'],
            ];
        }

        $columns = array_map(fn ($col) => strtolower(trim((string) $col)), $header);
        if (! in_array('tahap', $columns, true) || ! in_array('topik', $columns, true)) {
            fclose($handle);

            return [
                'goal_title' => '',
                'stages' => [],
                'warnings' => [],
                'errors' => ['File CSV wajib memiliki kolom "tahap" dan "topik".'],
            ];
        }

        $stagesMap = [];
        $warnings = [];
        $errors = [];
        $rowNumber = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;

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
        $topicsCount = array_sum(array_map(fn ($s) => count($s['topics']), $stages));
        if ($topicsCount === 0) {
            $errors[] = 'Tidak ada baris topik yang ditemukan pada file CSV.';
        }

        return [
            'goal_title' => 'Roadmap Impor CSV',
            'stages' => $stages,
            'warnings' => $warnings,
            'errors' => $errors,
        ];
    }

    /**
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
}
