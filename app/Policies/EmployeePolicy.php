<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;

/**
 * Autorisations sur les employes du salon (spec §8).
 *
 * Seul le professionnel qui emploie la personne peut gerer sa fiche. Un
 * employe ne gere pas sa propre fiche : il consulte son agenda et les
 * rendez-vous qui lui sont confies (espace employe).
 */
class EmployeePolicy
{
    /**
     * Le professionnel voit-il la fiche de cet employe ?
     */
    public function view(User $user, Employee $employee): bool
    {
        return $user->id === $employee->prestataire_id;
    }

    /**
     * Le professionnel peut-il creer un employe ?
     *
     * La creation passe par le proprietaire de la ressource : la seule
     * condition est le role du professionnel.
     */
    public function create(User $user): bool
    {
        return $user->role === 'prestataire';
    }

    /**
     * Le professionnel peut-il modifier la fiche ?
     */
    public function update(User $user, Employee $employee): bool
    {
        return $user->id === $employee->prestataire_id;
    }

    /**
     * Le professionnel peut-il supprimer la fiche ?
     */
    public function delete(User $user, Employee $employee): bool
    {
        return $user->id === $employee->prestataire_id;
    }
}
