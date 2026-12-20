<?php

namespace App\Services\Import;

use App\Models\Topic;

/**
 * Parser format JSON untuk import roadmap JalurBelajar.
 */
class JsonParser
{
    /**
     * @return array{goal_title: string, stages: array<int, array<string, mixed>>, warnings: array<int, string>, errors: array<int, string>}
     */
    public function parse(string $content): array
    {
        $decoded = json_decode($content, true);
        if (! is_array($decoded)) {
            return [
                'goal_title' => '',
                'stages' => [],
                'warnings' => [],
                'errors' => ['Format JSON tidak valid atau rusak.'],
            ];
        }

        $goalTitle = trim((string) ($decoded['title'] ?? 'Roadmap Impor JSON'));
        $rawStages = $decoded['stages'] ?? null;

        if (! is_array($rawStages) || count($rawStages) === 0) {
            return [
                'goal_title' => '',
                'stages' => [],
                'warnings' => [],
                'errors' => ['JSON wajib memiliki daftar "stages".'],
            ];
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

        $topicsCount = array_sum(array_map(fn ($s) => count($s['topics']), $stages));
        if ($topicsCount === 0) {
            $errors[] = 'JSON tidak memiliki topik yang dapat diimpor.';
        }

        return [
            'goal_title' => $goalTitle,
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
