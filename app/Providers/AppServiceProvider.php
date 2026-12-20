<?php

namespace App\Providers;

use App\Models\Flashcard;
use App\Models\Goal;
use App\Models\ImportBatch;
use App\Models\Note;
use App\Models\PushSubscription;
use App\Models\Resource;
use App\Models\RestDay;
use App\Models\Stage;
use App\Models\StudySession;
use App\Models\Target;
use App\Models\Task;
use App\Models\Topic;
use App\Policies\FlashcardPolicy;
use App\Policies\GoalPolicy;
use App\Policies\ImportBatchPolicy;
use App\Policies\NotePolicy;
use App\Policies\PushSubscriptionPolicy;
use App\Policies\ResourcePolicy;
use App\Policies\RestDayPolicy;
use App\Policies\StagePolicy;
use App\Policies\StudySessionPolicy;
use App\Policies\TargetPolicy;
use App\Policies\TaskPolicy;
use App\Policies\TopicPolicy;
use App\Services\WebPushSender;
use App\Services\WebPushSenderInterface;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Binding pengirim Web Push lewat interface agar mudah di-mock saat pengujian
        $this->app->bind(WebPushSenderInterface::class, WebPushSender::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Daftarkan seluruh Policy otorisasi secara eksplisit agar konsisten
        Gate::policy(Goal::class, GoalPolicy::class);
        Gate::policy(Stage::class, StagePolicy::class);
        Gate::policy(Topic::class, TopicPolicy::class);
        Gate::policy(Task::class, TaskPolicy::class);
        Gate::policy(Resource::class, ResourcePolicy::class);
        Gate::policy(Note::class, NotePolicy::class);
        Gate::policy(ImportBatch::class, ImportBatchPolicy::class);
        Gate::policy(StudySession::class, StudySessionPolicy::class);
        Gate::policy(RestDay::class, RestDayPolicy::class);
        Gate::policy(PushSubscription::class, PushSubscriptionPolicy::class);
        Gate::policy(Target::class, TargetPolicy::class);
        Gate::policy(Flashcard::class, FlashcardPolicy::class);

        // Pembatasan percobaan import per pengguna (maks 10 kali per menit)
        RateLimiter::for('import', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });
    }
}
