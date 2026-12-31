<?php

namespace App\Policies;

use App\Models\Presupuesto;
use App\Models\User;

/** Cada uno accede solo a los suyos. El superadmin no es una excepción. */
class PresupuestoPolicy
{
    public function view(User $usuario, Presupuesto $presupuesto): bool
    {
        return $presupuesto->user_id === $usuario->id;
    }

    public function update(User $usuario, Presupuesto $presupuesto): bool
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
