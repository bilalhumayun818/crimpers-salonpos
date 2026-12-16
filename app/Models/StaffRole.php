<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToBranch;

class StaffRole extends Model
{
    use BelongsToBranch;

    protected $fillable = ['name', 'description', 'employee_type', 'permissions', 'email', 'mobile_number', 'password', 'branch_id'];

    protected $casts = [
        'name' => \App\Casts\FlexibleEncryption::class,
        'description' => \App\Casts\FlexibleEncryption::class,
        'permissions' => \App\Casts\EncryptedArray::class,
    ];

    public function staff()
    {
        return $this->hasMany(Staff::class);
    }

    public function users()
    {
        return $this->hasMany(User::class, 'staff_role_id');
    }

    public function getEmployeeTypeLabelAttribute(): ?string
    {
        if (!$this->employee_type) {
            return null;
        }

        $types = config('crm.employee_types', []);
        return $types[$this->employee_type] ?? $this->employee_type;
    }
}
