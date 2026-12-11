<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BillingFamily extends Model
{
    public $timestamps = false;
    protected $fillable = ['name'];
}
