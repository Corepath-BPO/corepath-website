<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateEmployeePdsRequest;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;

class EmployeePdsController extends Controller
{
    public function update(UpdateEmployeePdsRequest $request, ?Employee $employee = null): RedirectResponse
    {
        $employee ??= $request->user()->employee;
        $this->authorize('update', $employee);

        $employee->pdsRecord()->update($request->validated());

        return back();
    }
}
