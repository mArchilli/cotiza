<?php

namespace App\Models;

use App\Enums\ModoPrecio;
use Database\Factories\PresupuestoItemFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** El código, la designación, la unidad y el precio son copias: no siguen al catálogo. */
class PresupuestoItem extends Model
{
    /** @use HasFactory<PresupuestoItemFactory> */
    use HasFactory;

    protected $fillable = [
        'item_id', 'rubro_id', 'codigo', 'designacion', 'unidad', 'cantidad', 'modo_precio',
        'precio_unitario_preciario', 'precio_unitario_manual', 'total_manual', 'orden', 'revisar_precio',
    ];

    protected $attributes = [
        'modo_precio' => ModoPrecio::Preciario->value,
        'revisar_precio' => false,
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:4',
            'modo_precio' => ModoPrecio::class,
            'precio_unitario_preciario' => 'decimal:4',
            'total_manual' => 'decimal:2',
            'importe_base' => 'decimal:2',
            'importe_final' => 'decimal:2',
            'orden' => 'integer',
            'revisar_precio' => 'boolean',
        ];
    }

    /**
     * Se guarda con 10 decimales (ver la conversión desde el precio total) y se
     * lee con 4, o con los que tenga de verdad.
     */
    protected function precioUnitarioManual(): Attribute
    {
        return Attribute::get(function (mixed $valor) {
            if ($valor === null) {
                return null;
            }

            // SQLite (los tests) devuelve float; MySQL, el texto exacto.
            $texto = is_string($valor) ? bcadd($valor, '0', 10) : sprintf('%.10F', $valor);

            return preg_replace('/(\.\d{4}\d*?)0+$/', '$1', $texto);
        });
    }

    /** El unitario que se usa: el propio si lo tiene cargado así, si no el del preciario. */
    public function precioUnitario(): ?string
    {
        return $this->modo_precio === ModoPrecio::UnitarioManual
            ? $this->precio_unitario_manual
            : $this->precio_unitario_preciario;
    }

    public function presupuesto(): BelongsTo
    {
        return $this->belongsTo(Presupuesto::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function rubro(): BelongsTo
    {
        return $this->belongsTo(Rubro::class);
    }
}
