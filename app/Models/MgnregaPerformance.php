<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MgnregaPerformance extends Model
{
    use HasFactory;

    protected $table = 'mgnrega_performance';

    protected $fillable = [
        'district_id',
        'fin_year',
        'month',
        'approved_labour_budget',
        'avg_wage_rate',
        'avg_days_of_employment',
        'total_households_worked',
        'total_individuals_worked',
        'total_expenditure',
        'wages',
        'women_persondays',
        'remarks',
        'differently_abled_persons_worked',
        'material_and_skilled_wages',
        'number_of_completed_works',
        'number_of_gps_with_nil_exp',
        'number_of_ongoing_works',
        'persondays_central_liability',
        'sc_persondays',
        'sc_workers',
        'st_persondays',
        'st_workers',
        'total_admin_expenditure',
        'total_active_jobcards',
        'total_active_workers',
        'total_households_100_days',
        'total_jobcards_issued',
        'total_workers',
        'total_works_takenup',
        'percent_category_b_works',
        'percent_agri_allied_exp',
        'percent_nrm_exp',
        'percent_payments_within_15_days',
    ];

    // Relation: One performance record belongs to a district
    public function district()
    {
        return $this->belongsTo(District::class);
    }
}
