<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DisciplinaryRecordController;
use App\Http\Controllers\TeamDisciplinaryRecordController;
use App\Models\DisciplinaryRecord;
use App\Models\Employee;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Employee replies HR has still to conclude on, across the company -- where
 * the notification bell sends HR. Reviewing posts to the staff record's
 * review route, so a concluded record drops off this list on reload.
 */
class DisciplinaryReviewController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('manage', DisciplinaryRecord::class);

        $viewer = $request->user();

        $employees = Employee::query()
            ->whereHas('disciplinaryRecords', fn ($records) => $records->awaitingReview())
            ->with([
                'user:id,name',
                'pds:id,employee_id,surname,first_name,middle_name,name_extension',
                'disciplinaryRecords' => fn ($records) => $records->awaitingReview()
                    ->with(['issuer:id,name', 'reviewer:id,name', 'attachments']),
            ])
            ->get()
            ->map(fn (Employee $employee): array => [
                'id' => $employee->id,
                'name' => $employee->displayName(),
                'records' => DisciplinaryRecordController::forViewer($employee->disciplinaryRecords, $employee, $viewer),
            ])
            ->sortBy('name')
            ->values()
            ->all();

        return Inertia::render('admin/disciplinary-reviews/Index', [
            'employees' => $employees,
            'options' => TeamDisciplinaryRecordController::formOptions(),
        ]);
    }
}
