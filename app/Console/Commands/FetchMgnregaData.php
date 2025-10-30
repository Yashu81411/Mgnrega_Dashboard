<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\District;
use App\Models\MgnregaPerformance;
use Illuminate\Support\Facades\DB;


class FetchMgnregaData extends Command
{
    protected $signature = 'fetch:mgnrega {state} {fin_year}';
    protected $description = 'Fetch full MGNREGA performance data from data.gov.in API';

    public function handle()
    {
        $state = strtoupper($this->argument('state'));
        $finYear = $this->argument('fin_year');
        $apiKey = '579b464db66ec23bdd000001cdd3946e44ce4aad7209ff7b23ac571b';

        $this->info("Fetching MGNREGA data for {$state} ({$finYear})");
        $this->info(str_repeat('-', 60));

        $offset = 0;
        $limit = 10;
        $totalFetched = 0;
        $startTime = microtime(true);

        $checkpointFile = storage_path("mgnrega_offset_{$state}_{$finYear}.txt");
        if (file_exists($checkpointFile)) {
            $offset = (int) file_get_contents($checkpointFile);
            $this->warn(" Resuming from saved offset: {$offset}");
        }

        while (true) {
            $url = 'https://api.data.gov.in/resource/ee03643a-ee4c-48c2-ac30-9f2ff26ab722';
            $response = Http::timeout(60)
                ->retry(5, 2000)
                ->get($url, [
                'api-key' => $apiKey,
                'format' => 'json',
                'limit' => $limit,
                'offset' => $offset,
                'filters[state_name]' => $state,
                'filters[fin_year]' => $finYear,
            ]);

            if (!$response->successful()) {
                $this->warn("Failed at offset {$offset}, skipping...");
                $offset += $limit;
                continue;
            }

            $data = $response->json();
            $records = $data['records'] ?? [];

            if (empty($records)) {
                $this->info("No more records found. Total fetched: {$totalFetched}");
                break;
            }

            $batchData = [];
            foreach ($records as $row) {
                $district = District::firstOrCreate(
                    ['district_code' => $row['district_code'] ?? null],
                    [
                        'state_code' => $row['state_code'] ?? null,
                        'state_name' => $row['state_name'] ?? null,
                        'district_name' => $row['district_name'] ?? null,
                    ]
                );

                $batchData[] = [
                    'district_id' => $district->id,
                    'fin_year' => $row['fin_year'] ?? null,
                    'month' => $row['month'] ?? null,
                    'approved_labour_budget' => $row['Approved_Labour_Budget'] ?? 0,
                    'avg_wage_rate' => $row['Average_Wage_rate_per_day_per_person'] ?? 0,
                    'avg_days_of_employment' => $row['Average_days_of_employment_provided_per_Household'] ?? 0,
                    'total_households_worked' => $row['Total_Households_Worked'] ?? 0,
                    'total_individuals_worked' => $row['Total_Individuals_Worked'] ?? 0,
                    'total_expenditure' => $row['Total_Exp'] ?? 0,
                    'wages' => $row['Wages'] ?? 0,
                    'women_persondays' => $row['Women_Persondays'] ?? 0,
                    'remarks' => $row['Remarks'] ?? null,
                    'differently_abled_persons_worked' => $row['Differently_abled_persons_worked'] ?? 0,
                    'material_and_skilled_wages' => $row['Material_and_skilled_Wages'] ?? 0,
                    'number_of_completed_works' => $row['Number_of_Completed_Works'] ?? 0,
                    'number_of_gps_with_nil_exp' => $row['Number_of_GPs_with_NIL_exp'] ?? 0,
                    'number_of_ongoing_works' => $row['Number_of_Ongoing_Works'] ?? 0,
                    'persondays_central_liability' => $row['Persondays_of_Central_Liability_so_far'] ?? 0,
                    'sc_persondays' => $row['SC_persondays'] ?? 0,
                    'sc_workers' => $row['SC_workers_against_active_workers'] ?? 0,
                    'st_persondays' => $row['ST_persondays'] ?? 0,
                    'st_workers' => $row['ST_workers_against_active_workers'] ?? 0,
                    'total_admin_expenditure' => $row['Total_Adm_Expenditure'] ?? 0,
                    'total_active_jobcards' => $row['Total_No_of_Active_Job_Cards'] ?? 0,
                    'total_active_workers' => $row['Total_No_of_Active_Workers'] ?? 0,
                    'total_households_100_days' => $row['Total_No_of_HHs_completed_100_Days_of_Wage_Employment'] ?? 0,
                    'total_jobcards_issued' => $row['Total_No_of_JobCards_issued'] ?? 0,
                    'total_workers' => $row['Total_No_of_Workers'] ?? 0,
                    'total_works_takenup' => $row['Total_No_of_Works_Takenup'] ?? 0,
                    'percent_category_b_works' => $row['percent_of_Category_B_Works'] ?? 0,
                    'percent_agri_allied_exp' => $row['percent_of_Expenditure_on_Agriculture_Allied_Works'] ?? 0,
                    'percent_nrm_exp' => $row['percent_of_NRM_Expenditure'] ?? 0,
                    'percent_payments_within_15_days' => $row['percentage_payments_gererated_within_15_days'] ?? 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            DB::beginTransaction();

            try {
                DB::table('mgnrega_performance')->upsert(
                    $batchData,
                    ['district_id', 'fin_year', 'month'],
                    array_diff(array_keys($batchData[0]), ['district_id', 'fin_year', 'month', 'created_at'])
                );

                DB::commit();
                file_put_contents($checkpointFile, $offset);

            } catch (\Exception $e) {
                DB::rollBack();
                $this->error("Upsert failed: " . $e->getMessage());
            }

            $totalFetched += count($records);
            $offset += $limit;

            $elapsed = round(microtime(true) - $startTime, 2);
            $this->info("Fetched {$totalFetched} records so far... ⏱ {$elapsed}s");

            if (count($records) < $limit) {
                $this->info("All records fetched successfully. Total: {$totalFetched}");
                break;
            }

            usleep(rand(300000, 700000));
        }

        $this->info(str_repeat('-', 60));
        $this->info("Done! Total records fetched: {$totalFetched}");
        $this->info("Total time: " . round(microtime(true) - $startTime, 2) . " seconds");
    }
}
