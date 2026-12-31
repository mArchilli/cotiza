<?php

namespace App\Http\Middleware;

use App\Models\Presupuesto;
use App\Presupuestos\FichaPresupuesto;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Un envío que se repite (porque se cortó la conexión y no llegó la respuesta)
 * no vuelve a crear nada: responde con lo mismo que la primera vez.
 *
 * La clave la genera el navegador (lib/envios.js) y vale 24 horas, solo para
 * ese usuario y esa dirección. Sin clave, el pedido pasa como siempre.
 */
class EnvioUnico
{
    public const CABECERA = 'Idempotency-Key';

    /** La ficha del editor no se guarda: al repetir se arma con lo de ahora. */
    private const FICHA = ['rubros', 'totales'];

    public function __construct(private FichaPresupuesto $ficha) {}

    public function handle(Request $request, Closure $next): Response
    {
        $clave = (string) $request->header(self::CABECERA);

        if (! $request->user() || ! preg_match('/^[A-Za-z0-9-]{16,64}$/', $clave)) {
            return $next($request);
        }

        $id = 'envio:'.$request->user()->id.':'.hash('sha256', "{$request->path()}|{$clave}");

        try {
            // El segundo intento puede llegar mientras el primero sigue en curso.
            return Cache::lock("{$id}:en-curso", 120)->block(
                (int) config('cotiza.envios.espera_segundos'),
                function () use ($request, $next, $id) {
                    if ($guardado = Cache::get($id)) {
                        return $this->repetir($request, json_decode(Crypt::decryptString($guardado), true));
                    }

                    $respuesta = $next($request);

                    if ($resultado = $this->resultado($request, $respuesta)) {
                        // Cifrado: puede llevar el enlace de invitación de un contratista.
                        Cache::put($id, Crypt::encryptString(json_encode($resultado)), now()->addDay());
                    }

                    return $respuesta;
                },
            );
        } catch (LockTimeoutException) {
            // 409: el navegador conserva la clave para el próximo intento.
            abort(409, 'Lo que mandaste todavía se está guardando. Esperá un momento y probá de nuevo.');
        }
    }

    /** Lo que hay que recordar. Null si no salió bien: ahí se puede volver a intentar. */
    private function resultado(Request $request, Response $respuesta): ?array
    {
        // Validación, permisos y demás errores que Laravel ya convirtió en respuesta.
        if (($respuesta->exception ?? null) || $respuesta->getStatusCode() >= 400) {
            return null;
        }

        if ($respuesta instanceof JsonResponse) {
            return ['json' => Arr::except($respuesta->getData(true), self::FICHA)];
        }

        if (! $respuesta instanceof RedirectResponse) {
            return null;
        }

        // Solo lo que este pedido dejó para la pantalla siguiente.
        $avisos = Arr::only($request->session()->all(), $request->session()->get('_flash.new', []));

        if (Arr::hasAny($avisos, ['error', 'errors'])) {
            return null;
        }

        return ['destino' => $respuesta->getTargetUrl(), 'avisos' => $avisos];
    }

    private function repetir(Request $request, array $resultado): Response
    {
        if (isset($resultado['destino'])) {
            foreach ($resultado['avisos'] as $nombre => $valor) {
                $request->session()->flash($nombre, $valor);
            }

            return redirect()->to($resultado['destino']);
        }

        $presupuesto = $request->route('presupuesto');

        if (! $presupuesto instanceof Presupuesto) {
            return response()->json($resultado['json']);
        }

        Gate::authorize('view', $presupuesto);

        return response()->json($resultado['json'] + $this->ficha->armar($presupuesto));
    }
}
