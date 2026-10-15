<?php

namespace App\Providers;

use App\Http\Middleware\HandleInertiaRequests;
use App\Mail\MicrosoftGraphTransport;
use App\Services\Calendar\CalendarGateway;
use App\Services\Calendar\MicrosoftGraphCalendar;
use App\Services\Calendar\NullCalendar;
use App\Services\ResumeScreening\ClaudeResumeScreener;
use App\Services\ResumeScreening\OpenAiResumeScreener;
use App\Services\ResumeScreening\ResumeScreener;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\ExceptionResponse;
use Inertia\Inertia;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Copy for the statuses worth explaining. Anything not listed keeps
     * Laravel's default response rather than being dressed up as a friendly
     * page -- an unexpected status is a bug to see, not to smooth over.
     *
     * @var array<int, array{title: string, message: string}>
     */
    private const ERROR_PAGES = [
        403 => [
            'title' => 'You do not have access to this page',
            'message' => 'Your account is not permitted to view this. If you think it should be, ask an administrator to check your access.',
        ],
        404 => [
            'title' => 'We could not find that page',
            'message' => 'The page may have been moved or removed, or the link that brought you here may be out of date.',
        ],
        419 => [
            'title' => 'Your session expired',
            'message' => 'You were away long enough that we signed you out for safety. Refresh the page and sign in again to carry on.',
        ],
        429 => [
            'title' => 'Too many requests',
            'message' => 'That came through faster than we allow. Wait a moment and try again.',
        ],
        500 => [
            'title' => 'Something went wrong on our end',
            'message' => 'This is our fault, not yours. The problem has been logged and our team will look into it.',
        ],
        503 => [
            'title' => 'We are down for maintenance',
            'message' => 'We are making a short update and will be back shortly. Please try again in a few minutes.',
        ],
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(CalendarGateway::class, fn (): CalendarGateway => config('services.microsoft_graph.calendar_sync')
            ? new MicrosoftGraphCalendar
            : new NullCalendar);

        $this->app->bind(ResumeScreener::class, function () {
            $provider = config('services.resume_screening.provider');
            if ($provider === 'claude') {
                return new ClaudeResumeScreener(
                    (string) config('services.resume_screening.claude.key'),
                    (string) config('services.resume_screening.claude.model'),
                );
            }

            return new OpenAiResumeScreener(
                (string) config('services.resume_screening.openai.key'),
                (string) config('services.resume_screening.openai.model'),
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->registerMicrosoftGraphMailer();
        $this->registerInertiaErrorPages();
        $this->registerHealthDiagnosis();
    }

    /**
     * Teach /up to check the database before it answers.
     *
     * Without this the health route reports 200 as long as PHP can render a
     * response, so it stayed green through four separate outages in which the
     * bind mount to the host's MySQL socket had gone stale and every real page
     * 500'd -- twice for over six hours, ending only when someone noticed. The
     * database is the dependency every request already has: sessions, cache
     * and the queue all run on it, so a health answer that ignores it is not
     * describing whether the app can serve anyone.
     *
     * A throw here is what the route turns into a 500, and it is also what
     * `app:health` reports to the containers that serve no HTTP.
     */
    protected function registerHealthDiagnosis(): void
    {
        Event::listen(DiagnosingHealth::class, function (): void {
            DB::connection()->select('select 1');
        });
    }

    /**
     * Render HTTP errors as a branded Inertia page.
     *
     * Without this an Inertia visit that fails gets Laravel's own error
     * response, which the client cannot merge into the page: in production
     * that reads as a blank screen, and in development it lands in a modal
     * over whatever you were looking at.
     */
    protected function registerInertiaErrorPages(): void
    {
        Inertia::handleExceptionsUsing(function (ExceptionResponse $response): ?ExceptionResponse {
            $status = $response->statusCode();

            if (! array_key_exists($status, self::ERROR_PAGES)) {
                return null;
            }

            // A 5xx in development means a stack trace is more useful than an
            // apology; 4xx carry no trace worth reading, so those stay branded
            // everywhere and can be checked locally.
            if ($status >= 500 && config('app.debug')) {
                return null;
            }

            return $response
                ->render('Error', [
                    'status' => $status,
                    'title' => self::ERROR_PAGES[$status]['title'],
                    'message' => self::ERROR_PAGES[$status]['message'],
                ])
                // Gives the page the right asset version and root view.
                // Shared data is deliberately NOT included: those props query
                // the database, so on a 500 caused by the database being down
                // the error page would throw on its way to explaining the
                // error, leaving the blank screen it exists to replace.
                ->usingMiddleware(HandleInertiaRequests::class);
        });
    }

    /**
     * Register the Microsoft Graph mail transport driver.
     */
    protected function registerMicrosoftGraphMailer(): void
    {
        Mail::extend('microsoft-graph', function (): MicrosoftGraphTransport {
            return new MicrosoftGraphTransport(
                (string) config('services.microsoft_graph.tenant_id'),
                (string) config('services.microsoft_graph.client_id'),
                (string) config('services.microsoft_graph.client_secret'),
                (string) config('services.microsoft_graph.mailbox'),
            );
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
