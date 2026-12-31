<?php

namespace App\Models;

use App\Enums\EstadoVersion;
use Database\Factories\PreciarioFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Preciario extends Model
{
    /** @use HasFactory<PreciarioFactory> */
    use HasFactory;

    protected $fillable = ['nombre', 'slug', 'descripcion', 'orden', 'activo'];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function versiones(): HasMany
    {
        return $this->hasMany(PreciarioVersion::class);
    }

    public function versionVigente(): HasOne
    {
        return $this->hasOne(PreciarioVersion::class)->where('estado', EstadoVersion::Vigente);
    }

    /**
     * Precio unitario del ítem en la versión vigente, como string decimal.
     * Null si el ítem no tiene precio ahí (o no hay versión vigente).
     */
    public function precioVigente(Item $item): ?string
    {
        return ItemPrecio::query()
            ->whereBelongsTo($item)
            ->whereHas('version', fn ($version) => $version
                ->where('preciario_id', $this->getKey())
                ->where('estado', EstadoVersion::Vigente))
            ->value('precio_unitario');
    }
}
