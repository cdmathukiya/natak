<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    public const DEFAULT_ROLES = [
        "હેમેન્દ્ર - માસ્ટરજી",
        "પરાગ - મજદૂર 1",
        "શૈલેષ - ઇન્ટલેક્ચ્યુઅલ",
        "અરુણ - દુભાષી",
        "સુરેશ - નેતા",
        "મહેશ - મદ્રાસી",
        "પાર્થ - પંડિત",
        "ગૌરાંગ - મજદૂર 3",
        "દિગ્વિજય - સમાજસેવક",
        "લલિત - મજદૂર 2",
    ];

    protected $guarded = [];
}
