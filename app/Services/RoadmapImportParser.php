<?php

namespace App\Services;

use App\Services\Import\CsvParser;
use App\Services\Import\JsonParser;
use App\Services\Import\MarkdownParser;

/**
 * Koordinator parser import roadmap (Markdown, CSV, JSON).
 * Memastikan validasi UTF-8, batas jumlah item, dan perhitungan sub-tugas default.
 */
class RoadmapImportParser
{
    public const MAX_STAGES = 20;
    public const MAX_TOPICS = 300;
    public const MAX_TASKS = 1000;

    public function __construct(
        private readonly MarkdownParser $markdownParser = new MarkdownParser(),
        private readonly CsvParser $csvParser = new CsvParser(),
        private readonly JsonParser $jsonParser = new JsonParser(),
    ) {}

    /**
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

        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;

        if (trim($content) === '') {
            return $this->emptyResult($format, $sourceType, [
                'Isi roadmap kosong. Masukkan minimal satu topik.',
            ]);
        }

        $parsed = match ($format) {
            'csv' => $this->csvParser->parse($content),
            'json' => $this->jsonParser->parse($content),
            default => $this->markdownParser->parse($content),
        };

        $result = $this->buildResult(
            $parsed['goal_title'],
            $format,
            $sourceType,
            $parsed['stages'],
            $parsed['warnings'],
            $parsed['errors'],
        );

        return $this->enforceLimits($result);
    }

    /**
     * @param array<string, mixed> $result
     * @return array<string, mixed>
     */
    private function enforceLimits(array $result): array
    {
        $summary = $result['summary'];
        $maxStages = (int) config('jalurbelajar.import.max_stages', self::MAX_STAGES);
        $maxTopics = (int) config('jalurbelajar.import.max_topics', self::MAX_TOPICS);
        $maxTasks = (int) config('jalurbelajar.import.max_tasks', self::MAX_TASKS);

        if ($summary['stages'] > $maxStages) {
            $result['errors'][] = "Jumlah tahap melebihi batas maksimal ({$maxStages} tahap per import).";
        }
        if ($summary['topics'] > $maxTopics) {
            $result['errors'][] = "Jumlah topik melebihi batas maksimal ({$maxTopics} topik per import).";
        }
        if ($summary['tasks'] > $maxTasks) {
            $result['errors'][] = "Jumlah sub-tugas melebihi batas maksimal ({$maxTasks} sub-tugas per import).";
        }

        $result['summary']['errors'] = count($result['errors']);

        return $result;
    }

    /**
     * @param array<int, array<string, mixed>> $stages
     * @param array<int, string> $warnings
     * @param array<int, string> $errors
     * @return array<string, mixed>
     */
    private function buildResult(
        string $goalTitle,
        string $format,
        string $sourceType,
        array $stages,
        array $warnings,
        array $errors,
    ): array {
        $topicsCount = 0;
        $tasksCount = 0;

        foreach ($stages as $stage) {
            $topicsCount += count($stage['topics']);
            foreach ($stage['topics'] as $topic) {
                // Topik tanpa sub-tugas akan mendapat 1 sub-tugas default saat disimpan
                $tasksCount += max(1, count($topic['tasks']));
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
