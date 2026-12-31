<?php

namespace App\Policies;

use App\Models\Presupuesto;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Cada uno accede solo a los suyos. El superadmin no es una excepción. */
class PresupuestoPolicy
{
    public function view(User $usuario, Presupuesto $presupuesto): bool
    {
        return $presupuesto->user_id === $usuario->id;
    }

    /**
     * Cualquier cambio: datos, ítems, ajuste, preciario. Es el único lugar que
     * frena los aprobados; todo lo que escribe pide este permiso.
     */
    public function update(User $usuario, Presupuesto $presupuesto): bool|Response
    {
        if (! $this->view($usuario, $presupuesto)) {
            return false;
        }

        // 423 (bloqueado): bootstrap/app.php lo muestra como mensaje.
        return $presupuesto->estaAprobado()
            ? Response::denyWithStatus(423, 'El presupuesto está aprobado. Tocá "Editar" para poder cambiarlo.')
            : true;
    }

    /** PDF y Excel: solo de lo aprobado, que ya no cambia. */
    public function exportar(User $usuario, Presupuesto $presupuesto): bool|Response
    {
        if (! $this->view($usuario, $presupuesto)) {
            return false;
        }

        return $presupuesto->estaAprobado()
            ? true
            : Response::denyWithStatus(409, 'Este presupuesto está en borrador. Aprobalo para poder descargarlo o compartirlo.');
    }

    public function reabrir(User $usuario, Presupuesto $presupuesto): bool
    {
        return $this->view($usuario, $presupuesto);
    }

    public function duplicate(User $usuario, Presupuesto $presupuesto): bool
    {
        return $this->view($usuario, $presupuesto);
    }

    public function delete(User $usuario, Presupuesto $presupuesto): bool
    {
        return $this->view($usuario, $presupuesto);
    }
}
