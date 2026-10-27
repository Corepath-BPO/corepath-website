<?php

namespace App\Http\Controllers;

use App\Enums\EvidenceSource;
use App\Enums\Module;
use App\Enums\ProbablePenalty;
use App\Enums\ProbableViolation;
use App\Http\Requests\StoreDisciplinaryReplyRequest;
use App\Models\DisciplinaryRecord;
use App\Models\DisciplinaryRecordAttachment;
use App\Models\Employee;
use App\Models\User;
use App\Notifications\DisciplinaryReplyReceived;
use App\Support\DisciplinaryRecordPayload;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A staff member's own disciplinary records.
 *
 * Somebody's record of being disciplined is theirs to read. Withholding it
 * would leave them unable to answer it, and the acknowledgement below is only
 * worth anything if they could see what they were acknowledging.
 *
 * Everything here authorises through DisciplinaryRecordPolicy.
 */
class DisciplinaryRecordController extends Controller
{
    public function index(Request $request): Response
    {
        $employee = $request->user()->employee;

        $records = $employee === null ? [] : $employee->disciplinaryRecords()
            ->with(['issuer:id,name', 'reviewer:id,name', 'attachments'])
            ->get()
            ->map(fn (DisciplinaryRecord $record): array => DisciplinaryRecordPayload::for($record))
            ->all();

        return Inertia::render('disciplinary-records/Index', [
            'records' => $records,
            // Records with something they have not yet confirmed seeing -- the
            // record itself, HR's decision on it, or a file HR added. Drives
            // the prompt on the page.
            'unacknowledged' => collect($records)
                ->filter(fn (array $record): bool => ! $record['is_acknowledged']
                    || $record['awaits_decision_acknowledgement']
                    || $record['unacknowledged_files'] > 0)
                ->count(),
        ]);
    }

    /**
     * The employee confirming they have seen it.
     *
     * Confirmed by pressing a button rather than by opening the record: unlike
     * an announcement, this one is evidence that a decision was received, and
     * evidence should be something the person actually did.
     */
    public function acknowledge(Request $request, DisciplinaryRecord $record): RedirectResponse
    {
        $this->authorize('acknowledge', $record);

        $record->acknowledge();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Record acknowledged.')]);

        return back();
    }

    /**
     * The employee confirming they have received HR's decision, the second of
     * the twin notices. A button for the same reason as the first.
     */
    public function acknowledgeDecision(Request $request, DisciplinaryRecord $record): RedirectResponse
    {
        $this->authorize('acknowledgeDecision', $record);

        $record->acknowledgeDecision();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Decision acknowledged.')]);

        return back();
    }

    /**
     * The employee confirming they have received a file HR put on the record
     * after they acknowledged it -- a signed decision, a scanned copy.
     */
    public function acknowledgeFile(Request $request, DisciplinaryRecord $record, DisciplinaryRecordAttachment $attachment): RedirectResponse
    {
        abort_unless($attachment->disciplinary_record_id === $record->id, 404);
        $this->authorize('acknowledgeFile', [$record, $attachment]);

        $attachment->acknowledge();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Document acknowledged.')]);

        return back();
    }

    /**
     * The employee's written explanation: their signed reply and any
     * evidence, sent once.
     *
     * Sending it also acknowledges the record -- nobody answers a notice they
     * have not received.
     */
    public function reply(StoreDisciplinaryReplyRequest $request, DisciplinaryRecord $record): RedirectResponse
    {
        DB::transaction(function () use ($request, $record): void {
            foreach ($request->file('files', []) as $file) {
                $record->attachFile($file, isReply: true);
            }

            $record->forceFill(['replied_at' => now()])->save();

            $record->acknowledge();
        });

        $this->notifyReplied($record);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Your reply has been sent.')]);

        return back();
    }

    /**
     * The supervisor on the team screen, whoever filed the record, and HR's
     * list on the staff record.
     */
    private function notifyReplied(DisciplinaryRecord $record): void
    {
        $record->load('employee.user', 'employee.supervisor', 'issuer');
        $employee = $record->employee;

        $employee->supervisor?->notify(new DisciplinaryReplyReceived(
            $record,
            route('team.disciplinary-records.index'),
        ));

        $this->notifyIssuer($record);

        $hr = collect(config('discipline.cc_emails'))
            ->reject(fn (string $address): bool => strcasecmp($address, (string) $employee->supervisor?->email) === 0)
            ->values();

        if ($hr->isEmpty()) {
            return;
        }

        Notification::route('mail', $hr->first())->notifyNow(
            new DisciplinaryReplyReceived($record, route('admin.staff.show', $employee), $hr->slice(1)->values()->all()),
            ['mail'],
        );
    }

