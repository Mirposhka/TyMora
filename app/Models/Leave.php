<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Leave extends Model
{
    protected $fillable = ['uid', 'emp_id', 'state', 'leave_time', 'leave_date', 'status', 'type', 'source', 'punch_ip'];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'emp_id');
    }
}
