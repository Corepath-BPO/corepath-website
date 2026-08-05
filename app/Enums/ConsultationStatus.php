<?php

namespace App\Enums;

/**
 * Where a consultation request sits in the sales pipeline.
 *
 * These are internal sales vocabulary and are never shown to the client --
 * unlike an applicant's status, which the applicant is emailed about. Nothing
 * here sends mail; a reply to the client is written and sent deliberately.
 */
enum ConsultationStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Qualified = 'qualified';
    case ProposalSent = 'proposal_sent';
    case Won = 'won';
    case Lost = 'lost';
    case Unqualified = 'unqualified';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Contacted => 'Contacted',
            self::Qualified => 'Qualified',
            self::ProposalSent => 'Proposal sent',
            self::Won => 'Won',
            self::Lost => 'Lost',
            self::Unqualified => 'Unqualified',
        };
    }

    /**
     * Whether the lead is still worth someone's time.
     *
     * Drives the follow-up chasing: a lead that has been won, lost, or written
     * off has reached its end, so an unanswered follow-up date on one is not a
     * queue of work anybody needs to see.
     */
    public function isOpen(): bool
    {
        return match ($this) {
            self::New, self::Contacted, self::Qualified, self::ProposalSent => true,
            self::Won, self::Lost, self::Unqualified => false,
        };
    }

    /**
     * Whether this lead was ever a real sales opportunity.
     *
     * Unqualified is the only status that says no: spam, vendors pitching us,
     * job seekers who used the wrong form, or a company too small to engage.
     * It is deliberately not Lost -- Lost is a prospect we pursued and did not
     * win, and mixing the two makes any win rate meaningless.
     */
    public function isRealOpportunity(): bool
    {
        return $this !== self::Unqualified;
    }

    /**
     * The statuses a lead can still be worked from.
     *
     * @return list<string>
     */
    public static function openValues(): array
    {
        return array_values(array_map(
            fn (self $status): string => $status->value,
            array_filter(self::cases(), fn (self $status): bool => $status->isOpen()),
        ));
    }
}
