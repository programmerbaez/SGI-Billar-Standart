<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ElementoPlano extends Model
{
    protected $table = 'elementos_plano';

    protected $fillable = ['plan_id', 'zone_id', 'mesa_id', 'type', 'label', 'x', 'y', 'width', 'height', 'rotation', 'z_index', 'locked', 'color'];

    protected function casts(): array
    {
        return ['locked' => 'boolean'];
    }

    public function plano(): BelongsTo
    {
        return $this->belongsTo(Plano::class, 'plan_id');
    }

    public function mesa(): BelongsTo
    {
        return $this->belongsTo(Mesa::class);
    }
}
