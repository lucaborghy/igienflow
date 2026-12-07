<?php

namespace App\Http\Controllers;

use App\Http\Requests\UnavailabilityRequest;
use App\Models\Employee;
use App\Models\EmployeeUnavailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class EmployeeUnavailabilityController extends Controller
{
    public function store(UnavailabilityRequest $request, Employee $employee): RedirectResponse
    {
        Gate::authorize('update', $employee);

        $employee->unavailabilities()->create($request->unavailabilityData());

        return redirect()->route('employees.show', $employee)->with('success', __('Indisponibilità registrata.'));
    }

    public function destroy(EmployeeUnavailability $unavailability): RedirectResponse
    {
        $employee = $unavailability->employee;

        Gate::authorize('update', $employee);

        $unavailability->delete();

        return redirect()->route('employees.show', $employee)->with('success', __('Indisponibilità eliminata.'));
    }
}
