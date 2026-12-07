<x-app-layout>
    <x-slot name="header">
        <x-ui.page-header :title="__('Áreas')" :subtitle="__('Departamentos y equipos de la empresa')">
            @can('create', \App\Models\Area::class)
                <x-slot name="actions">
                    <x-ui.primary-button x-data @click="$dispatch('open-modal', 'create-area')" class="min-h-[44px]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                        {{ __('Nueva área') }}
                    </x-ui.primary-button>
                </x-slot>
            @endcan
        </x-ui.page-header>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <x-ui.stat-card :label="__('Áreas totales')" :value="$stats['total']" color="emerald"
                    icon='<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />' />
                <x-ui.stat-card :label="__('Áreas activas')" :value="$stats['active']" color="emerald"
                    icon='<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />' />
                <x-ui.stat-card :label="__('Empleados')" :value="$stats['employees']" color="blue"
                    icon='<path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />' />
                <x-ui.stat-card :label="__('Proyectos')" :value="$stats['projects']" color="yellow"
                    icon='<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-19.5 0v6a2.25 2.25 0 002.25 2.25h15a2.25 2.25 0 002.25-2.25v-6m-19.5 0h19.5M4.5 9.75V6a2.25 2.25 0 012.25-2.25h4.94a2.25 2.25 0 011.591.659l1.06 1.06a.75.75 0 00.531.22H19.5A2.25 2.25 0 0121.75 8v1.75" />' />
            </div>

            <x-ui.card padding="p-4">
                <form method="GET" action="{{ route('areas.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-500 mb-1">{{ __('Buscar') }}</label>
                        <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Nombre del área...') }}"
                               class="w-full border-slate-200 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/15 transition rounded-xl shadow-sm text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">{{ __('Estado') }}</label>
                        <select name="status" class="w-full border-slate-200 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/15 transition rounded-xl shadow-sm text-sm">
                            <option value="">{{ __('Todas') }}</option>
                            <option value="active" {{ ($filters['status'] ?? '') === 'active' ? 'selected' : '' }}>{{ __('Activas') }}</option>
                            <option value="inactive" {{ ($filters['status'] ?? '') === 'inactive' ? 'selected' : '' }}>{{ __('Inactivas') }}</option>
                        </select>
                    </div>
                    <div class="sm:col-span-3 flex items-center gap-3">
                        <button type="submit" class="px-3 py-2 rounded-xl text-sm font-medium bg-emerald-600 text-white hover:bg-emerald-700 transition">{{ __('Filtrar') }}</button>
                        @if (array_filter($filters ?? []))
                            <a href="{{ route('areas.index') }}" class="text-sm text-slate-500 hover:text-slate-700">{{ __('Limpiar filtros') }}</a>
                        @endif
                    </div>
                </form>
            </x-ui.card>

            <x-ui.card padding="p-0">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('Área') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('Código') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('Responsable') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('Presupuesto') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('Empleados') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('Proyectos') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('Estado') }}</th>
                                <th class="px-6 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-slate-100">
                            @forelse ($areas as $area)
                                <tr class="hover:bg-emerald-50/40 transition">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl text-white" style="background-color: {{ $area->color ?? '#10b981' }}">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" /></svg>
                                            </span>
                                            <div>
                                                <p class="text-sm font-semibold text-slate-900">{{ $area->nombre }}</p>
                                                <p class="text-xs text-slate-500">{{ $area->descripcion ?: __('Sin descripción') }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-slate-500">{{ $area->codigo ?: '—' }}</td>
                                    <td class="px-6 py-4 text-sm text-slate-500">{{ $area->responsable?->fullName() ?? '—' }}</td>
                                    <td class="px-6 py-4 text-sm text-slate-500">{{ $area->presupuesto !== null ? number_format((float) $area->presupuesto, 2) : '—' }}</td>
                                    <td class="px-6 py-4 text-sm text-slate-500">{{ $area->employees_count }}</td>
                                    <td class="px-6 py-4 text-sm text-slate-500">{{ $area->projects_count }}</td>
                                    <td class="px-6 py-4">
                                        <x-ui.badge :color="$area->activa ? 'green' : 'gray'">
                                            {{ $area->activa ? __('Activa') : __('Inactiva') }}
                                        </x-ui.badge>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                        <div class="flex items-center justify-end gap-3">
                                            @can('update', $area)
                                                <button x-data @click="$dispatch('open-modal', 'edit-area-{{ $area->id }}')" class="text-emerald-600 hover:text-emerald-800 font-medium transition">{{ __('Editar') }}</button>
                                            @endcan
                                            @can('delete', $area)
                                                <form action="{{ route('areas.destroy', $area) }}" method="POST" class="inline" @submit.prevent="if (confirm(@js(__('¿Eliminar esta área?')))) $el.submit()">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="text-red-600 hover:text-red-800 font-medium transition">{{ __('Eliminar') }}</button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-6 py-16 text-center">
                                        <div class="mx-auto max-w-sm space-y-3">
                                            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" /></svg>
                                            </div>
                                            <p class="text-sm font-medium text-slate-700">{{ __('Todavía no hay áreas registradas.') }}</p>
                                            <p class="text-xs text-slate-500">{{ __('Crea la primera área para organizar empleados y proyectos.') }}</p>
                                            @can('create', \App\Models\Area::class)
                                                <button x-data @click="$dispatch('open-modal', 'create-area')" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700 transition">
                                                    {{ __('Nueva área') }}
                                                </button>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.card>

            <div class="mx-auto max-w-7xl p-4">{{ $areas->links() }}</div>
        </div>
    </div>

    @can('create', \App\Models\Area::class)
        <x-ui.form-modal name="create-area" :title="__('Nueva área')" :subtitle="__('Crea un departamento de la empresa')"
            :action="route('areas.store')" max-width="2xl" submit-label="{{ __('Crear área') }}">
            <x-slot name="hidden"><input type="hidden" name="_form" value="create"></x-slot>
            @php $area = null; @endphp
            @include('areas.partials.form')
        </x-ui.form-modal>
    @endcan

    @foreach ($areas as $area)
        @can('update', $area)
            <x-ui.form-modal :name="'edit-area-'.$area->id" :title="__('Editar área')"
                :subtitle="$area->nombre" :action="route('areas.update', $area)" method="PUT" max-width="2xl">
                <x-slot name="hidden"><input type="hidden" name="_edit_id" value="{{ $area->id }}"></x-slot>
                @include('areas.partials.form')
            </x-ui.form-modal>
        @endcan
    @endforeach

    @if ($errors->any())
        @php $modalToOpen = old('_edit_id') ? 'edit-area-'.old('_edit_id') : (old('_form') === 'create' ? 'create-area' : null); @endphp
        @if ($modalToOpen)
            <div x-data x-init="$dispatch('open-modal', @js($modalToOpen))"></div>
        @endif
    @endif
</x-app-layout>