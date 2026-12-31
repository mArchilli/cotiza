<?php

namespace App\Models;

use App\Enums\TipoAjuste;
use Database\Factories\PresupuestoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Presupuesto extends Model
{
    /** @use HasFactory<PresupuestoFactory> */
    use HasFactory, SoftDeletes;

    /** Solo los datos del encabezado: dueño, número, versión y totales los pone el sistema. */
    protected $fillable = ['escuela', 'localidad', 'fecha'];

    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'fecha' => 'date',
            'ajuste_tipo' => TipoAjuste::class,
            'ajuste_valor' => 'decimal:4',
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    /** "P-0001" */
    public function etiqueta(): string
    {
        return 'P-'.str_pad((string) $this->numero, 4, '0', STR_PAD_LEFT);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function preciario(): BelongsTo
    {
        return $this->belongsTo(Preciario::class);
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(PreciarioVersion::class, 'preciario_version_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PresupuestoItem::class)->orderBy('orden')->orderBy('id');
    }

    public function duplicadoDe(): BelongsTo
    {
        return $this->belongsTo(self::class, 'duplicado_de_id')->withTrashed();
    }
}
