<?php

namespace App\Models;

use App\Enums\EstadoPresupuesto;
use App\Enums\ModoPresupuesto;
use App\Enums\TipoAjuste;
use App\Enums\TipoHonorarios;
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
    protected $fillable = ['escuela', 'localidad', 'fecha', 'direccion_establecimiento', 'plazo_obra'];

    protected $attributes = [
        'estado' => EstadoPresupuesto::Borrador->value,
        'modo' => ModoPresupuesto::Preciario->value,
    ];

    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'modo' => ModoPresupuesto::class,
            'estado' => EstadoPresupuesto::class,
            'aprobado_at' => 'datetime',
            'fecha' => 'date',
            'ajuste_tipo' => TipoAjuste::class,
            'ajuste_valor' => 'decimal:4',
            'subtotal' => 'decimal:2',
            'total_obra' => 'decimal:2',
            'honorarios_tipo' => TipoHonorarios::class,
            'honorarios_valor' => 'decimal:4',
            'honorarios_importe' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    /** Aprobado queda en solo lectura: lo hace cumplir PresupuestoPolicy. */
    public function estaAprobado(): bool
    {
        return $this->estado === EstadoPresupuesto::Aprobado;
    }

    /** Cargado a mano: sin preciario, sin versión y sin rubros. */
    public function esManual(): bool
    {
        return $this->modo === ModoPresupuesto::Manual;
    }

    /**
     * Quién lo emite. Aprobado, lo que se guardó al aprobar; en borrador, los
     * datos actuales del usuario.
     *
     * @return array{empresa: ?string, nombre: string, color: ?string}
     */
    public function emisor(): array
    {
        if ($this->estaAprobado() && $this->emisor_nombre !== null) {
            return ['empresa' => $this->emisor_empresa, 'nombre' => $this->emisor_nombre, 'color' => $this->emisor_color];
        }

        return ['empresa' => $this->usuario->empresa, 'nombre' => $this->usuario->name, 'color' => $this->usuario->color_pdf];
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
