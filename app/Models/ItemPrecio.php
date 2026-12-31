<?php

namespace App\Models;

use Database\Factories\ItemPrecioFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemPrecio extends Model
{
    /** @use HasFactory<ItemPrecioFactory> */
    use HasFactory;

    protected $table = 'item_precios';

    protected $fillable = ['preciario_version_id', 'item_id', 'precio_unitario'];

    protected function casts(): array
    {
        return [
            // Se lee como string: los importes nunca pasan por float.
            'precio_unitario' => 'decimal:4',
        ];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(PreciarioVersion::class, 'preciario_version_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
