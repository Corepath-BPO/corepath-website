<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Enums\MeetingMethod;
use App\Models\Booking;
use App\Models\Consultation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = now()->addDays(3)->setTime(10, 0);

        return [
            'consultation_id' => Consultation::factory(),
            'host_user_id' => User::factory(),
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addMinutes(30),
            'client_timezone' => 'America/Chicago',
            'meeting_method' => MeetingMethod::Teams,
            'status' => BookingStatus::Confirmed,
            'manage_token_hash' => Booking::hashToken(fake()->unique()->sha1()),
        ];
    }
}
