@include('errors.pagina', [
    'codigo' => 409,
    'titulo' => 'Todavía no se puede',
    'mensaje' => $exception->getMessage() ?: 'Recargá la página y probá de nuevo.',
])
