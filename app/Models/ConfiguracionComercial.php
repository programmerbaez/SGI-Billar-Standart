<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ConfiguracionComercial extends Model
{
    protected $table = 'configuraciones_comerciales';

    protected $fillable = [
        'nombre_comercial', 'logo_path', 'tema_predeterminado', 'color_acento',
        'comprobante_direccion', 'comprobante_telefono', 'comprobante_mensaje',
    ];

    public static function defaults(): self
    {
        return new self([
            'nombre_comercial' => 'SGI Billar',
            'tema_predeterminado' => 'auto',
            'color_acento' => 'azul',
        ]);
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }

    public function accentColor(bool $dark = false): string
    {
        $colors = $dark
            ? ['azul' => '#719bff', 'verde' => '#65cc91', 'borgona' => '#f28ba5']
            : ['azul' => '#2563eb', 'verde' => '#137a3c', 'borgona' => '#881337'];

        return $colors[$this->color_acento] ?? ($dark ? '#719bff' : '#2563eb');
    }
}
