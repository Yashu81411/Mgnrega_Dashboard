<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class District extends Model
{
    use HasFactory;

    protected $table = 'districts';

    protected $fillable = [
        'district_code',
        'district_name',
        'state_code',
        'state_name',
    ];

    // Relation: One district has many performance records
    public function performances()
    {
        return $this->hasMany(MgnregaPerformance::class);
    }
}
