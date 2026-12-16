<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Anulacion extends Model
{
    use HasFactory;

    protected $table = 'auditoria_anulaciones';

    protected $fillable = ['cuenta_id', 'detalle_cuenta_id', 'detalle_descripcion', 'monto', 'user_id', 'motivo'];

    public function cuenta(): BelongsTo
    {
        return $this->belongsTo(Cuenta::class, 'cuenta_id');
    }

    public function detalle(): BelongsTo
    {
        return $this->belongsTo(DetalleCuenta::class, 'detalle_cuenta_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
