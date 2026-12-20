<?php

namespace App\Http\Controllers;

use App\Http\Requests\CommitImportRequest;
use App\Http\Requests\PreviewImportRequest;
use App\Models\Goal;
use App\Models\ImportBatch;
use App\Services\RoadmapImportParser;
use App\Services\RoadmapImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;

class ImportController extends Controller
{
    public function __construct(
        private readonly RoadmapImportParser $parser,
        private readonly RoadmapImportService $importService,
    ) {}

    public function index(Request $request): View
    {
        $goals = Goal::query()
            ->where('user_id', $request->user()->id)
            ->orderBy('title')
            ->get(['id', 'title']);

        return view('import.index', ['goals' => $goals]);
    }

    public function preview(PreviewImportRequest $request): RedirectResponse
    {
        $sourceType = $request->validated('source_type');

        if ($sourceType === 'file') {
            $file = $request->file('file');
            $content = (string) file_get_contents($file->getRealPath());
            $ext = strtolower((string) $file->getClientOriginalExtension());
            $format = match ($ext) {
                'csv' => 'csv',
                'json' => 'json',
                default => 'markdown',
            };
        } else {
            $content = (string) $request->validated('text');
            $format = 'markdown';
        }

        $parsed = $this->parser->parse($content, $format, $sourceType);
        $request->session()->put('import_preview', $parsed);

        return redirect()->route('import.preview');
    }

    public function showPreview(Request $request): View|RedirectResponse
    {
        $preview = $request->session()->get('import_preview');

        if (! is_array($preview)) {
            return redirect()
                ->route('import.index')
                ->with('info', 'Unggah file atau tempel teks roadmap terlebih dahulu.');
        }

        $goals = Goal::query()
            ->where('user_id', $request->user()->id)
            ->orderBy('title')
            ->get(['id', 'title']);

        return view('import.preview', [
            'goals' => $goals,
            'preview' => $preview,
        ]);
    }

    public function commit(CommitImportRequest $request): RedirectResponse
    {
        $parsed = $request->session()->get('import_preview');

        if (! is_array($parsed)) {
            return redirect()
                ->route('import.index')
                ->with('error', 'Sesi pratinjau tidak ditemukan. Unggah atau tempel data kembali.');
        }

        try {
            $batch = $this->importService->commit($request->user(), $parsed, $request->validated());
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('import.preview')
                ->with('error', $e->getMessage());
        }

        $request->session()->forget('import_preview');

        return redirect()
            ->route('goals.show', $batch->goal_id)
            ->with('success', "Import selesai: {$batch->stages_count} tahap, {$batch->topics_count} topik, {$batch->tasks_count} sub-tugas.");
    }

    public function undo(ImportBatch $importBatch): RedirectResponse
    {
        Gate::authorize('undo', $importBatch);

        $goalId = $importBatch->goal_id;
        $createdNewGoal = $importBatch->created_new_goal;

        try {
            $summary = $this->importService->undo($importBatch);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = $summary['skipped_locked_count'] > 0
            ? 'Import diurungkan untuk item yang belum selesai. Item yang sudah selesai (terkunci) tetap dipertahankan.'
            : 'Import berhasil diurungkan.';

        if ($createdNewGoal && $summary['skipped_locked_count'] === 0) {
            return redirect()
                ->route('goals.index')
                ->with('success', $message);
        }

        return redirect()
            ->route('goals.show', $goalId)
            ->with('success', $message);
    }

    public function template(string $format): Response
    {
        abort_unless(in_array(strtolower($format), ['csv', 'json', 'markdown'], true), 404);

        $template = $this->importService->getTemplate($format);

        return response($template['content'], 200, [
            'Content-Type' => $template['mime'],
            'Content-Disposition' => 'attachment; filename="'.$template['filename'].'"',
        ]);
    }
}
