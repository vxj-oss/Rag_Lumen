<?php

namespace App\Http\Controllers\Web\Areas;

use App\Http\Controllers\Controller;
use App\Http\Requests\Area\StoreAreaRequest;
use App\Http\Requests\Area\UpdateAreaRequest;
use App\Models\Area;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AreaController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Area::class);

        $filters = [
            'search' => request('search'),
            'status' => request('status'),
        ];

        $query = Area::withCount(['employees', 'projects'])
            ->when(auth()->user()->isLeader(), fn ($q) => $q->whereHas('employees', fn ($e) => $e->whereIn('id', \App\Support\WorkspaceScope::employees(auth()->user())->select('id'))))
            ->when($filters['search'], fn ($q, $search) => $q->where('nombre', 'like', '%'.$search.'%'))
            ->when($filters['status'] === 'active', fn ($q) => $q->where('activa', true))
            ->when($filters['status'] === 'inactive', fn ($q) => $q->where('activa', false))
            ->orderBy('nombre')->orderBy('id');

        $areas = $query->paginate(\App\Support\ListPagination::size())->withQueryString();

        $baseQuery = Area::withCount(['employees', 'projects'])
            ->when(auth()->user()->isLeader(), fn ($q) => $q->whereHas('employees', fn ($e) => $e->whereIn('id', \App\Support\WorkspaceScope::employees(auth()->user())->select('id'))));

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'active' => (clone $baseQuery)->where('activa', true)->count(),
            'employees' => (clone $baseQuery)->get()->sum('employees_count'),
            'projects' => (clone $baseQuery)->get()->sum('projects_count'),
        ];

        return view('areas.index', ['areas' => $areas, 'filters' => $filters, 'stats' => $stats, 'employees' => \App\Models\Employee::orderBy('nombres')->get()]);
    }

    public function store(StoreAreaRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['activa'] = $request->boolean('active', true);
        $data['color'] = $data['color'] ?? '#10b981';

        $area = Area::create($data);

        ActivityLogger::record($area, 'created', "Creó el área \"{$area->nombre}\".");

        return redirect()
            ->route('areas.index')
            ->with('status', 'Área creada correctamente.');
    }

    public function update(UpdateAreaRequest $request, Area $area): RedirectResponse
    {
        $before = $area->getAttributes();

        $data = $request->validated();
        $data['activa'] = $request->boolean('active');
        $data['color'] = $data['color'] ?? $area->color ?? '#10b981';

        $area->update($data);

        ActivityLogger::recordUpdate($area, $before, "el área \"{$area->nombre}\"");

        return redirect()
            ->route('areas.index')
            ->with('status', 'Área actualizada correctamente.');
    }

    public function destroy(Area $area): RedirectResponse
    {
        $this->authorize('delete', $area);

        if ($area->employees()->exists() || $area->projects()->exists()) {
            return redirect()
                ->route('areas.index')
                ->with('toast_error', 'No se puede eliminar: el área tiene empleados o proyectos asociados.');
        }

        ActivityLogger::record($area, 'deleted', "Eliminó el área \"{$area->nombre}\".");

        $area->delete();

        return redirect()
            ->route('areas.index')
            ->with('status', 'Área eliminada correctamente.');
    }
}
