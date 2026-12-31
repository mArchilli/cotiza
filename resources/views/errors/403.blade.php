@include('errors.pagina', [
    'codigo' => 403,
    'titulo' => 'Acceso denegado',
    'mensaje' => $exception->getMessage() ?: 'No tenés permiso para acceder a esta sección.',
])
