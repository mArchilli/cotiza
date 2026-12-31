<?php

namespace App\Models;

use Database\Factories\RubroFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rubro extends Model
{
    /** @use HasFactory<RubroFactory> */
    use HasFactory;

    protected $fillable = ['numero', 'nombre', 'orden'];

    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'orden' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }
}
