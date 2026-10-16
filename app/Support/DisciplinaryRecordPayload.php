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
            // HR's documents and the employee's reply, kept apart so neither
            // side's papers read as the other's.
            'attachments' => self::files($record, isReply: false),
            'expects_reply' => $record->action->expectsReply(),
            'reply' => $record->hasReplied() ? [
                'sent_at' => $record->replied_at->toFormattedDateString(),
                'files' => self::files($record, isReply: true),
            ] : null,
            'review' => $record->isReviewed() ? [
                'outcome' => $record->review_outcome?->value,
                'outcome_label' => $record->review_outcome?->label(),
                'note' => $record->review_note,
                'reviewed_at' => $record->reviewed_at->toFormattedDateString(),
                'reviewed_by' => $record->reviewer?->name,
            ] : null,
            // Only HR's screen asks for this: the values behind the labels, so
            // the edit form is filled from the record rather than by matching
            // "2nd Offense" back to "second".
            ...$withForm ? ['form' => self::editable($record)] : [],
        ];
    }

    /**
     * @return list<array{id: int, name: string, original_name: string, size: int, preview_kind: string}>
     */
    private static function files(DisciplinaryRecord $record, bool $isReply): array
    {
        return $record->attachments
            ->filter(fn (DisciplinaryRecordAttachment $attachment): bool => $attachment->is_reply === $isReply)
            ->map(fn (DisciplinaryRecordAttachment $attachment): array => [
                'id' => $attachment->id,
                'name' => $attachment->displayName(),
                'original_name' => $attachment->original_name,
                'size' => $attachment->size,
                'preview_kind' => $attachment->previewKind(),
            ])
            ->values()
            ->all();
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
