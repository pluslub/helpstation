<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Memo extends Model
{
    protected $table = 'memo';

    protected $fillable = [
        'date',
        'start_time',
        'end_time',
        'content',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
        ];
    }

    public function staff()
    {
        return $this->belongsToMany(Staff::class, 'memo_staff');
    }

    public function creator()
    {
        return $this->belongsTo(Staff::class, 'created_by');
    }
}
