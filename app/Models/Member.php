<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    public const DEFAULT_ROLES = [
        'HEMENDRA',
        'PARAG',
        'ARUN',
        'SHAILESH',
        'PARTH',
        'SURESH',
        'DIGVIJAY',
        'MAHESH',
        'GAURANG',
        'LALIT',
    ];

    protected $guarded = [];
}
