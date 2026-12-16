<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Mesa extends Model
{
    use HasFactory;

    protected $table = 'mesas';

    protected $fillable = ['nombre', 'tipo', 'modalidad', 'estado', 'tarifa_partida', 'tarifa_hora', 'activa'];

    public function cuentas(): HasMany
    {
        return $this->hasMany(Cuenta::class, 'mesa_id');
    }

    public function cuentaActiva(): HasOne
    {
        return $this->hasOne(Cuenta::class, 'mesa_id')->whereIn('estado', ['abierta', 'por_cobrar']);
    }
}
