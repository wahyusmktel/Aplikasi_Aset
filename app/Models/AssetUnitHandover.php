<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssetUnitHandover extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_number',
        'handover_date',
        'from_user_id',
        'from_employee_id',
        'from_name',
        'from_position',
        'to_employee_id',
        'to_name',
        'to_position',
        'to_department_id',
        'to_person_in_charge_id',
        'headmaster_employee_id',
        'headmaster_name',
        'headmaster_position',
        'notes',
    ];

    protected $casts = [
        'handover_date' => 'date',
    ];

    public function assets()
    {
        return $this->belongsToMany(Asset::class, 'asset_unit_handover_items')
            ->withPivot('quantity')
            ->withTimestamps();
    }

    public function fromUser()
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    public function fromEmployee()
    {
        return $this->belongsTo(Employee::class, 'from_employee_id');
    }

    public function toEmployee()
    {
        return $this->belongsTo(Employee::class, 'to_employee_id');
    }

    public function toDepartment()
    {
        return $this->belongsTo(Department::class, 'to_department_id');
    }

    public function toPersonInCharge()
    {
        return $this->belongsTo(PersonInCharge::class, 'to_person_in_charge_id');
    }

    public function headmasterEmployee()
    {
        return $this->belongsTo(Employee::class, 'headmaster_employee_id');
    }
}
