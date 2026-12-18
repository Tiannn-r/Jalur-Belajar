<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GoalController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\StageController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TopicController;
use Illuminate\Support\Facades\Route;

// Halaman publik
Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/syarat-ketentuan', function () {
    return view('terms');
})->name('terms');

// Seluruh fitur utama dilindungi autentikasi dan Policy kepemilikan user_id
Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard & shortcut belajar
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/learning', [DashboardController::class, 'currentLearning'])->name('learning.current');

    // Tujuan belajar (Goals)
    Route::get('/goals', [GoalController::class, 'index'])->name('goals.index');
    Route::get('/goals/create', [GoalController::class, 'create'])->name('goals.create');
    Route::post('/goals', [GoalController::class, 'store'])->name('goals.store');
    Route::get('/goals/{goal}', [GoalController::class, 'show'])->name('goals.show');
    Route::get('/goals/{goal}/edit', [GoalController::class, 'edit'])->name('goals.edit');
    Route::patch('/goals/{goal}', [GoalController::class, 'update'])->name('goals.update');
    Route::patch('/goals/{goal}/status', [GoalController::class, 'updateStatus'])->name('goals.status');
    Route::delete('/goals/{goal}', [GoalController::class, 'destroy'])->name('goals.destroy');

    // Tahap (Stages)
    Route::post('/goals/{goal}/stages', [StageController::class, 'store'])->name('stages.store');
    Route::patch('/goals/{goal}/stages/reorder', [StageController::class, 'reorder'])->name('stages.reorder');
    Route::patch('/stages/{stage}', [StageController::class, 'update'])->name('stages.update');
    Route::delete('/stages/{stage}', [StageController::class, 'destroy'])->name('stages.destroy');

    // Topik (Topics)
    Route::post('/stages/{stage}/topics', [TopicController::class, 'store'])->name('topics.store');
    Route::patch('/stages/{stage}/topics/reorder', [TopicController::class, 'reorder'])->name('topics.reorder');
    Route::get('/topics/{topic}', [TopicController::class, 'show'])->name('topics.show');
    Route::patch('/topics/{topic}', [TopicController::class, 'update'])->name('topics.update');
    Route::patch('/topics/{topic}/status', [TopicController::class, 'updateStatus'])->name('topics.status');
    Route::delete('/topics/{topic}', [TopicController::class, 'destroy'])->name('topics.destroy');

    // Sub-tugas (Tasks)
    Route::post('/topics/{topic}/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::patch('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    // Sumber belajar (Resources)
    Route::post('/topics/{topic}/resources', [ResourceController::class, 'store'])->name('resources.store');
    Route::patch('/resources/{resource}', [ResourceController::class, 'update'])->name('resources.update');
    Route::delete('/resources/{resource}', [ResourceController::class, 'destroy'])->name('resources.destroy');

    // Catatan (Notes)
    Route::get('/notes', [NoteController::class, 'index'])->name('notes.index');
    Route::post('/topics/{topic}/notes', [NoteController::class, 'store'])->name('notes.store');
    Route::patch('/notes/{note}', [NoteController::class, 'update'])->name('notes.update');
    Route::delete('/notes/{note}', [NoteController::class, 'destroy'])->name('notes.destroy');

    // Import roadmap (dengan rate limit)
    Route::get('/import', [ImportController::class, 'index'])->name('import.index');
    Route::get('/import/preview', [ImportController::class, 'showPreview'])->name('import.preview');
    Route::post('/import/preview', [ImportController::class, 'preview'])
        ->middleware('throttle:import')
        ->name('import.preview.store');
    Route::post('/import/commit', [ImportController::class, 'commit'])
        ->middleware('throttle:import')
        ->name('import.commit');
    Route::post('/import/{importBatch}/undo', [ImportController::class, 'undo'])->name('import.undo');
    Route::get('/import/template/{format}', [ImportController::class, 'template'])->name('import.template');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
