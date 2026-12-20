<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FlashcardController;
use App\Http\Controllers\FocusSessionController;
use App\Http\Controllers\GoalController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\NotificationSettingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\RestDayController;
use App\Http\Controllers\StageController;
use App\Http\Controllers\StreakController;
use App\Http\Controllers\SummaryController;
use App\Http\Controllers\TargetController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskHistoryController;
use App\Http\Controllers\TopicController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rute Aplikasi Backend JalurBelajar — Tahap 3 (Paket A)
|--------------------------------------------------------------------------
| Belum dimuat di routes/web.php pada Tahap 3.
| Akan disambungkan secara resmi ke routes/web.php pada Tahap 4 (Integrasi FE ke BE).
*/

// Halaman publik
Route::view('/', 'welcome')->name('home');
Route::view('/syarat-ketentuan', 'terms')->name('terms');
Route::view('/kebijakan-privasi', 'privacy')->name('privacy');

// Rute terautentikasi (Paket A)
Route::middleware(['auth', 'verified'])->group(function (): void {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Tujuan (Goals)
    Route::get('/goals', [GoalController::class, 'index'])->name('goals.index');
    Route::get('/goals/create', [GoalController::class, 'create'])->name('goals.create');
    Route::post('/goals', [GoalController::class, 'store'])->name('goals.store');
    Route::get('/goals/{goal}', [GoalController::class, 'show'])->whereNumber('goal')->name('goals.show');
    Route::get('/goals/{goal}/edit', [GoalController::class, 'edit'])->whereNumber('goal')->name('goals.edit');
    Route::patch('/goals/{goal}', [GoalController::class, 'update'])->whereNumber('goal')->name('goals.update');
    Route::patch('/goals/{goal}/status', [GoalController::class, 'updateStatus'])->whereNumber('goal')->name('goals.status');
    Route::delete('/goals/{goal}', [GoalController::class, 'destroy'])->whereNumber('goal')->name('goals.destroy');

    // Tahap (Stages)
    Route::post('/goals/{goal}/stages', [StageController::class, 'store'])->whereNumber('goal')->name('stages.store');
    Route::patch('/goals/{goal}/stages/reorder', [StageController::class, 'reorder'])->whereNumber('goal')->name('stages.reorder');
    Route::patch('/stages/{stage}', [StageController::class, 'update'])->whereNumber('stage')->name('stages.update');
    Route::delete('/stages/{stage}', [StageController::class, 'destroy'])->whereNumber('stage')->name('stages.destroy');

    // Topik (Topics)
    Route::post('/stages/{stage}/topics', [TopicController::class, 'store'])->whereNumber('stage')->name('topics.store');
    Route::patch('/stages/{stage}/topics/reorder', [TopicController::class, 'reorder'])->whereNumber('stage')->name('topics.reorder');
    Route::get('/topics/{topic}', [TopicController::class, 'show'])->whereNumber('topic')->name('topics.show');
    Route::patch('/topics/{topic}', [TopicController::class, 'update'])->whereNumber('topic')->name('topics.update');
    Route::delete('/topics/{topic}', [TopicController::class, 'destroy'])->whereNumber('topic')->name('topics.destroy');

    // Sub-tugas (Tasks)
    Route::post('/topics/{topic}/tasks', [TaskController::class, 'store'])->whereNumber('topic')->name('tasks.store');
    Route::patch('/topics/{topic}/tasks/reorder', [TaskController::class, 'reorder'])->whereNumber('topic')->name('tasks.reorder');
    Route::patch('/tasks/{task}', [TaskController::class, 'update'])->whereNumber('task')->name('tasks.update');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->whereNumber('task')->name('tasks.destroy');

    // Mode Fokus & History Sub-tugas
    Route::get('/tasks/{task}/focus', [FocusSessionController::class, 'show'])->whereNumber('task')->name('focus.show');
    Route::get('/tasks/{task}/history', [TaskHistoryController::class, 'index'])->whereNumber('task')->name('tasks.history');

    // Endpoint AJAX Sesi Belajar, Sumber & Catatan Sesi
    Route::post('/tasks/{task}/sessions/start', [FocusSessionController::class, 'start'])->whereNumber('task')->name('sessions.start');
    Route::post('/sessions/{session}/break', [FocusSessionController::class, 'break'])->whereNumber('session')->name('sessions.break');
    Route::post('/sessions/{session}/resume', [FocusSessionController::class, 'resume'])->whereNumber('session')->name('sessions.resume');
    Route::post('/sessions/{session}/heartbeat', [FocusSessionController::class, 'heartbeat'])->whereNumber('session')->name('sessions.heartbeat');
    Route::post('/sessions/{session}/save-exit', [FocusSessionController::class, 'saveExit'])->whereNumber('session')->name('sessions.save-exit');
    Route::post('/sessions/{session}/discard-exit', [FocusSessionController::class, 'discardExit'])->whereNumber('session')->name('sessions.discard-exit');
    Route::post('/sessions/{session}/finish', [FocusSessionController::class, 'finish'])->whereNumber('session')->name('sessions.finish');
    Route::patch('/sessions/{session}/reflection', [FocusSessionController::class, 'saveReflection'])->whereNumber('session')->name('sessions.reflection');
    Route::post('/tasks/{task}/discard-progress', [FocusSessionController::class, 'discardProgress'])->whereNumber('task')->name('tasks.discard-progress');

    Route::post('/sessions/{session}/resources', [FocusSessionController::class, 'storeResource'])->whereNumber('session')->name('sessions.resources.store');
    Route::delete('/resources/{resource}', [ResourceController::class, 'destroy'])->whereNumber('resource')->name('resources.destroy');
    Route::post('/sessions/{session}/notes', [FocusSessionController::class, 'storeNote'])->whereNumber('session')->name('sessions.notes.store');
    Route::delete('/notes/{note}', [NoteController::class, 'destroy'])->whereNumber('note')->name('notes.destroy');

    // Streak & Hari Istirahat
    Route::get('/streak', [StreakController::class, 'index'])->name('streak.index');
    Route::post('/rest-days', [RestDayController::class, 'store'])->name('rest-days.store');
    Route::delete('/rest-days/{restDay}', [RestDayController::class, 'destroy'])->whereNumber('restDay')->name('rest-days.destroy');

    // Pengaturan Notifikasi & Web Push Subscription
    Route::get('/settings/notifications', [NotificationSettingController::class, 'edit'])->name('notifications.edit');
    Route::patch('/settings/notifications', [NotificationSettingController::class, 'update'])->name('notifications.update');
    Route::post('/settings/notifications/test', [NotificationSettingController::class, 'test'])
        ->middleware('throttle:5,1')
        ->name('notifications.test');
    Route::post('/push/subscriptions', [PushSubscriptionController::class, 'store'])->name('push.subscribe');
    Route::delete('/push/subscriptions', [PushSubscriptionController::class, 'destroy'])->name('push.unsubscribe');

    // Import Roadmap
    Route::get('/import', [ImportController::class, 'index'])->name('import.index');
    Route::get('/import/preview', [ImportController::class, 'showPreview'])->name('import.preview');
    Route::post('/import/preview', [ImportController::class, 'preview'])->middleware('throttle:import')->name('import.preview.store');
    Route::post('/import/commit', [ImportController::class, 'commit'])->middleware('throttle:import')->name('import.commit');
    Route::post('/import/{importBatch}/undo', [ImportController::class, 'undo'])->whereNumber('importBatch')->name('import.undo');
    Route::get('/import/template/{format}', [ImportController::class, 'template'])->name('import.template');

    // Profil, Zona Waktu & Hapus Akun
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // =========================================================================
    // Paket B: Target, Ringkasan, Jurnal Otomatis, dan Ulasan (Flashcards)
    // =========================================================================
    Route::get('/targets', [TargetController::class, 'index'])->name('targets.index');
    Route::post('/targets', [TargetController::class, 'store'])->name('targets.store');
    Route::patch('/targets/{target}', [TargetController::class, 'update'])->whereNumber('target')->name('targets.update');
    Route::delete('/targets/{target}', [TargetController::class, 'destroy'])->whereNumber('target')->name('targets.destroy');

    Route::get('/summary', [SummaryController::class, 'index'])->name('summary.index');
    Route::get('/journal', [JournalController::class, 'index'])->name('journal.index');

    Route::get('/reviews', [FlashcardController::class, 'index'])->name('reviews.index');
    Route::post('/flashcards', [FlashcardController::class, 'store'])->name('flashcards.store');
    Route::patch('/flashcards/{flashcard}', [FlashcardController::class, 'update'])->whereNumber('flashcard')->name('flashcards.update');
    Route::delete('/flashcards/{flashcard}', [FlashcardController::class, 'destroy'])->whereNumber('flashcard')->name('flashcards.destroy');
    Route::post('/reviews/{flashcard}/rate', [FlashcardController::class, 'rate'])->whereNumber('flashcard')->name('reviews.rate');
});

require __DIR__.'/auth.php';
