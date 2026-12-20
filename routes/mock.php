<?php

use App\Http\Controllers\MockPageController;
use Illuminate\Support\Facades\Route;

// Rute frontend dengan data tiruan (Tahap 2 — Paket A).
// Seluruh nama route disamakan persis dengan docs/PLAN.md Bagian 2.

Route::get('/', [MockPageController::class, 'home'])->name('home');
Route::get('/syarat-ketentuan', [MockPageController::class, 'terms'])->name('terms');
Route::get('/kebijakan-privasi', [MockPageController::class, 'privacy'])->name('privacy');

Route::get('/dashboard', [MockPageController::class, 'dashboard'])->name('dashboard');

Route::get('/goals', [MockPageController::class, 'goalsIndex'])->name('goals.index');
Route::get('/goals/create', [MockPageController::class, 'goalsCreate'])->name('goals.create');
Route::get('/goals/{goal}', [MockPageController::class, 'goalsShow'])->whereNumber('goal')->name('goals.show');
Route::get('/goals/{goal}/edit', [MockPageController::class, 'goalsEdit'])->whereNumber('goal')->name('goals.edit');

Route::get('/topics/{topic}', [MockPageController::class, 'topicsShow'])->whereNumber('topic')->name('topics.show');
Route::get('/tasks/{task}/focus', [MockPageController::class, 'focusShow'])->whereNumber('task')->name('focus.show');
Route::get('/tasks/{task}/history', [MockPageController::class, 'taskHistory'])->whereNumber('task')->name('tasks.history');

Route::get('/streak', [MockPageController::class, 'streakIndex'])->name('streak.index');
Route::get('/settings/notifications', [MockPageController::class, 'notificationsEdit'])->name('notifications.edit');

Route::get('/import', [MockPageController::class, 'importIndex'])->name('import.index');
Route::get('/import/preview', [MockPageController::class, 'importPreview'])->name('import.preview');

// Pratinjau halaman error 403/404/500 untuk review Tahap 2
Route::get('/errors/{code}', [MockPageController::class, 'errorPreview'])->whereNumber('code')->name('errors.preview');

// Paket B (Target, Ringkasan, Jurnal, Ulasan)
Route::get('/targets', [MockPageController::class, 'targetsIndex'])->name('targets.index');
Route::get('/summary', [MockPageController::class, 'summaryIndex'])->name('summary.index');
Route::get('/journal', [MockPageController::class, 'journalIndex'])->name('journal.index');
Route::get('/reviews', [MockPageController::class, 'reviewsIndex'])->name('reviews.index');
