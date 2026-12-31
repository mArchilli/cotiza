<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EstadoImportacion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DecisionesRequest;
use App\Importacion\AplicadorImportacion;
use App\Importacion\Decisiones;
use App\Importacion\ErrorImportacion;
use App\Importacion\LectorPlanilla;
use App\Importacion\OpcionesImportacion;
use App\Importacion\VistaPrevia;
use App\Models\Importacion;
use App\Models\Preciario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ImportacionController extends Controller
{
    private const MAXIMO_KB = 10240;

    public function __construct(private LectorPlanilla $lector, private VistaPrevia $vistaPrevia) {}

    public function create(): Response
    {
        return Inertia::render('Admin/Importaciones/Crear', [
            'preciarios' => Preciario::where('activo', true)->orderBy('orden')->get(['id', 'nombre']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'preciario_id' => ['required', 'exists:preciarios,id'],
            'archivo' => ['required', 'file', 'max:'.self::MAXIMO_KB, 'extensions:xlsx,csv'],
        ], attributes: ['preciario_id' => 'preciario']);

        /** @var UploadedFile $subido */
        $subido = $datos['archivo'];
        $extension = strtolower($subido->getClientOriginalExtension());
        // Nombre aleatorio: el original solo se guarda como dato.
        $ruta = $subido->storeAs(Importacion::CARPETA, Str::random(40).".{$extension}", 'local');

        $importacion = new Importacion([
            'preciario_id' => $datos['preciario_id'],
            'user_id' => $request->user()->id,
            'archivo' => $ruta,
            'nombre_original' => Str::limit($subido->getClientOriginalName(), 200, ''),
        ]);

        try {
            $importacion->hoja = $this->hojaPorDefecto($importacion);
        } catch (ErrorImportacion $error) {
            $importacion->borrarArchivo();

            throw ValidationException::withMessages(['archivo' => $error->getMessage()]);
        }

        $importacion->save();

        return redirect()->route('admin.importaciones.configurar', $importacion);
    }

    public function configurar(Request $request, Importacion $importacion): Response|RedirectResponse
    {
        if ($salida = $this->salidaSiNoEstaPendiente($importacion)) {
            return $salida;
        }

        $hojas = $importacion->esXlsx() ? $this->lector->hojas($importacion->rutaArchivo()) : [];
        $pedida = $request->string('hoja')->toString();
        $hoja = in_array($pedida, $hojas, true) ? $pedida : ($importacion->hoja ?? $hojas[0] ?? null);

        $detectado = $error = null;

        try {
            $detectado = $this->vistaPrevia->leer($importacion->rutaArchivo(), $hoja)->mesBase;
        } catch (ErrorImportacion $e) {
            $error = $e->getMessage();
        }

        // El mes ya guardado vale mientras no se cambie de hoja.
        $guardado = $hoja === $importacion->hoja ? $importacion->mes_base?->format('Y-m') : null;

        return Inertia::render('Admin/Importaciones/Configurar', [
            'importacion' => $this->datosDe($importacion),
            'hojas' => $hojas,
            'hoja' => $hoja,
            'mesBase' => $guardado ?? ($detectado ? substr($detectado, 0, 7) : ''),
            'mesDetectado' => $detectado,
            'errorLectura' => $error,
        ]);
    }

    public function guardarConfiguracion(Request $request, Importacion $importacion): RedirectResponse
    {
        if ($salida = $this->salidaSiNoEstaPendiente($importacion)) {
            return $salida;
        }

        $hojas = $importacion->esXlsx() ? $this->lector->hojas($importacion->rutaArchivo()) : [];

        $datos = $request->validate([
            'hoja' => $hojas ? ['required', 'string', function ($atributo, $valor, $fallar) use ($hojas) {
                if (! in_array($valor, $hojas, true)) {
                    $fallar('El archivo no tiene esa hoja.');
                }
            }] : ['nullable'],
            'mes_base' => ['required', 'date_format:Y-m'],
        ], attributes: ['mes_base' => 'mes base']);

        $hoja = $hojas ? $datos['hoja'] : null;

        try {
            $this->vistaPrevia->leer($importacion->rutaArchivo(), $hoja);
        } catch (ErrorImportacion $error) {
            throw ValidationException::withMessages([$hojas ? 'hoja' : 'archivo' => $error->getMessage()]);
        }

        // Las decisiones van por número de fila: con otra hoja dejan de valer.
        if ($hoja !== $importacion->hoja) {
            $importacion->decisiones = null;
        }

        $importacion->fill(['hoja' => $hoja, 'mes_base' => "{$datos['mes_base']}-01"])->save();

        return redirect()->route('admin.importaciones.show', $importacion);
    }

    public function show(Importacion $importacion): Response|RedirectResponse
    {
        if ($salida = $this->salidaSiNoEstaPendiente($importacion)) {
            return $salida;
        }

        if ($importacion->mes_base === null) {
            return redirect()->route('admin.importaciones.configurar', $importacion);
        }

        try {
            $parseo = $this->vistaPrevia->leer($importacion->rutaArchivo(), $importacion->hoja);
        } catch (ErrorImportacion $error) {
            return redirect()->route('admin.preciarios')->with('error', $error->getMessage());
        }

        $decisiones = Decisiones::desdeArray($importacion->decisiones);

        return Inertia::render('Admin/Importaciones/VistaPrevia', [
            'importacion' => $this->datosDe($importacion),
            'decisiones' => $decisiones->aArray(),
            'vista' => $this->vistaPrevia->armar($parseo, $importacion->preciario, $importacion->mes_base->toDateString(), $decisiones),
        ]);
    }

    public function decisiones(DecisionesRequest $request, Importacion $importacion): RedirectResponse
    {
        if ($salida = $this->salidaSiNoEstaPendiente($importacion)) {
            return $salida;
        }

        $importacion->update(['decisiones' => Decisiones::desdeArray($request->validated())->aArray()]);

        return back();
    }

    public function confirmar(Request $request, Importacion $importacion, AplicadorImportacion $aplicador): RedirectResponse
    {
        $vigente = $request->validate(['vigente' => ['required', 'boolean']])['vigente'];

        return DB::transaction(function () use ($request, $importacion, $aplicador, $vigente) {
            // Bloqueada para que un doble clic no cargue dos versiones.
            $importacion = Importacion::whereKey($importacion->getKey())->lockForUpdate()->firstOrFail();

            if ($salida = $this->salidaSiNoEstaPendiente($importacion)) {
                return $salida;
            }

            try {
                $parseo = $this->vistaPrevia->leer($importacion->rutaArchivo(), $importacion->hoja);
            } catch (ErrorImportacion $error) {
                return back()->with('error', $error->getMessage());
            }

            $resultado = $aplicador->aplicar($parseo, $importacion->preciario, new OpcionesImportacion(
                vigente: (bool) $vigente,
                mesBase: $importacion->mes_base?->toDateString(),
                nombreArchivo: $importacion->nombre_original,
                usuarioId: $request->user()->id,
                decisiones: Decisiones::desdeArray($importacion->decisiones),
            ));

            if (! $resultado->aplicada()) {
                return redirect()->route('admin.importaciones.show', $importacion)
                    ->with('error', 'No se cargó nada: quedan conflictos o códigos repetidos sin decidir.');
            }

            $importacion->forceFill([
                'estado' => EstadoImportacion::Aplicada,
                'preciario_version_id' => $resultado->version->id,
            ])->save();

            return redirect()->route('admin.preciarios')->with('exito', $vigente
                ? 'Se cargó la versión y quedó vigente.'
                : 'Se cargó la versión como borrador.');
        });
    }

    public function descartar(Importacion $importacion): RedirectResponse
    {
        if ($salida = $this->salidaSiNoEstaPendiente($importacion)) {
            return $salida;
        }

        $importacion->borrarArchivo();
        $importacion->forceFill(['estado' => EstadoImportacion::Descartada])->save();

        return redirect()->route('admin.preciarios')->with('exito', 'Se descartó la carga.');
    }

    private function salidaSiNoEstaPendiente(Importacion $importacion): ?RedirectResponse
    {
        if ($importacion->estado === EstadoImportacion::Pendiente && is_file($importacion->rutaArchivo())) {
            return null;
        }

        return redirect()->route('admin.preciarios')->with('error', 'Esa carga ya no está pendiente.');
    }

    /** La hoja de config si el archivo la tiene; si no, la primera. De paso valida el archivo. */
    private function hojaPorDefecto(Importacion $importacion): ?string
    {
        if (! $importacion->esXlsx()) {
            if (str_contains((string) file_get_contents($importacion->rutaArchivo(), length: 8192), "\0")) {
                throw new ErrorImportacion('El archivo no es un CSV de texto.');
            }

            return null;
        }

        $hojas = $this->lector->hojas($importacion->rutaArchivo());
        $configurada = mb_strtolower(trim((string) config("cotiza.hojas.{$importacion->preciario->slug}")));

        return collect($hojas)->first(fn (string $hoja) => mb_strtolower(trim($hoja)) === $configurada) ?? $hojas[0] ?? null;
    }

    private function datosDe(Importacion $importacion): array
    {
        return [
            'id' => $importacion->id,
            'preciario' => $importacion->preciario->nombre,
            'archivo' => $importacion->nombre_original,
            'hoja' => $importacion->hoja,
        ];
    }
}
