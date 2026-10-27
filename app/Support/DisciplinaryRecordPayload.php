<?php

namespace App\Support;

use App\Enums\EvidenceSource;
use App\Enums\ProbableViolation;
use App\Enums\ViolationType;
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
            'control_number' => $record->control_number,
            'incident_date' => $record->incidentPeriod(),
            'incident_location' => $record->incident_location,
            // The Notice to Explain's checkboxes, as the labels it prints,
            // with its "Other: ____" line last.
            'evidence' => self::labels($record->evidence_sources, EvidenceSource::class, $record->evidence_other),
            'reference_details' => $record->reference_details,
            'probable_violations' => self::labels($record->probable_violations, ProbableViolation::class, $record->violation_other),
            'policy_provisions' => $record->policy_provisions,
            'violation_types' => self::labels($record->violation_types, ViolationType::class, null),
            'probable_penalty' => $record->probable_penalty === null ? null : collect([
                $record->probable_penalty->label(),
                $record->probable_penalty_detail,
            ])->filter()->implode(': '),
            'offense' => $record->offense->label(),
            'action' => $record->actionLabel(),
            'tone' => $record->action->tone(),
            'description' => $record->description,
            'corrective_action' => $record->corrective_action,
            'effective_on' => $record->effective_on?->toFormattedDateString(),
            'issued_by' => $record->issuer?->name,
            'issued_on' => $record->created_at?->toFormattedDateString(),
            'reported_on' => $record->reported_on?->toFormattedDateString(),
            'hearing_on' => $record->hearing_on?->toFormattedDateString(),
            'acknowledged_at' => $record->acknowledged_at?->toFormattedDateString(),
            'is_acknowledged' => $record->isAcknowledged(),
            'awaits_decision_acknowledgement' => $record->awaitsDecisionAcknowledgement(),
            'unacknowledged_files' => $record->attachments
                ->filter(fn (DisciplinaryRecordAttachment $attachment): bool => ! $attachment->is_reply && ! $attachment->isAcknowledged())
                ->count(),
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
                // The employee's receipt of the decision; null until given.
                'acknowledged_at' => $record->decision_acknowledged_at?->toFormattedDateString(),
            ] : null,
            // Only HR's screen asks for this: the values behind the labels, so
            // the edit form is filled from the record rather than by matching
            // "2nd Offense" back to "second".
            ...$withForm ? ['form' => self::editable($record)] : [],
        ];
    }

    /**
     * Stored checkbox values as their labels, with any free-text "Other"
     * after them. A value no longer in the enum is skipped, not shown raw.
     *
     * @param  list<string>|null  $values
     * @param  class-string<EvidenceSource|ProbableViolation|ViolationType>  $enum
     * @return list<string>
     */
    private static function labels(?array $values, string $enum, ?string $other): array
    {
        return collect($values ?? [])
            ->map(fn (string $value): ?string => $enum::tryFrom($value)?->label())
            ->push($other)
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: int, name: string, original_name: string, size: int, preview_kind: string, acknowledged_at: string|null}>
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
                'acknowledged_at' => $attachment->acknowledged_at?->toFormattedDateString(),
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
            'control_number' => $record->control_number,
            'incident_date' => $record->incident_date->toDateString(),
            'incident_end_date' => $record->incident_end_date?->toDateString(),
            'reported_on' => $record->reported_on?->toDateString(),
            'offense' => $record->offense->value,
            'action' => $record->action->value,
            'suspension_length' => $record->suspension_length?->value,
            'evidence_sources' => $record->evidence_sources ?? [],
            'evidence_other' => $record->evidence_other,
            'reference_details' => $record->reference_details,
            'incident_location' => $record->incident_location,
            'probable_violations' => $record->probable_violations ?? [],
            'violation_other' => $record->violation_other,
            'policy_provisions' => $record->policy_provisions,
            'violation_types' => $record->violation_types ?? [],
            'probable_penalty' => $record->probable_penalty?->value,
            'probable_penalty_detail' => $record->probable_penalty_detail,
            'description' => $record->description,
            'corrective_action' => $record->corrective_action,
            'effective_on' => $record->effective_on?->toDateString(),
            'hearing_on' => $record->hearing_on?->toDateString(),
            'procedurally_compliant' => $record->procedurally_compliant,
        ];
    }
}
