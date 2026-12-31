<?php

namespace App\Http\Controllers;

use App\Http\Requests\PresupuestoRequest;
use App\Models\Preciario;
use App\Models\Presupuesto;
use App\Models\Rubro;
use App\Presupuestos\FichaPresupuesto;
use App\Presupuestos\GestorPresupuestos;
use App\Support\NormalizadorUnidad;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PresupuestoController extends Controller
{
    public function index(Request $request): Response
    {
        $buscar = $request->string('buscar')->trim()->toString();
        $preciario = $request->string('preciario')->toString();
        $preciarios = Preciario::orderBy('orden')->get(['id', 'nombre', 'slug']);
        $elegido = $preciarios->firstWhere('slug', $preciario);

        $presupuestos = Presupuesto::query()
            ->where('user_id', $request->user()->id)
            ->when($buscar !== '', fn ($consulta) => $consulta->where(fn ($o) => $o
                ->whereLike('escuela', "%{$buscar}%")
                ->orWhereLike('localidad', "%{$buscar}%")))
            ->when($elegido, fn ($consulta) => $consulta->where('preciario_id', $elegido->id))
            ->with('preciario')
            ->latest('updated_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through($this->resumen(...));

        return Inertia::render('Presupuestos/Index', [
            'presupuestos' => $presupuestos,
            'preciarios' => $preciarios,
            'filtros' => ['buscar' => $buscar, 'preciario' => $elegido?->slug ?? ''],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Presupuestos/Crear', [
            'preciarios' => Preciario::where('activo', true)->orderBy('orden')->with('versionVigente')->get()
                ->map(fn (Preciario $preciario) => [
                    'id' => $preciario->id,
                    'nombre' => $preciario->nombre,
                    'mesBase' => $preciario->versionVigente?->mes_base->toDateString(),
                ]),
        ]);
    }

    public function store(PresupuestoRequest $request, GestorPresupuestos $gestor): RedirectResponse
    {
        $datos = $request->validated();
        $preciario = Preciario::findOrFail($datos['preciario_id']);
        $presupuesto = $gestor->crear($request->user(), $preciario, $datos);

        return redirect()->route('presupuestos.show', $presupuesto)->with('exito', 'Creamos el presupuesto.');
    }

    public function show(Presupuesto $presupuesto, FichaPresupuesto $ficha): Response
    {
        Gate::authorize('view', $presupuesto);
        $presupuesto->load('preciario', 'version');

        return Inertia::render('Presupuestos/Ver', [
            'presupuesto' => [
                ...$this->encabezado($presupuesto),
                'etiqueta' => $presupuesto->etiqueta(),
                'preciario' => $presupuesto->preciario->nombre,
                'preciarioId' => $presupuesto->preciario_id,
                'versionId' => $presupuesto->preciario_version_id,
                'mesBase' => $presupuesto->version->mes_base->toDateString(),
            ],
            'preciarios' => $this->opcionesDePreciario($presupuesto),
            'preciosNuevos' => $this->preciosNuevos($presupuesto),
            ...$ficha->armar($presupuesto),
            // Para el modal de ítem libre.
            'catalogoRubros' => Rubro::orderBy('numero')->get(['id', 'numero', 'nombre']),
            'unidades' => NormalizadorUnidad::CONOCIDAS,
        ]);
    }

    /** Provisoria: la vista previa completa es la fase 12. */
    public function vistaPrevia(Presupuesto $presupuesto): Response
    {
        Gate::authorize('view', $presupuesto);
        $presupuesto->load('preciario', 'version');

        return Inertia::render('Presupuestos/VistaPrevia', [
            'presupuesto' => [
                ...$this->encabezado($presupuesto),
                'etiqueta' => $presupuesto->etiqueta(),
                'preciario' => $presupuesto->preciario->nombre,
                'mesBase' => $presupuesto->version->mes_base->toDateString(),
            ],
            'total' => $presupuesto->total,
        ]);
    }

    public function edit(Presupuesto $presupuesto): Response
    {
        Gate::authorize('update', $presupuesto);

        return Inertia::render('Presupuestos/Editar', [
            'presupuesto' => [
                ...$this->encabezado($presupuesto),
                'etiqueta' => $presupuesto->etiqueta(),
                'preciario' => $presupuesto->preciario->nombre,
                'mesBase' => $presupuesto->version->mes_base->toDateString(),
            ],
        ]);
    }

    public function update(PresupuestoRequest $request, Presupuesto $presupuesto): RedirectResponse
    {
        Gate::authorize('update', $presupuesto);
        $presupuesto->update($request->validated());

        return redirect()->route('presupuestos.show', $presupuesto)->with('exito', 'Guardamos los cambios.');
    }

    public function duplicar(Presupuesto $presupuesto, GestorPresupuestos $gestor): RedirectResponse
    {
        Gate::authorize('duplicate', $presupuesto);
        $copia = $gestor->duplicar($presupuesto);

        return redirect()->route('presupuestos.show', $copia)
            ->with('exito', "Duplicamos {$presupuesto->etiqueta()}. Estás en la copia.");
    }

    public function destroy(Presupuesto $presupuesto): RedirectResponse
    {
        Gate::authorize('delete', $presupuesto);
        $presupuesto->delete();

        return redirect()->route('presupuestos.index')->with('exito', "Eliminamos {$presupuesto->etiqueta()}.");
    }

    /**
     * Para el switch de la ficha: el propio, con el mes que usa; los otros, con el vigente.
     */
    private function opcionesDePreciario(Presupuesto $presupuesto): Collection
    {
        return Preciario::query()
            ->where(fn ($consulta) => $consulta->where('activo', true)->orWhere('id', $presupuesto->preciario_id))
            ->orderBy('orden')
            ->with('versionVigente')
            ->get()
            ->map(fn (Preciario $preciario) => [
                'id' => $preciario->id,
                'nombre' => $preciario->nombre,
                'mesBase' => ($preciario->id === $presupuesto->preciario_id ? $presupuesto->version : $preciario->versionVigente)
                    ?->mes_base->toDateString(),
            ]);
    }

    /** La versión vigente de su preciario, si no es la que usa el presupuesto. */
    private function preciosNuevos(Presupuesto $presupuesto): ?array
    {
        $vigente = $presupuesto->preciario->versionVigente;

        if (! $vigente || $vigente->id === $presupuesto->preciario_version_id) {
            return null;
        }

        return [
            'mesBase' => $vigente->mes_base->toDateString(),
            // La vigente también puede ser una anterior, si se volvió atrás una carga.
            'anteriores' => $vigente->mes_base->lt($presupuesto->version->mes_base),
        ];
    }

    private function resumen(Presupuesto $presupuesto): array
    {
        return [
            'id' => $presupuesto->id,
            'etiqueta' => $presupuesto->etiqueta(),
            'escuela' => $presupuesto->escuela,
            'localidad' => $presupuesto->localidad,
            'fecha' => $presupuesto->fecha->toDateString(),
            'preciario' => $presupuesto->preciario->nombre,
            'preciarioSlug' => $presupuesto->preciario->slug,
            'total' => $presupuesto->total,
            'modificado' => $presupuesto->updated_at->toIso8601String(),
        ];
    }

    private function encabezado(Presupuesto $presupuesto): array
    {
        return [
            ...$presupuesto->only('id', 'escuela', 'localidad'),
            'fecha' => $presupuesto->fecha->toDateString(),
        ];
    }
}
