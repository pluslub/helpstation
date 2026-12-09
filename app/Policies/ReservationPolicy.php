<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\Staff;

class ReservationPolicy
{
    /**
     * Determine whether the user can update the model.
     */
    public function update(Staff $staff, ?Reservation $reservation = null): bool
    {
        return in_array($staff->role, ['staff', 'admin'], true);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(Staff $staff, Reservation $reservation): bool
    {
        return $staff->role === 'admin';
    }
}
