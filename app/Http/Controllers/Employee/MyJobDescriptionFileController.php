<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\JobDescriptionFile;
use App\Support\JobDescriptionFiles;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * An employee reading the documents filed with their own job description.
 *
 * Read and save only. The routes name a file and no owner: the owner is
 * whoever is signed in, so there is no employee id in the URL to change.
 */
class MyJobDescriptionFileController extends Controller
{
    public function download(Request $request, JobDescriptionFile $file): StreamedResponse
    {
        $employee = $this->employee($request);

        return JobDescriptionFiles::download(JobDescriptionFiles::ownerAmong($employee, $file), $file);
    }

    public function preview(Request $request, JobDescriptionFile $file): StreamedResponse
    {
        $employee = $this->employee($request);

        return JobDescriptionFiles::preview(JobDescriptionFiles::ownerAmong($employee, $file), $file);
    }

    private function employee(Request $request): Employee
    {
        $employee = $request->user()->employee;

        abort_if($employee === null, Response::HTTP_NOT_FOUND);

        $this->authorize('view', $employee);

        return $employee;
    }
}