    /**
     * Whoever filed the record wants to know it was answered -- unless they
     * are already told as the supervisor or as an address on HR's list.
     *
     * Sent to the staff record when they have HR access, otherwise to the
     * team screen, which is where each of them can read the reply.
     */
    private function notifyIssuer(DisciplinaryRecord $record): void
    {
        $issuer = $record->issuer;

        if ($issuer === null || $issuer->is($record->employee->supervisor)) {
            return;
        }

        $toldAsHr = collect(config('discipline.cc_emails'))
            ->contains(fn (string $address): bool => strcasecmp($address, $issuer->email) === 0);

        if ($toldAsHr) {
            return;
        }

        $issuer->notify(new DisciplinaryReplyReceived(
            $record,
            $issuer->canAccessModule(Module::Hr)
                ? route('admin.staff.show', $record->employee)
                : route('team.disciplinary-records.index'),
        ));
    }

    /**
     * A file off a record, for whoever is entitled to read the record.
     *
     * The one door for these files. HR's screen links here too, rather than
     * having a second download route with its own idea of who may pass.
     */
    public function attachment(Request $request, DisciplinaryRecord $record, DisciplinaryRecordAttachment $attachment): StreamedResponse
    {
        $this->authorize('view', $record);

        // A valid id from another record must not be readable through this
        // record's URL.
        abort_unless($attachment->disciplinary_record_id === $record->id, 404);
        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }

    /**
     * The record printed as the company's Notice to Explain, ready to sign.
     * Whoever may read the record may read its notice -- the employee it is
     * addressed to included.
     */
    public function notice(Request $request, DisciplinaryRecord $record): HttpResponse
    {
        $this->authorize('view', $record);

        $record->load([
            'employee.pds:id,employee_id,surname,first_name,middle_name,name_extension',
            'employee.user',
            'employee.position',
            'employee.department',
            'issuer',
        ]);

        $logoPath = public_path('logo.png');
        $logo = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;

        return Pdf::loadView('disciplinary.notice', [
            'record' => $record,
            'evidenceSources' => EvidenceSource::cases(),
            'probableViolations' => ProbableViolation::cases(),
            'probablePenalties' => ProbablePenalty::cases(),
            'logo' => $logo,
        ])
            ->setPaper('a4')
            ->stream(($record->control_number ?: "Disciplinary-Record-{$record->id}").'.pdf');
    }

    /**
     * The same file shown in place, for the preview window -- PDFs and images
     * only, held to the type it was uploaded as.
     */
    public function preview(Request $request, DisciplinaryRecord $record, DisciplinaryRecordAttachment $attachment): StreamedResponse
    {
        $this->authorize('view', $record);

        abort_unless($attachment->disciplinary_record_id === $record->id, 404);

        $contentType = $attachment->previewContentType();

        abort_if($contentType === null, 404);
        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);

        return Storage::disk('local')->response(
            $attachment->file_path,
            $attachment->original_name,
            [
                'Content-Type' => $contentType,
                'X-Content-Type-Options' => 'nosniff',
                // Belt and braces for images: no script, no same-origin access
                // even if one were opened directly. Not for PDFs -- Chrome
                // refuses to render a PDF served into a sandbox.
                ...$attachment->previewKind() === 'image'
                    ? ['Content-Security-Policy' => 'sandbox']
                    : [],
            ],
        );
    }

    /**
     * The records kept on one employee, as the viewer may handle them -- for
     * HR's staff record screen and the team discipline screen.
     *
     * Each row says whether this viewer may change it, and only those rows
     * carry the raw values the edit form is filled from.
     *
     * @return list<array<string, mixed>>
     */
    public static function forEmployee(Employee $employee, User $viewer): array
    {
        return self::forViewer(
            $employee->disciplinaryRecords()->with(['issuer:id,name', 'reviewer:id,name', 'attachments'])->get(),
            $employee,
            $viewer,
        );
    }

    /**
     * Records already loaded for one employee, shaped for this viewer.
     *
     * @param  Collection<int, DisciplinaryRecord>  $records
     * @return list<array<string, mixed>>
     */
    public static function forViewer(Collection $records, Employee $employee, User $viewer): array
    {
        return $records
            ->map(function (DisciplinaryRecord $record) use ($employee, $viewer): array {
                // The policy reads the employee off the record; it is already
                // in hand, so do not query it once per row.
                $record->setRelation('employee', $employee);

                $canEdit = $viewer->can('update', $record);

                return [
                    ...DisciplinaryRecordPayload::for($record, $canEdit),
                    'can_edit' => $canEdit,
                    'can_review' => $viewer->can('review', $record),
                ];
            })
            ->all();
    }
}
