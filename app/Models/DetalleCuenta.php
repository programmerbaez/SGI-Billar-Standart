<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class DetalleCuenta extends Model
{
    use HasFactory;

    protected $table = 'detalle_cuentas';

    protected $fillable = ['cuenta_id', 'tipo_item', 'producto_id', 'mesa_id', 'descripcion', 'cantidad', 'precio_unitario', 'costo_unitario', 'subtotal', 'user_id', 'anulado_en'];

    protected $hidden = ['costo_unitario'];

    protected function casts(): array
    {
        return ['anulado_en' => 'datetime'];
    }

    public function cuenta(): BelongsTo
    {
        return $this->belongsTo(Cuenta::class, 'cuenta_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function mesa(): BelongsTo
    {
        return $this->belongsTo(Mesa::class, 'mesa_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pagos(): BelongsToMany
    {
        return $this->belongsToMany(Pago::class, 'detalle_pago');
    }
}
