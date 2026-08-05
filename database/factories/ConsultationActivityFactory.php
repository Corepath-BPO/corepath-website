<?php

namespace Database\Factories;

use App\Enums\ConsultationEvent;
use App\Enums\ConsultationStatus;
use App\Models\Consultation;
use App\Models\ConsultationActivity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConsultationActivity>
 */
class ConsultationActivityFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'consultation_id' => Consultation::factory(),
            'user_id' => User::factory(),
            'action' => ConsultationEvent::NoteAdded,
            'context' => null,
        ];
    }

    public function statusChanged(ConsultationStatus $from, ConsultationStatus $to): self
    {
        return $this->state([
            'action' => ConsultationEvent::StatusChanged,
            'context' => ['from' => $from->value, 'to' => $to->value],
        ]);
    }
}
