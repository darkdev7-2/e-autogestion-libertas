<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceLocationOffering extends Model
{
    public $timestamps = false;

    protected $fillable = ['service', 'vehicle_type'];
}
