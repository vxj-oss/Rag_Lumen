<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'codigo', 'nombre', 'descripcion', 'responsable_id', 'presupuesto', 'color', 'activa',
])]
class Area extends Model
{
    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
            'presupuesto' => 'decimal:2',
        ];
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'responsable_id');
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'areas_proyecto', 'area_id', 'proyecto_id')
            ->withPivot(['id', 'lider_area_id', 'porcentaje_presupuesto'])
            ->withTimestamps();
    }
}
