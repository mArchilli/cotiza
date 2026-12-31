<?php

namespace App\Models;

use App\Enums\EstadoImportacion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** Un archivo subido desde el panel, hasta que se aplica o se descarta. */
class Importacion extends Model
{
    public const CARPETA = 'importaciones';

    protected $table = 'importaciones';

    protected $fillable = ['preciario_id', 'user_id', 'archivo', 'nombre_original', 'hoja', 'mes_base', 'decisiones'];

    protected $attributes = [
        'estado' => EstadoImportacion::Pendiente->value,
    ];

    protected function casts(): array
    {
        return [
            'mes_base' => 'date',
            'estado' => EstadoImportacion::class,
            'decisiones' => 'array',
        ];
    }

    public function esXlsx(): bool
    {
        return str_ends_with($this->archivo, '.xlsx');
    }

    /** Ruta completa del archivo guardado. */
    public function rutaArchivo(): string
    {
        return Storage::disk('local')->path($this->archivo);
    }

    public function borrarArchivo(): void
    {
        Storage::disk('local')->delete($this->archivo);
    }

    public function preciario(): BelongsTo
    {
        return $this->belongsTo(Preciario::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(PreciarioVersion::class, 'preciario_version_id');
    }
}
