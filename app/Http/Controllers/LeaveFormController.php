<?php

namespace App\Http\Controllers;

use App\Enums\LeaveType;
use App\Models\LeaveRequest;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class LeaveFormController extends Controller
{
    /**
     * Stream the leave application as a styled PDF.
     */
    public function __invoke(Request $request, LeaveRequest $leaveRequest): Response
    {
        $user = $request->user();

        abort_unless($user->is_admin || $leaveRequest->user_id === $user->id, 403);

        $leaveRequest->load(['user.employee.department', 'user.employee.position', 'reviewer']);

        $logoPath = public_path('logo.png');
        $logo = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;

        $pdf = Pdf::loadView('leaves.form', [
            'leave' => $leaveRequest,
            'leaveTypes' => LeaveType::cases(),
            'logo' => $logo,
        ])->setPaper('a4');

        $filename = 'Leave-Application-'.Str::slug($leaveRequest->user->name).'-'.$leaveRequest->id.'.pdf';

        return $pdf->stream($filename);
    }
}
