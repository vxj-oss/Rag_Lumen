@php
    $area = $area ?? null;
    $employees = $employees ?? collect();
@endphp

<div class="grid grid-cols-1 gap-3">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
            <x-forms.input-label for="codigo" :value="__('Código')" />
            <x-forms.text-input id="codigo" name="codigo" type="text" class="mt-1 block w-full"
                :value="old('codigo', $area?->codigo)" placeholder="AREA-001" />
            <x-forms.input-error :messages="$errors->get('codigo')" class="mt-2" />
        </div>
        <div>
            <x-forms.input-label for="nombre" :value="__('Nombre')" />
            <x-forms.text-input id="nombre" name="nombre" type="text" class="mt-1 block w-full"
                :value="old('nombre', $area?->nombre)" required autofocus />
            <x-forms.input-error :messages="$errors->get('nombre')" class="mt-2" />
        </div>
    </div>

    <div>
        <x-forms.input-label for="descripcion" :value="__('Descripción')" />
        <textarea id="descripcion" name="descripcion" rows="2"
            class="mt-1 block w-full border-slate-200 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/15 transition rounded-xl shadow-sm">{{ old('descripcion', $area?->descripcion) }}</textarea>
        <x-forms.input-error :messages="$errors->get('descripcion')" class="mt-2" />
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
            <x-forms.input-label for="responsable_id" :value="__('Responsable')" />
            <x-forms.select id="responsable_id" name="responsable_id" class="mt-1 block w-full"
                :options="$employees->mapWithKeys(fn ($e) => [$e->id => $e->fullName()])"
                :selected="old('responsable_id', $area?->responsable_id)" />
            <x-forms.input-error :messages="$errors->get('responsable_id')" class="mt-2" />
        </div>
        <div>
            <x-forms.input-label for="presupuesto" :value="__('Presupuesto')" />
            <x-forms.text-input id="presupuesto" name="presupuesto" type="number" step="0.01" min="0" class="mt-1 block w-full"
                :value="old('presupuesto', $area?->presupuesto)" />
            <x-forms.input-error :messages="$errors->get('presupuesto')" class="mt-2" />
        </div>
    </div>

    <div>
        <x-forms.input-label for="color" :value="__('Color')" />
        <div class="mt-1 flex items-center gap-3">
            <span class="inline-block h-10 w-10 rounded-lg border border-slate-200 shadow-sm" style="background-color: {{ old('color', $area?->color ?? '#10b981') }}"></span>
            <x-forms.text-input id="color" name="color" type="text" class="block w-full"
                :value="old('color', $area?->color ?? '#10b981')" placeholder="#10b981" />
        </div>
        <x-forms.input-error :messages="$errors->get('color')" class="mt-2" />
    </div>

    <div>
        <label class="inline-flex items-center gap-2">
            <input type="checkbox" name="active" value="1" {{ old('active', $area?->activa ?? true) ? 'checked' : '' }}
                   class="rounded border-slate-300 text-emerald-600 shadow-sm focus:ring-emerald-500">
            <span class="text-sm text-slate-700">{{ __('Área activa') }}</span>
        </label>
    </div>
</div>