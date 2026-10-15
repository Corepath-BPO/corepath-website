<?php

namespace Database\Factories;

use App\Models\BookingHost;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookingHost>
 */
class BookingHostFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'timezone' => 'Asia/Manila',
            'is_active' => true,
        ];
    }

    /**
     * Weekday hours on every day, so tests can book any date.
     *
     * @param  list<int>  $weekdays
     */
    public function withHours(string $from = '09:00', string $to = '17:00', array $weekdays = [0, 1, 2, 3, 4, 5, 6]): static
    {
        return $this->afterCreating(function (BookingHost $host) use ($from, $to, $weekdays): void {
            foreach ($weekdays as $weekday) {
                $host->windows()->create(['weekday' => $weekday, 'starts_at' => $from, 'ends_at' => $to]);
            }
        });
    }
}
