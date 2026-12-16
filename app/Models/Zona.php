<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Zona extends Model
{
    protected $table = 'zonas';

    protected $fillable = ['plan_id', 'name', 'x', 'y', 'width', 'height', 'rotation', 'z_index', 'locked'];

    protected function casts(): array
    {
        return ['locked' => 'boolean'];
    }

    public function plano(): BelongsTo
    {
        return $this->belongsTo(Plano::class, 'plan_id');
    }
}
