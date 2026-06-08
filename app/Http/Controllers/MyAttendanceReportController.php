<?php

namespace App\Http\Controllers;

use App\Support\AttendanceReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class MyAttendanceReportController extends Controller
{
    /**
     * Stream the current user's own attendance report as a PDF.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $from = Carbon::parse($request->date('from') ?? now()->startOfMonth())->startOfDay();
        $to = Carbon::parse($request->date('to') ?? now())->endOfDay();

        $report = AttendanceReport::forUser($user->id, $from, $to);

        $logoPath = public_path('logo.png');
        $logo = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;

        $pdf = Pdf::loadView('reports/staff-attendance', [
            'employee' => $user->employee,
            'employeeName' => $user->name,
            'from' => $from,
            'to' => $to,
            'rows' => $report['rows'],
            'totals' => $report['totals'],
            'logo' => $logo,
        ])->setPaper('a4');

        return $pdf->stream('My-Attendance-'.Str::slug($user->name).'.pdf');
    }
}
