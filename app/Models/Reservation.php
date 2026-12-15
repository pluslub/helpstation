<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Reservation extends Model
{
    protected $table = 'reservation';

    protected $fillable = [
        'client_id',
        'date',
        'start_time',
        'end_time',
        'support_type_id',
        'vehicle_id',
        'vehicle_type_choice',
        'remarks',
        'status',
        'vehicle_reassigned_flag',
        'cancelled_at',
        'cancel_reason',
        'replaces_reservation_id',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'vehicle_reassigned_flag' => 'boolean',
            'cancelled_at' => 'datetime',
        ];
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function supportType()
    {
        return $this->belongsTo(SupportType::class);
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function staffAssignments()
    {
        return $this->hasMany(ReservationStaff::class);
    }

    public function reservationChanges()
    {
        return $this->hasMany(ReservationChange::class);
    }

    public function replacedReservation()
    {
        return $this->belongsTo(Reservation::class, 'replaces_reservation_id');
    }

    public function replacements()
    {
        return $this->hasMany(Reservation::class, 'replaces_reservation_id');
    }

    public function scopeNotCancelled(Builder $query): void
    {
        $query->whereNull('cancelled_at');
    }
}
