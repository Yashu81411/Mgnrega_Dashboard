<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MgnregaPerformance;
use App\Models\District;
use Illuminate\Support\Facades\DB;
use Stevebauman\Location\Facades\Location;
use Illuminate\Support\Facades\Http;

class MgnregaController extends Controller
{

    public function index(Request $request){
        $states = District::select('state_name')->distinct()->orderBy('state_name')->get();
        $years = MgnregaPerformance::select('fin_year')->distinct()->orderBy('fin_year', 'desc')->get();
        $districts = District::select('district_name')->distinct()->orderBy('district_name', 'asc')->get();

        $location = $this->getIpInfo();
        $city = $location['city'] ?? 'Unknown';
        $detectedState = $location['area'] ?? 'Unknown';
        return view('welcome',compact('states', 'years', 'districts', 'city', 'detectedState'));
    }


    private function getIpInfo()
    {
        $ip = null;
        $deep_detect = TRUE;

        if (filter_var($ip, FILTER_VALIDATE_IP) === FALSE) {
            $ip = $_SERVER["REMOTE_ADDR"];
            if ($deep_detect) {
                if (filter_var(@$_SERVER['HTTP_X_FORWARDED_FOR'], FILTER_VALIDATE_IP))
                    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
                if (filter_var(@$_SERVER['HTTP_CLIENT_IP'], FILTER_VALIDATE_IP))
                    $ip = $_SERVER['HTTP_CLIENT_IP'];
            }
        }

                // Localhost fix
        if (in_array($ip, ['127.0.0.1', '::1'])) {
            $ip = '223.185.54.83'; // your public/fallback IP
        }

        $json = @file_get_contents("http://ip-api.com/json/" . $ip);
        $data_json = json_decode($json, true);

        $country = @$data_json['country'];
        $city = @$data_json['city'];
        $area = @$data_json['regionName'];
        $code = @$data_json['countryCode'];
        $long = @$data_json['lon'];
        $lat = @$data_json['lat'];

        $data['country'] = $country;
        $data['city'] = $city;
        $data['area'] = $area;
        $data['code'] = $code;
        $data['long'] = $long;
        $data['lat'] = $lat;
        $data['ip'] = request()->ip();
        $data['time'] = date('d-m-Y h:i:s A');


        return $data;
    }


    public function getDistrictsByState(Request $request)
    {
        $districts = District::where('state_name', $request->state)->select('district_name')->orderBy('district_name')->get();
        return response()->json($districts);
    }

public function showPerformance(Request $request)
{

    $validated = $request->validate([
        'state' => 'required',
        'district' => 'required',
        'year' => 'required',
    ]);

    $performance = MgnregaPerformance::join('districts', 'districts.id', '=', 'mgnrega_performance.district_id')
        ->where('districts.state_name', $request->state)
        ->where('districts.district_name', $request->district)
        ->where('mgnrega_performance.fin_year', $request->year)
        ->select(
            'districts.id as district_id',
            'districts.state_name',
            'districts.district_name',
            'mgnrega_performance.fin_year',
            'mgnrega_performance.total_jobcards_issued as job_cards',
            'mgnrega_performance.total_active_workers as active_workers',
            'mgnrega_performance.total_households_worked as households_worked',
            'mgnrega_performance.total_expenditure as expenditure',
            'mgnrega_performance.total_individuals_worked as individuals_worked',
            'mgnrega_performance.avg_days_of_employment as avg_days',
            'mgnrega_performance.approved_labour_budget as budget',
            'mgnrega_performance.percent_payments_within_15_days',
            'mgnrega_performance.number_of_completed_works',
            'mgnrega_performance.total_works_takenup',
            'mgnrega_performance.women_persondays'

        )
        ->first();

    if (!$performance) {
        return back()->with('error', 'No data found for the selected filters.');
    }

    $performance->budget_utilized = $performance->budget > 0
        ? round(($performance->expenditure / $performance->budget) * 100, 2)
        : 0;
    $performance->remaining_budget = $performance->budget - $performance->expenditure;

    $performance->payments_on_time = round($performance->percent_payments_within_15_days, 2);

    $performance->completed_projects = $performance->total_works_takenup > 0
        ? round(($performance->number_of_completed_works / $performance->total_works_takenup) * 100, 2)
        : 0;

    return view('performance', compact('performance'));
}


public function show(Request $request, $district_id)
{

    $month = $request->query('month');
    // dd($district_id, $month);
    $query = DB::table('mgnrega_performance')
        ->join('districts', 'mgnrega_performance.district_id', '=', 'districts.id')
        ->select(
            'districts.district_name',
            'districts.state_name',
            'mgnrega_performance.fin_year',
            'mgnrega_performance.total_jobcards_issued as job_cards',
            'mgnrega_performance.total_active_workers as active_workers',
            'mgnrega_performance.total_households_worked as households_worked',
            'mgnrega_performance.total_expenditure as expenditure',
            'mgnrega_performance.total_individuals_worked as individuals_worked',
            'mgnrega_performance.avg_days_of_employment as avg_days',
            'mgnrega_performance.approved_labour_budget as budget',
            'mgnrega_performance.district_id',
            'mgnrega_performance.total_individuals_worked',
            'mgnrega_performance.percent_payments_within_15_days',
            'mgnrega_performance.number_of_completed_works',
            'mgnrega_performance.total_works_takenup',
            'mgnrega_performance.women_persondays'

        )
        ->where('districts.id', $district_id);

    if ($month) {
        $query->where('mgnrega_performance.month', $month);
    }

    $performance = $query->first();

    if (!$performance) {
        return redirect()->route('index')->with('error', 'No performance data found for this district.');
    }

    $performance->budget_utilized = $performance->budget > 0
        ? round(($performance->expenditure / $performance->budget) * 100, 2)
        : 0;
    $performance->remaining_budget = $performance->budget - $performance->expenditure;

    $performance->payments_on_time = round($performance->percent_payments_within_15_days, 2);

    $performance->completed_projects = $performance->total_works_takenup > 0
        ? round(($performance->number_of_completed_works / $performance->total_works_takenup) * 100, 2)
        : 0;


    return view('performance', compact('performance'));
}

}
