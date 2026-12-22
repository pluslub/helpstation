<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\Staff;

class ReservationPolicy
{
    /**
     * roleが職員か管理者ならTrueを返す
     */
    private function canHandleReservation(Staff $staff): bool
    {
        return in_array($staff->role, ['staff', 'admin'], true);
    }

    public function update(Staff $staff, ?Reservation $reservation = null): bool
    {
        //キャンセルした予約は変更できない。
        return $this->canHandleReservation($staff) && $reservation?->cancelled_at === null;
    }

    public function delete(Staff $staff, Reservation $reservation): bool
    {
        return $staff->role === 'admin';
    }

    public function cancel(Staff $staff, Reservation $reservation): bool
    {
        return $this->canHandleReservation($staff) && $reservation->cancelled_at === null;
    }

    public function uncancel(Staff $staff, Reservation $reservation): bool
    {
        return $this->canHandleReservation($staff)
            && $reservation->cancelled_at !== null
            && !$reservation->replacements()->notCancelled()->exists()
            && ($reservation->replaces_reservation_id === null
                 || $reservation->replacedReservation->cancelled_at !== null);
    }
}
