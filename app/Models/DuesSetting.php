<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class DuesSetting extends Model
{
    public const DEFAULT_AMOUNT = '50000.00';

    public $timestamps = false;
    protected $fillable = ['amount', 'start_month', 'interval_months', 'issue_day', 'due_day', 'automatic'];
    protected $casts = ['start_month' => 'date', 'automatic' => 'boolean'];

    public function periodFor(Carbon $date): ?Carbon
    {
        $months = ($date->year - $this->start_month->year) * 12 + $date->month - $this->start_month->month;
        if ($months < 0) return null;

        return $date->copy()->startOfMonth()->subMonths($months % $this->interval_months);
    }
}
