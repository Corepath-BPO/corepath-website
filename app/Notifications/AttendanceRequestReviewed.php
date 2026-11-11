<?php

namespace App\Notifications;

use App\Enums\AttendanceRequestStatus;
use App\Models\AttendanceChangeRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Tells the employee an admin ruled on their attendance correction. In-app
 * only: a correction is small and frequent, and the bell is where staff look.
 */
class AttendanceRequestReviewed extends Notification
{
    use Queueable;

    public function __construct(public AttendanceChangeRequest $changeRequest) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{attendance_change_request_id: int, status: string, approved: bool, message: string, route: string}
     */
    public function toArray(object $notifiable): array
    {
        $changeRequest = $this->changeRequest;

        return [
            'attendance_change_request_id' => $changeRequest->id,
            'status' => $changeRequest->status->value,
            'approved' => $changeRequest->status === AttendanceRequestStatus::Approved,
            'message' => __('Your attendance correction for :date was :decision.', [
                'date' => $changeRequest->work_date->format('D, M j'),
                'decision' => strtolower($changeRequest->status->label()),
            ]),
            'route' => 'my-time',
        ];
    }
}
