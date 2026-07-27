<?php

namespace App\Models\Concerns;

use App\Models\EmployeeFileLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Records every change a model makes to an employee's 201 File.
 *
 * Applied to the 201 section models rather than implemented per controller:
 * the file is edited from the staff screens, the admin screens, and by HR
 * applying a change request, and an audit log with gaps is worse than none.
 * Hooking the model covers all of them at once.
 */
trait LogsFileHistory
{
    public static function bootLogsFileHistory(): void
    {
        static::created(function (Model $model): void {
            $model->recordFileHistory('created', $model->loggableAttributes());
        });

        static::updated(function (Model $model): void {
            $changes = [];

            foreach ($model->getChanges() as $field => $new) {
                if (in_array($field, ['updated_at', 'created_at'], true)) {
                    continue;
                }

                $changes[$field] = [
                    'from' => self::stringifyForLog($model->getOriginal($field)),
                    'to' => self::stringifyForLog($new),
                ];
            }

            // A save that touched nothing but timestamps is not history.
            if ($changes !== []) {
                $model->recordFileHistory('updated', $changes);
            }
        });

        static::deleted(function (Model $model): void {
            $model->recordFileHistory('deleted', $model->loggableAttributes());
        });
    }

    /**
     * Write one history entry.
     *
     * @param  array<string, mixed>  $changes
     */
    public function recordFileHistory(string $action, array $changes): void
    {
        $employeeId = $this->getAttribute('employee_id');

        if ($employeeId === null) {
            return;
        }

        EmployeeFileLog::create([
            'employee_id' => $employeeId,
            // Null for console commands and seeders, which have no actor.
            'user_id' => auth()->id(),
            'section' => class_basename($this),
            'action' => $action,
            'changes' => $changes === [] ? null : $changes,
            'subject' => $this->fileHistorySubject(),
        ]);
    }

    /**
     * A human label for the affected row, so a deleted record stays
     * identifiable in the log. Models override this where a better label
     * exists than the first non-empty field.
     */
    public function fileHistorySubject(): ?string
    {
        foreach (['school_name', 'company_name', 'title', 'name', 'value', 'original_name'] as $field) {
            $value = $this->getAttribute($field);

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    /**
     * Attributes worth recording on create and delete.
     *
     * @return array<string, mixed>
     */
    public function loggableAttributes(): array
    {
        $ignored = ['id', 'employee_id', 'created_at', 'updated_at'];

        return collect($this->getAttributes())
            ->except($ignored)
            ->reject(fn (mixed $value): bool => $value === null || $value === '')
            ->map(fn (mixed $value): ?string => self::stringifyForLog($value))
            ->all();
    }

    /**
     * Flatten a value for storage. Casts can hand back dates, enums, and
     * arrays, none of which read well straight into JSON.
     */
    private static function stringifyForLog(mixed $value): ?string
    {
        return match (true) {
            $value === null => null,
            is_bool($value) => $value ? 'Yes' : 'No',
            is_array($value) => json_encode($value) ?: null,
            $value instanceof \BackedEnum => (string) $value->value,
            $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
            default => (string) $value,
        };
    }
}
