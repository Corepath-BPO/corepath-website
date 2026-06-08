<?php

namespace App\Http\Controllers;

use App\Models\LeaveMonetization;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class LeaveMonetizationFormController extends Controller
{
    /**
     * Stream the leave monetization request as a signature-ready PDF.
     */
    public function __invoke(Request $request, LeaveMonetization $leaveMonetization): Response
    {
        $user = $request->user();

        abort_unless($user->is_admin || $leaveMonetization->user_id === $user->id, 403);

        $leaveMonetization->load(['user.employee.department', 'user.employee.position', 'reviewer']);

        $logoPath = public_path('logo.png');
        $logo = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;

        $pdf = Pdf::loadView('leaves.monetization-form', [
            'monetization' => $leaveMonetization,
            'logo' => $logo,
        ])->setPaper('a4');

        $filename = 'Leave-Cashout-'.Str::slug($leaveMonetization->user->name).'-'.$leaveMonetization->id.'.pdf';

        return $pdf->stream($filename);
    }
}
