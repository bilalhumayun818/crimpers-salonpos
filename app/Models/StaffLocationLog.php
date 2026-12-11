<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffLocationLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'staff_id',
        'user_id',
        'branch_id',
        'logged_at',
        'latitude',
        'longitude',
        'location_address',
        'location_missing',
        'location_status',
        'login_source',
    ];

    protected $casts = [
        'logged_at' => 'datetime',
        'latitude' => 'float',
        'longitude' => 'float',
        'location_missing' => 'boolean',
    ];

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

