<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminScheduleHoliday extends Model
{
    protected $table = 'schedule_holidays';
    protected $fillable = ['session_date', 'reason'];
    protected $casts = ['session_date' => 'date'];

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(AdminRecord::class, 'schedule_id');
    }
}
