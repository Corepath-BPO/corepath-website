<?php

namespace App\Support;

use App\Models\DisciplinaryRecord;
use App\Models\DisciplinaryRecordAttachment;

/**
 * One disciplinary record as both screens read it.
 *
 * Shared so the employee's copy and HR's copy cannot drift apart -- the same
 * record described two different ways is how a system ends up showing someone
 * a decision their manager cannot see.
 */
class DisciplinaryRecordPayload
{
    /**
     * @return array<string, mixed>
     */
    public static function for(DisciplinaryRecord $record, bool $withForm = false): array
    {
        return [
            'id' => $record->id,
            'incident_date' => $record->incident_date->toFormattedDateString(),
            'offense' => $record->offense->label(),
            'offense_level' => $record->offense_level->label(),
            'action' => $record->actionLabel(),
            'tone' => $record->action->tone(),
            'suspension_days' => $record->suspension_days,
            'description' => $record->description,
            'corrective_action' => $record->corrective_action,
            'effective_on' => $record->effective_on?->toFormattedDateString(),
            'issued_by' => $record->issuer?->name,
            'issued_on' => $record->created_at?->toFormattedDateString(),
            'acknowledged_at' => $record->acknowledged_at?->toFormattedDateString(),
            'is_acknowledged' => $record->isAcknowledged(),
            'attachments' => $record->attachments
                ->map(fn (DisciplinaryRecordAttachment $attachment): array => [
                    'id' => $attachment->id,
                    'name' => $attachment->displayName(),
                    'original_name' => $attachment->original_name,
                    'size' => $attachment->size,
                ])
                ->all(),
            // Only HR's screen asks for this: the values behind the labels, so
            // the edit form is filled from the record rather than by matching
            // "2nd Offence" back to "second".
            ...$withForm ? ['form' => self::editable($record)] : [],
        ];
    }

    /**
     * The raw values behind a record, for the edit form. Kept apart from the
     * display payload because a form needs "written_warning" where a screen
     * needs "Written Warning".
     *
     * @return array<string, mixed>
     */
    public static function editable(DisciplinaryRecord $record): array
    {
        return [
            'id' => $record->id,
            'incident_date' => $record->incident_date->toDateString(),
            'offense' => $record->offense->value,
            'offense_level' => $record->offense_level->value,
            'action' => $record->action->value,
            'suspension_days' => $record->suspension_days,
            'description' => $record->description,
            'corrective_action' => $record->corrective_action,
            'effective_on' => $record->effective_on?->toDateString(),
        ];
    }
}
