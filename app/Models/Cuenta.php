<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Cuenta extends Model
{
    use HasFactory;

    protected $table = 'cuentas';

    protected $fillable = ['mesa_id', 'user_id', 'fecha_apertura', 'fecha_cierre', 'estado', 'inicio_tiempo', 'tarifa_cronometro', 'mesa_cronometro_id', 'division', 'partes'];

    protected function casts(): array
    {
        return ['fecha_apertura' => 'datetime', 'fecha_cierre' => 'datetime', 'inicio_tiempo' => 'datetime'];
    }

    public function mesa(): BelongsTo
    {
        return $this->belongsTo(Mesa::class, 'mesa_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleCuenta::class, 'cuenta_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'cuenta_id');
    }

    public function factura(): HasOne
    {
        return $this->hasOne(Factura::class, 'cuenta_id');
    }

    public function detallesVigentes(): HasMany
    {
        return $this->detalles()->whereNull('anulado_en');
    }
}
