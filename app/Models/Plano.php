<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plano extends Model
{
    protected $table = 'planos';

    protected $fillable = ['name', 'width', 'height', 'active', 'version'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function zonas(): HasMany
    {
        return $this->hasMany(Zona::class, 'plan_id');
    }

    public function elementos(): HasMany
    {
        return $this->hasMany(ElementoPlano::class, 'plan_id');
    }
}
