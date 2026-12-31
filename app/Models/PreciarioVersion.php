<?php

namespace App\Models;

use App\Enums\EstadoVersion;
use Database\Factories\PreciarioVersionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class PreciarioVersion extends Model
{
    /** @use HasFactory<PreciarioVersionFactory> */
    use HasFactory;

    protected $table = 'preciario_versiones';

    /** estado y confirmada_at quedan fuera a propósito: ver marcarVigente(). */
    protected $fillable = ['preciario_id', 'mes_base', 'nombre_archivo', 'cargada_por', 'notas'];

    protected $attributes = [
        'estado' => EstadoVersion::Borrador->value,
    ];

    protected function casts(): array
    {
        return [
            'mes_base' => 'date',
            'estado' => EstadoVersion::class,
            'confirmada_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (PreciarioVersion $version) {
            if ($version->mes_base) {
                $version->mes_base = $version->mes_base->startOfMonth();
            }
        });
    }

    /**
     * Deja esta versión como la única vigente de su preciario: la anterior pasa
     * a archivada. confirmada_at conserva la primera confirmación.
     */
    public function marcarVigente(): void
    {
        DB::transaction(function () {
            // Bloquea el preciario para que dos confirmaciones no se crucen.
            Preciario::whereKey($this->preciario_id)->lockForUpdate()->firstOrFail();

            $this->refresh();

            // Primero se archiva: el índice único no admite dos vigentes ni un instante.
            static::query()
                ->where('preciario_id', $this->preciario_id)
                ->where('estado', EstadoVersion::Vigente)
                ->whereKeyNot($this->getKey())
                ->update(['estado' => EstadoVersion::Archivada]);

            $this->forceFill([
                'estado' => EstadoVersion::Vigente,
                'confirmada_at' => $this->confirmada_at ?? now(),
            ])->save();
        });
    }

    public function preciario(): BelongsTo
    {
        return $this->belongsTo(Preciario::class);
    }

    public function precios(): HasMany
    {
        return $this->hasMany(ItemPrecio::class);
    }

    public function cargadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cargada_por');
    }
}
