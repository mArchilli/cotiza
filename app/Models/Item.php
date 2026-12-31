<?php

namespace App\Models;

use App\Enums\TipoItem;
use App\Support\NormalizadorUnidad;
use Database\Factories\ItemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    /** @use HasFactory<ItemFactory> */
    use HasFactory;

    /** clave_orden no es asignable: sale del código. */
    protected $fillable = ['rubro_id', 'codigo', 'tipo', 'designacion', 'unidad', 'subgrupo', 'orden'];

    protected function casts(): array
    {
        return [
            'tipo' => TipoItem::class,
            'orden' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Ojo: insert() y upsert() no disparan esto; ahí hay que usar claveOrden().
        static::saving(function (Item $item) {
            $item->clave_orden = self::claveOrden($item->codigo);

            if ($item->tipo === TipoItem::Titulo) {
                $item->unidad = null;
            }
        });
    }

    /** "1.4.3" => "0001.0004.0003", para que 1.10 quede después de 1.9. */
    public static function claveOrden(string $codigo): string
    {
        return collect(explode('.', trim($codigo)))
            ->map(fn (string $parte) => preg_replace_callback(
                '/^\d+/',
                fn (array $numero) => str_pad($numero[0], 4, '0', STR_PAD_LEFT),
                trim($parte),
            ))
            ->implode('.');
    }

    protected function unidad(): Attribute
    {
        return Attribute::set(fn (?string $valor) => NormalizadorUnidad::normalizar($valor));
    }

    public function scopeOrdenados(Builder $query): void
    {
        $query->orderBy('clave_orden');
    }

    public function rubro(): BelongsTo
    {
        return $this->belongsTo(Rubro::class);
    }

    public function precios(): HasMany
    {
        return $this->hasMany(ItemPrecio::class);
    }
}
