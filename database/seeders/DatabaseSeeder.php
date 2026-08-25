<?php

namespace Database\Seeders;

use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User', 'password' => 'password'],
        );

        $this->call(AdminAccountSeeder::class);
        $this->call(HrSeeder::class);
        $this->call(JobPostingSeeder::class);
        $this->call(PartnerLogoSeeder::class);
        $this->call(PostSeeder::class);
        $this->call(DemoSeeder::class);
        $this->call(ConsultationSeeder::class);
        $this->call(GallerySeeder::class);
        $this->call(CompanyPolicySeeder::class);
        $this->call(WallOfFameSeeder::class);
        $this->call(DisciplinaryRecordSeeder::class);
        // KPIs are defined against positions, so they follow HrSeeder; the
        // reviews snapshot those definitions and follow DemoSeeder's staff.
        $this->call(KpiSeeder::class);
        $this->call(KpiReviewSeeder::class);
        // Appraisals average the monthly KPI results, so those have to exist
        // before these run.
        $this->call(CompetencySeeder::class);
        $this->call(PerformanceEvaluationSeeder::class);

        collect([
            [
                'name' => 'Michael Carter',
                'title' => 'CEO',
                'company' => 'Coastal Property Group',
                'quote' => 'CorePathBPO transformed our operations. We replaced three U.S. positions with a dedicated offshore team and cut $130,000 in annual cost without sacrificing quality, response time, or control.',
                'avatar_url' => 'https://images.unsplash.com/photo-1560250097-0b93528c311a?ixlib=rb-4.0.3&auto=format&fit=facearea&facepad=2.5&w=200&h=200&q=85',
                'sort_order' => 1,
            ],
            [
                'name' => 'Sarah Mitchell',
                'title' => 'Operations Director',
                'company' => 'Lone Star Rentals',
                'quote' => 'The team became part of our daily workflow quickly. CorePathBPO gave us reliable office-based support with the structure we could not get from freelance hiring.',
                'avatar_url' => 'https://images.unsplash.com/photo-1551836022-d5d88e9218df?ixlib=rb-4.0.3&auto=format&fit=facearea&facepad=2.5&w=200&h=200&q=85',
                'sort_order' => 2,
            ],
            [
                'name' => 'David Ramirez',
                'title' => 'Managing Partner',
                'company' => 'Axis Property Services',
                'quote' => 'We scaled customer support and admin coverage without adding office overhead. The reliability, communication, and cost savings have been exactly what we needed.',
                'avatar_url' => 'https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?ixlib=rb-4.0.3&auto=format&fit=facearea&facepad=2.5&w=200&h=200&q=85',
                'sort_order' => 3,
            ],
        ])->each(function (array $testimonial): void {
            Testimonial::firstOrCreate(
                ['name' => $testimonial['name'], 'company' => $testimonial['company']],
                [
                    ...$testimonial,
                    'rating' => 5,
                    'is_published' => true,
                ],
            );
        });
    }
}
