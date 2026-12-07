<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use HasFactory, Notifiable;
    
    protected $table = 'employees';
    protected $fillable = [
        'name', 'position', 'email', 'pin_code', 'allow_remote_punch',
    ];

    protected $casts = [
        'allow_remote_punch' => 'boolean',
    ];

    protected $hidden = [
        'pin_code', 'remember_token',
    ];

    public function check()
    {
        return $this->hasMany(Check::class, 'emp_id');
    }

    public function attendance()
    {
        return $this->hasMany(Attendance::class, 'emp_id');
    }

    public function latetime()
    {
        return $this->hasMany(Latetime::class, 'emp_id');
    }

    public function leave()
    {
        return $this->hasMany(Leave::class, 'emp_id');
    }

    public function overtime()
    {
        return $this->hasMany(Overtime::class, 'emp_id');
    }

    public function schedules()
    {
        return $this->belongsToMany(Schedule::class, 'schedule_employees', 'emp_id', 'schedule_id');
    }


    

}
