<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Rol;
use App\Exportacion\Paleta;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ContratistaRequest;
use App\Models\User;
use App\Support\Invitaciones;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** El parámetro {contratista} solo resuelve usuarios con ese rol (ver routes/web.php). */
class ContratistaController extends Controller
{
    public function __construct(private Invitaciones $invitaciones) {}

    public function index(Request $request): Response
    {
        $buscar = $request->string('buscar')->trim()->toString();
        $estado = in_array($request->query('estado'), ['activos', 'desactivados'], true) ? $request->query('estado') : '';

        $contratistas = User::query()
            ->where('rol', Rol::Contratista)
            ->when($buscar !== '', fn ($consulta) => $consulta->where(fn ($o) => $o
                ->whereLike('name', "%{$buscar}%")
                ->orWhereLike('empresa', "%{$buscar}%")
                ->orWhereLike('email', "%{$buscar}%")))
            ->when($estado !== '', fn ($consulta) => $consulta->where('activo', $estado === 'activos'))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $usuario) => [
                'id' => $usuario->id,
                'nombre' => $usuario->name,
                'empresa' => $usuario->empresa,
                'email' => $usuario->email,
                'activo' => $usuario->activo,
                'ultimoAcceso' => $usuario->ultimo_acceso_at?->toIso8601String(),
                'alta' => $usuario->created_at->toIso8601String(),
            ]);

        return Inertia::render('Admin/Contratistas/Index', [
            'contratistas' => $contratistas,
            'filtros' => ['buscar' => $buscar, 'estado' => $estado],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Contratistas/Crear', ['coloresPdf' => Paleta::paraElegir()]);
    }

    public function store(ContratistaRequest $request): RedirectResponse
    {
        $usuario = new User($request->validated());
        // Nadie la conoce: la elige cada uno desde la invitación.
        $usuario->password = Str::password(40);
        $usuario->save();

        return redirect()->route('admin.contratistas.edit', $usuario)
            ->with('invitacion', $this->invitaciones->enviar($usuario));
    }

    public function edit(Request $request, User $contratista): Response
    {
        return Inertia::render('Admin/Contratistas/Editar', [
            'contratista' => [
                ...$contratista->only('id', 'name', 'email', 'empresa', 'color_pdf', 'telefono', 'notas_internas', 'activo'),
                'ultimoAcceso' => $contratista->ultimo_acceso_at?->toIso8601String(),
                'alta' => $contratista->created_at->toIso8601String(),
                // Solo la cantidad: el contenido es privado de cada uno.
                'presupuestos' => $contratista->presupuestos()->count(),
            ],
            'coloresPdf' => Paleta::paraElegir(),
            // Solo llega justo después de crear o reenviar.
            'invitacion' => $request->session()->get('invitacion'),
        ]);
    }

    public function update(ContratistaRequest $request, User $contratista): RedirectResponse
    {
        // Con otro correo, los enlaces mandados al anterior no tienen que servir más.
        if ($request->validated('email') !== $contratista->email) {
            $this->invitaciones->anular($contratista);
        }

        $contratista->update($request->validated());

        return back()->with('exito', 'Guardamos los cambios.');
    }

    public function invitar(User $contratista): RedirectResponse
    {
        if (! $contratista->activo) {
            return back()->with('error', 'Primero reactivá la cuenta.');
        }

        return back()->with('invitacion', $this->invitaciones->enviar($contratista));
    }

    public function desactivar(User $contratista): RedirectResponse
    {
        // Cambiar el remember_token anula la cookie "Recordarme".
        $contratista->forceFill(['activo' => false, 'remember_token' => Str::random(60)])->save();
        $this->invitaciones->anular($contratista);

        // Si no, al reactivarlo revivirían las sesiones que tenía abiertas.
        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))->where('user_id', $contratista->id)->delete();
        }

        return back()->with('exito', 'Desactivamos la cuenta.');
    }

    public function reactivar(User $contratista): RedirectResponse
    {
        $contratista->forceFill(['activo' => true])->save();

        return back()->with('exito', 'Reactivamos la cuenta.');
    }
}
