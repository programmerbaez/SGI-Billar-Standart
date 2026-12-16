<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Turno extends Model
{
    use HasFactory;

    protected $table = 'turnos';

    protected $fillable = ['user_id', 'cerrado_por', 'fecha_cierre', 'base_efectivo', 'esperado', 'real'];

    protected function casts(): array
    {
        return ['fecha_cierre' => 'datetime', 'esperado' => 'array', 'real' => 'array'];
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'turno_id');
    }

    public function gastos(): HasMany
    {
        return $this->hasMany(Gasto::class, 'turno_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
