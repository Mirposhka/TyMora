<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    protected $fillable = ['slug', 'time_in', 'time_out', 'grace_minutes'];

    protected $casts = [
        'grace_minutes' => 'integer',
    ];

    public function getRouteKeyName()
    {
        return 'slug';
    }

    public function employees()
    {
        return $this->belongsToMany(Employee::class, 'schedule_employees', 'schedule_id', 'emp_id');
    }

    public function isLate(string $logDate, string $logTime): bool
    {
        $actualAt = Carbon::parse($logDate . ' ' . $logTime);
        $cutoff = Carbon::parse($logDate . ' ' . $this->time_in)->addMinutes((int) $this->grace_minutes);

        return $actualAt->gt($cutoff);
    }

    public function lateDuration(string $logDate, string $logTime): ?string
    {
        if (!$this->isLate($logDate, $logTime)) {
            return null;
        }

        $actualAt = Carbon::parse($logDate . ' ' . $logTime);
        $scheduledIn = Carbon::parse($logDate . ' ' . $this->time_in);

        return $scheduledIn->diff($actualAt)->format('%H:%I:%S');
    }
}
