<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Support\Employee201Pdf;
use App\Support\EmployeeFilePayload;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class My201FileController extends Controller
{
    public function show(Request $request): Response
    {
        $employee = $request->user()->employee;

        abort_if($employee === null, SymfonyResponse::HTTP_NOT_FOUND);

        $this->authorize('view', $employee);

        return Inertia::render('employee-201/Show', EmployeeFilePayload::for(
            $employee,
            $request->user()->can('update', $employee),
        ));
    }

    public function pdf(Request $request): HttpResponse
    {
        $employee = $request->user()->employee;

        abort_if($employee === null, SymfonyResponse::HTTP_NOT_FOUND);

        $this->authorize('view', $employee);

        return Employee201Pdf::stream($employee);
    }
}
