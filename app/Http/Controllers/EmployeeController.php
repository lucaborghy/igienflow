<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\UnavailabilityReason;
use App\Http\Requests\EmployeeRequest;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    /**
     * Elenco dipendenti, filtrabile per stato (?stato=non-attivi).
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Employee::class);

        $status = $request->query('stato') === 'non-attivi' ? 'non-attivi' : 'attivi';

        return view('employees.index', [
            'employees' => Employee::query()
                ->where('is_active', $status === 'attivi')
                ->with(['teams', 'user', 'pendingInvitation'])
                ->ordered()
                ->get(),
            'status' => $status,
            'counts' => [
                'attivi' => Employee::where('is_active', true)->count(),
                'non-attivi' => Employee::where('is_active', false)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Employee::class);

        return view('employees.create', ['employee' => new Employee(['is_active' => true])]);
    }

    public function store(EmployeeRequest $request): RedirectResponse
    {
        Gate::authorize('create', Employee::class);

        $employee = Employee::create($request->employeeData());

        return redirect()->route('employees.show', $employee)->with('success', __('Dipendente aggiunto.'));
    }

    public function show(Employee $employee): View
    {
        Gate::authorize('view', $employee);

        $employee->load([
            'teams',
            'user',
            'pendingInvitation',
            'unavailabilities' => fn ($query) => $query->where('ends_at', '>=', now()->startOfDay()),
        ]);

        return view('employees.show', [
            'employee' => $employee,
            'reasons' => UnavailabilityReason::cases(),
            'invitableRoles' => [Role::Operator, Role::TeamLeader],
        ]);
    }

    public function edit(Employee $employee): View
    {
        Gate::authorize('update', $employee);

        return view('employees.edit', ['employee' => $employee]);
    }

    /**
     * Se il dipendente non è più attivo, anche il suo accesso all'app viene disattivato.
     */
    public function update(EmployeeRequest $request, Employee $employee): RedirectResponse
    {
        Gate::authorize('update', $employee);

        $employee->update($request->employeeData());

        if (! $employee->is_active && $employee->user && $employee->user->hasRole(Role::Operator, Role::TeamLeader)) {
            $employee->user->forceFill(['is_active' => false])->save();
        }

        return redirect()->route('employees.show', $employee)->with('success', __('Dipendente aggiornato.'));
    }
}
