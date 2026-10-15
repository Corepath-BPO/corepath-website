<?php

namespace App\Http\Requests;

use App\Enums\Module;
use App\Models\BookingHost;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Adding a host, or saving one's time zone and weekly hours.
 */
class SaveBookingHostRequest extends FormRequest
{
    /**
     * Reached only through the admin Company module gate.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $host = $this->route('host');

        return [
            // Only on create: a host row is never moved to another person.
            'user_id' => $host instanceof BookingHost ? ['prohibited'] : [
                'required',
                'integer',
                Rule::unique('booking_hosts', 'user_id'),
                // A host owns the leads their calls create, so they must be
                // able to open Consultations.
                function (string $attribute, mixed $value, Closure $fail): void {
                    $user = User::query()->find($value);

                    if ($user === null || ! $user->canAccessModule(Module::Company)) {
                        $fail(__('Choose someone with access to Company Settings, where the leads live.'));
                    }
                },
            ],
            'timezone' => ['required', 'timezone:all'],
            'is_active' => ['sometimes', 'boolean'],
            'windows' => ['sometimes', 'array', 'max:50'],
            'windows.*.weekday' => ['required', 'integer', 'between:0,6'],
            'windows.*.starts_at' => ['required', 'date_format:H:i'],
            'windows.*.ends_at' => ['required', 'date_format:H:i', 'after:windows.*.starts_at'],
        ];
    }

    /**
     * Two stretches on one day that overlap would offer the same slot twice.
     *
     * @return array<int, Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $byDay = collect($this->input('windows', []))->groupBy('weekday');

                foreach ($byDay as $windows) {
                    $sorted = $windows->sortBy('starts_at')->values();

                    for ($i = 1; $i < $sorted->count(); $i++) {
                        if ($sorted[$i]['starts_at'] < $sorted[$i - 1]['ends_at']) {
                            $validator->errors()->add('windows', __('Hours on the same day cannot overlap.'));

                            return;
                        }
                    }
                }
            },
        ];
    }
}
