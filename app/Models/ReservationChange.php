<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservationChange extends Model
{
    protected $table = 'reservation_change';

    const UPDATED_AT = null;

    protected $fillable = [
        'reservation_id',
        'staff_id',
        'change_type',
        'before_values',
        'after_values',
    ];

    protected function casts(): array
    {
        return [
            'before_values' => 'array',
            'after_values' => 'array',
        ];
    }

    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }
}
