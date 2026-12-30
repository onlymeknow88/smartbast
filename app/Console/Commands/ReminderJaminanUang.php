<?php

namespace App\Console\Commands;

use App\Models\Project;
use Illuminate\Console\Command;
use App\Models\MasterLookupValue;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\View;

class ReminderJaminanUang extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:reminder-jaminan-uang';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command Reminder Jaminan Uang Muka / Jaminan Pelaksanaan';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Calculate date range for 2-3 months ahead
        $twoMonthsAhead = now()->addMonths(2);
        $threeMonthsAhead = now()->addMonths(3);

        // Fetch projects with eager loading
        // $projects = Project::with([
        //     'beritaAcara' => function ($query) {
        //         $query->select('id', 'project_id', 'DocNum'); // Select only necessary fields from beritaAcara
        //     },
        //     'beritaAcara.beritaAcaraApp' => function ($query) {
        //         $query->select('id', 'berita_acara_id', 'ApprovalStatus'); // Select only necessary fields from beritaAcaraApp
        //     },
        //     // 'getConcatenatedPONums'
        // ])
        //     ->where(function ($query) use ($twoMonthsAhead, $threeMonthsAhead) {
        //         // Check ExecutionTimeEnd
        //         $query->whereBetween('ExecutionTimeEnd', [$twoMonthsAhead, $threeMonthsAhead])
        //             ->orWhere('ExecutionTimeEnd', '>', now());
        //     })
        //     ->orWhere(function ($query) use ($twoMonthsAhead, $threeMonthsAhead) {
        //         // Check DpValidityPeriodEnd
        //         $query->whereBetween('DpValidityPeriodEnd', [$twoMonthsAhead, $threeMonthsAhead])
        //             ->orWhere('DpValidityPeriodEnd', '>', now());
        //     })
        //     ->orWhere(function ($query) use ($twoMonthsAhead, $threeMonthsAhead) {
        //         // Check ValidityPeriodGuaranteeEnd
        //         $query->whereBetween('ValidityPeriodGuaranteeEnd', [$twoMonthsAhead, $threeMonthsAhead])
        //             ->orWhere('ValidityPeriodGuaranteeEnd', '>', now());
        //     })
        //     ->get();

        $projects = Project::with([
            'beritaAcara' => function ($query) {
                $query->select('id', 'project_id', 'DocNum');
            },
            'beritaAcara.beritaAcaraApp' => function ($query) {
                $query->select('id', 'berita_acara_id', 'ApprovalStatus');
            },
            'beritaAcara.beritaAcaraApp.baAppWfs' => function ($query) {
                $query->select('id', 'ba_app_id', 'ApprovalLevel', 'Approver')
                    ->where('ApprovalLevel', 'DeptHead'); // Filters baAppWfs to DeptHead only
            },
            'projectPos' => function ($query) {
                $query->select('id', 'project_id', 'PONum');
            }
        ])
            ->select('projects.*')
            ->selectSub(function ($query) {
                $query->from('project_pos')
                    ->whereColumn('project_id', 'projects.id')
                    ->selectRaw('GROUP_CONCAT(PONum SEPARATOR ", ")');
            }, 'PONumConcat')
            ->selectSub(function ($query) {
                $query->from('berita_acaras')
                     ->join('ba_apps', 'berita_acaras.id', '=', 'ba_apps.berita_acara_id')
                     ->join('ba_app_wfs', 'ba_apps.id', '=', 'ba_app_wfs.ba_app_id')
                     ->whereColumn('berita_acaras.project_id', 'projects.id')
                     ->whereIn('ba_app_wfs.ApprovalLevel', ['Checker', 'Depthead', 'Divhead'])
                     ->selectRaw('GROUP_CONCAT(DISTINCT ba_app_wfs.Approver SEPARATOR "; ")');
            }, 'ApproverConcat') // Now ensures unique emails
            // ->where(function ($query) use ($twoMonthsAhead, $threeMonthsAhead) {
            //     $query->whereBetween('ExecutionTimeEnd', [$twoMonthsAhead, $threeMonthsAhead])
            //         ->orWhere('ExecutionTimeEnd', '>', now());
            // })
            ->orWhere(function ($query) use ($twoMonthsAhead, $threeMonthsAhead) {
                $query->whereBetween('DpValidityPeriodEnd', [$twoMonthsAhead, $threeMonthsAhead])
                    ->orWhere('DpValidityPeriodEnd', '>', now());
            })
            // ->orWhere(function ($query) use ($twoMonthsAhead, $threeMonthsAhead) {
            //     $query->whereBetween('ValidityPeriodGuaranteeEnd', [$twoMonthsAhead, $threeMonthsAhead])
            //         ->orWhere('ValidityPeriodGuaranteeEnd', '>', now());
            // })
            ->get();

            // dd($projects);

        if ($projects->isEmpty()) {
            $this->info('No projects nearing expiration.');
            return;
        }

        // Process each project and send reminders
        foreach ($projects as $project) {
            $this->info("Processing project: {$project->ProjectName}");

            // Skip if no related BeritaAcara exists
            if ($project->beritaAcara->isEmpty()) {
                $this->error("Skipping project: {$project->ProjectName} (No BeritaAcara found)");
                continue;
            }

            // Find the first approved BeritaAcara
            $approvedBeritaAcara = $project->beritaAcara->first(function ($ba) {
                return $ba->beritaAcaraApp && $ba->beritaAcaraApp->ApprovalStatus === 'Approved';
            });

            // Skip if no approved BeritaAcara found
            if (!$approvedBeritaAcara) {
                $this->error("Skipping project: {$project->ProjectName} (No approved BeritaAcara found)");
                continue;
            }

            $this->info("Sending reminder for project: {$project->ProjectName}");

            // Modify DocNum string
            $modifiedString = str_replace('/', '', $approvedBeritaAcara->DocNum);

            $formattedIDR2 = number_format($project->ProjectValue, 0, ',', '.');
            $nilaiPekerjaan = $formattedIDR2;
            $terbilangNilaiPekerjaan = convertIDRToWords(convertToInteger($nilaiPekerjaan));

            $formattedIDR2 = number_format($project->DpValue, 0, ',', '.');
            $nilaiJaminan = $formattedIDR2;
            $terbilangNilaiJaminan = convertIDRToWords(convertToInteger($nilaiJaminan));

            // Render email body using a Blade view
            $msgBody = View::make('email.reminder.jaminan_uang', [
                'project' => $project,
                'nilai_pekerjaan' =>  $nilaiPekerjaan,
                'nilai_pekerjaan_terbilang' => $terbilangNilaiPekerjaan,
                'nilai_jaminan' => $nilaiJaminan,
                'nilai_jaminan_terbilang' => $terbilangNilaiJaminan
            ])->render();

            // Define recipients (to and cc)
            $groupTo = $project->ApproverConcat;
            $groupCC = MasterLookupValue::where('Group', 'SendGroup')->where('Text', 'GroupCC')->first()->Value;


            // Prepare data for the notification
            $data = [
                'Title' => 'Reminder:  Jaminan Uang Muka/Jaminan Pelaksanaan - PT '. $project->vendor->VendorName .' | PO '.$project->PONumConcat ,
                'AttchmentPath' => '',
                'AttchmentName' => '',
                'MsgBody' => $msgBody,
                'SendTo' => $groupTo,
                'SendCC' => $groupCC,
                'Key' => setting('power_automate_notification_key'), // Key for security
            ];

            // Log the data for debugging (optional)
            $this->info("Notification data prepared: " . json_encode($data));

            // Send the notification via HTTP POST request
            $url = setting('power_automate_reminder');


            if (! app()->environment('production')) {
                $this->info("Non-production ({$this->laravel->environment()}): skip reminder for project: {$project->ProjectName}");
                continue;
            }

            try {
                $response = Http::post($url, $data);

                if ($response->successful()) {
                    $this->info("Reminder sent successfully for project: {$project->ProjectName}");
                } else {
                    $this->error("Failed to send reminder for project: {$project->ProjectName}. Response: " . $response->body());
                }
            } catch (\Exception $e) {
                $this->error("Error sending reminder for project: {$project->ProjectName}. Exception: " . $e->getMessage());
            }
        }

        $this->info('Reminders processed successfully.');
    }
}
