<?php

namespace App\Providers;

use App\Services\ResumeScreening\ClaudeResumeScreener;
use App\Services\ResumeScreening\OpenAiResumeScreener;
use App\Services\ResumeScreening\ResumeScreener;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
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
