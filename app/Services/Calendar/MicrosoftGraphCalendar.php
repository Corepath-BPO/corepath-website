<?php

namespace App\Services\Calendar;

use App\Models\Booking;
use App\Services\MicrosoftGraph\AccessToken;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Hosts' Outlook calendars through Microsoft Graph, app-only.
 *
 * Needs the Calendars.ReadWrite application permission on the same Azure app
 * that sends mail. The host is the event's organiser, so Outlook itself sends
 * the client the invite, the Teams link, and any later change or cancellation.
 */
class MicrosoftGraphCalendar implements CalendarGateway
{
    private const BASE = 'https://graph.microsoft.com/v1.0';

    /**
     * Free/busy only, so a host's private appointments never leave Outlook --
     * just the fact that the time is taken. Tentative and out-of-office count
     * as busy: a client should not be offered an hour the host might not have.
     */
    public function busy(string $mailbox, CarbonInterface $from, CarbonInterface $to): array
    {
        $response = $this->graph()
            ->withHeaders(['Prefer' => 'outlook.timezone="UTC"'])
            ->post(self::BASE."/users/{$mailbox}/calendar/getSchedule", [
                'schedules' => [$mailbox],
                'startTime' => ['dateTime' => $this->utc($from), 'timeZone' => 'UTC'],
                'endTime' => ['dateTime' => $this->utc($to), 'timeZone' => 'UTC'],
                'availabilityViewInterval' => 15,
            ])
            ->throw();

        return collect($response->json('value.0.scheduleItems', []))
            ->filter(fn (array $item): bool => in_array($item['status'] ?? 'busy', ['busy', 'tentative', 'oof', 'workingElsewhere'], true))
            ->map(fn (array $item): array => [
                CarbonImmutable::parse($item['start']['dateTime'], 'UTC'),
                CarbonImmutable::parse($item['end']['dateTime'], 'UTC'),
            ])
            ->values()
            ->all();
    }

    public function createEvent(Booking $booking): array
    {
        $consultation = $booking->consultation;

        // A phone call gets no Teams meeting: the host rings the client, and
        // the number sits where the meeting link would, in the location.
        $meeting = $booking->isPhoneCall()
            ? ['isOnlineMeeting' => false, 'location' => ['displayName' => 'Phone call: '.$consultation->phone]]
            : ['isOnlineMeeting' => true, 'onlineMeetingProvider' => 'teamsForBusiness'];

        $response = $this->graph()
            ->post(self::BASE."/users/{$booking->host->email}/events", [
                'subject' => ($booking->isPhoneCall() ? 'Phone call — ' : 'CorePathBPO consultation — ').$consultation->name.($consultation->company ? " ({$consultation->company})" : ''),
                'body' => ['contentType' => 'HTML', 'content' => $this->agenda($booking)],
                'start' => ['dateTime' => $this->utc($booking->starts_at), 'timeZone' => 'UTC'],
                'end' => ['dateTime' => $this->utc($booking->ends_at), 'timeZone' => 'UTC'],
                'attendees' => [[
                    'emailAddress' => ['address' => $consultation->email, 'name' => $consultation->name],
                    'type' => 'required',
                ]],
                ...$meeting,
                'allowNewTimeProposals' => false,
                // Graph drops a repeat create carrying the same id, so a retry
                // never puts the call in the calendar twice.
                'transactionId' => 'corepath-booking-'.$booking->id.'-'.$booking->host_user_id,
            ])
            ->throw();

        return [
            'id' => $response->json('id'),
            'join_url' => $response->json('onlineMeeting.joinUrl'),
        ];
    }

    public function moveEvent(Booking $booking): void
    {
        $this->graph()
            ->patch(self::BASE."/users/{$booking->host->email}/events/{$booking->outlook_event_id}", [
                'start' => ['dateTime' => $this->utc($booking->starts_at), 'timeZone' => 'UTC'],
                'end' => ['dateTime' => $this->utc($booking->ends_at), 'timeZone' => 'UTC'],
            ])
            ->throw();
    }

    public function cancelEvent(Booking $booking, ?string $reason = null): void
    {
        $this->graph()
            ->post(self::BASE."/users/{$booking->host->email}/events/{$booking->outlook_event_id}/cancel", [
                'comment' => $reason ?? 'This consultation has been cancelled.',
            ])
            ->throw();
    }

    private function graph(): PendingRequest
    {
        return Http::withToken(AccessToken::get())->acceptJson()->timeout(15);
    }

    private function utc(CarbonInterface $moment): string
    {
        return $moment->toImmutable()->utc()->format('Y-m-d\TH:i:s');
    }

    /**
     * The client's preparation answers, so the host reads them in the invite
     * without opening CorePath.
     */
    private function agenda(Booking $booking): string
    {
        $consultation = $booking->consultation;

        $rows = collect([
            'How to meet' => $booking->meeting_method->label().($booking->isPhoneCall() ? ' — call '.$consultation->phone : ''),
            'Company' => $consultation->company,
            'Website' => $consultation->company_website,
            'Industry' => $consultation->industry?->label(),
            'Employees' => $consultation->employee_count,
            'Role needed' => $consultation->position_wanted,
            'Headcount' => $consultation->headcount_wanted,
            'Start' => $consultation->hiring_timeline?->label(),
            'Phone' => $consultation->phone,
        ])
            ->filter(fn (mixed $value): bool => $value !== null && $value !== '')
            ->map(fn (mixed $value, string $label): string => '<p><strong>'.e($label).':</strong> '.e((string) $value).'</p>')
            ->implode('');

        $needs = $consultation->message
            ? '<p><strong>Staffing needs:</strong><br>'.nl2br(e($consultation->message)).'</p>'
            : '';

        $lead = '<p><a href="'.e(route('admin.consultations.show', $consultation)).'">Open the lead in CorePath</a></p>';

        return $rows.$needs.$lead;
    }
}
