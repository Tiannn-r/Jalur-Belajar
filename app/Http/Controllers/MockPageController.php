<?php

namespace App\Http\Controllers;

use App\Support\MockData;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Controller sementara untuk Tahap 2 (Frontend dengan Data Tiruan).
 * Tidak menyentuh database; seluruh data bersumber dari App\Support\MockData.
 */
class MockPageController extends Controller
{
    public function home(): View
    {
        return view('welcome');
    }

    public function terms(): View
    {
        return view('terms');
    }

    public function privacy(): View
    {
        return view('privacy');
    }

    public function dashboard(Request $request): View
    {
        $data = MockData::dashboard(
            empty: $request->boolean('empty'),
            state: $request->query('state'),
            pet: $request->query('pet'),
        );

        return view('dashboard', [
            ...$data,
            'mockError' => $request->boolean('error') ? 'Gagal memuat sebagian data (simulasi error).' : null,
        ]);
    }

    public function goalsIndex(Request $request): View
    {
        $currentStatus = (string) $request->query('status', 'semua');
        $goals = $request->boolean('empty') ? [] : MockData::goals();

        if ($currentStatus !== 'semua') {
            $goals = array_values(array_filter($goals, fn ($g) => $g['status'] === $currentStatus));
        }

        return view('goals.index', [
            'goals' => $goals,
            'currentStatus' => $currentStatus,
            'mockError' => $request->boolean('error') ? 'Gagal menghapus tujuan (simulasi error).' : null,
        ]);
    }

    public function goalsCreate(): View
    {
        return view('goals.create');
    }

    public function goalsShow(Request $request, int $goal): View
    {
        $data = MockData::goalDetail($goal);
        if ($request->boolean('empty')) {
            $data['stages'] = [];
        }

        return view('goals.show', [
            ...$data,
            'mockError' => $request->boolean('error') ? 'Tahap tidak bisa dihapus karena berisi sub-tugas yang sudah selesai.' : null,
        ]);
    }

    public function goalsEdit(int $goal): View
    {
        $data = MockData::goalDetail($goal);

        return view('goals.edit', [
            'goal' => (object) $data['goal'],
        ]);
    }

    public function topicsShow(Request $request, int $topic): View
    {
        $data = MockData::topicDetail($topic, $request->boolean('conflict'));

        return view('topics.show', [
            ...$data,
            'mockError' => $request->boolean('conflict')
                ? 'Masih ada sesi belajar berjalan di sub-tugas "Namespace dan PSR-4". Simpan atau selesaikan dulu.'
                : null,
        ]);
    }

    public function focusShow(Request $request, int $task): View
    {
        $data = MockData::focusSession($task, ! $request->boolean('already_lit'));

        return view('focus.show', $data);
    }

    public function taskHistory(Request $request, int $task): View
    {
        $data = MockData::taskHistory($task, $request->boolean('empty'));

        return view('tasks.history', $data);
    }

    public function streakIndex(Request $request): View
    {
        $data = MockData::streakPage(
            state: $request->query('state'),
            overridePet: $request->query('pet'),
        );

        return view('streak.index', [
            ...$data,
            'activeState' => $request->query('state', 'menyala'),
            'activePetOverride' => $request->query('pet'),
            'mockError' => $request->boolean('error') ? 'Kuota hari istirahat minggu ini sudah habis (2/2).' : null,
        ]);
    }

    public function notificationsEdit(Request $request): View
    {
        return view('notifications.edit', [
            ...MockData::notificationSettings(),
            'mockError' => $request->boolean('error') ? 'Izin notifikasi ditolak di browser ini.' : null,
        ]);
    }

    public function importIndex(): View
    {
        return view('import.index', [
            'goals' => MockData::goals(),
        ]);
    }

    public function importPreview(Request $request): View
    {
        return view('import.preview', [
            'goals' => MockData::goals(),
            'preview' => MockData::importPreview($request->boolean('error')),
            'isSuccessPreview' => $request->boolean('done'),
        ]);
    }

    public function errorPreview(int $code): Response
    {
        abort_unless(in_array($code, [403, 404, 500], true), 404);

        return response()->view("errors.{$code}", [], $code);
    }

    // --- Paket B ---

    public function targetsIndex(Request $request): View
    {
        return view('targets.index', [
            'targets' => MockData::targets($request->boolean('empty')),
            'goals' => MockData::goals(),
            'mockError' => $request->boolean('error') ? 'Gagal menyimpan target (simulasi error).' : null,
        ]);
    }

    public function summaryIndex(Request $request): View
    {
        $tab = (string) $request->query('tab', 'week');

        return view('summary.index', MockData::summary($tab));
    }

    public function journalIndex(Request $request): View
    {
        $goalId = $request->filled('goal_id') ? (int) $request->query('goal_id') : null;

        return view('journal.index', MockData::journal(
            search: $request->query('q'),
            goalId: $goalId,
            empty: $request->boolean('empty'),
        ));
    }

    public function reviewsIndex(Request $request): View
    {
        return view('reviews.index', MockData::reviews($request->boolean('empty')));
    }
}
