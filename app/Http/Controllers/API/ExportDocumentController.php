<?php

namespace App\Http\Controllers\API;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\BaApp;
use App\Models\BaAppWf;
use App\Models\BeritaAcara;
use App\Models\Project;
use App\Models\ProjectPO;
use App\Models\WorksheetBa;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class ExportDocumentController extends Controller
{
    public function exportPDF($id)
    {
        // Fetch Berita Acara by ID with worksheetBa
        $beritaAcara = BeritaAcara::with([
            'worksheetBa' => function ($query) {
                $query->select(
                    'id',
                    'berita_acara_id',
                    'PONum',
                    'Invoice'
                );
            },
        ])->find($id);

        // Check if Berita Acara exists
        if (! $beritaAcara) {
            return response()->json(['error' => 'Berita Acara not found'], 404);
        }

        // Fetch the project with related data
        $project = Project::with('projectPos')->where('id', $beritaAcara->project_id)->first();

        // Check if the project exists
        if (! $project) {
            return response()->json(['error' => 'Project not found'], 404);
        }

        // Calculate Nilai PO
        $totalMatchedValue = 0;
        if ($beritaAcara->worksheetBa && $beritaAcara->worksheetBa->isNotEmpty()) {
            $worksheetPONums = $beritaAcara->worksheetBa->pluck('PONum')->unique()->filter()->toArray();
            if (!empty($worksheetPONums)) {
                $totalMatchedValue = ProjectPO::where('project_id', $beritaAcara->project_id)
                    ->whereIn('PONum', $worksheetPONums)
                    ->sum('TotalValue');
            }
        }

        // Fallback to ProjectValue if no worksheetBa or totalMatchedValue is 0
        if ($totalMatchedValue == 0) {
            $totalMatchedValue = $project->ProjectValue;
        }

        // Format values and convert to words
        $formattedIDR = number_format($beritaAcara->ProgressValue, 0, ',', '.');
        $nilaiTagihan = $formattedIDR;
        $terbilangNilaiTagihan = convertIDRToWords(convertToInteger($nilaiTagihan));

        $formattedIDR2 = number_format($totalMatchedValue, 0, ',', '.');
        $nilaiPekerjaan = $formattedIDR2;
        $terbilangNilaPekerjaan = convertIDRToWords(convertToInteger($nilaiPekerjaan));

        // Add formatted values to project and beritaAcara
        $project['nilaiPekerjaan'] = $nilaiPekerjaan;
        $project['terbilangNilaPekerjaan'] = $terbilangNilaPekerjaan;

        $beritaAcara['nilaiTagihan'] = $nilaiTagihan;
        $beritaAcara['terbilangNilaiTagihan'] = $terbilangNilaiTagihan;

        // Calculate total value of projectPos
        // $nilaiPerkiraan = $project->projectPos->isNotEmpty()
        //     ? number_format($project->projectPos->first()->totalValue, 0, ',', '.')
        //     : '0';
        // $project['TotalValuePO'] = $nilaiPerkiraan;
        // $project['terbilangTotalValuePO'] = convertIDRToWords(convertToInteger($nilaiPerkiraan));

        // Calculate total progress value
        $beritaAcaraProgress = BeritaAcara::where('project_id', $project->id)->get();
        $totalProgressValue = $beritaAcaraProgress->sum('ProgressValue');

        // Calculate cumulative percentage
        $percentageKumulatif = $project->ProjectValue > 0
            ? ($totalProgressValue / $project->ProjectValue) * 100
            : 0;

        // Fetch related BaApp and BaAppWf
        $baApps = BaApp::where('berita_acara_id', $beritaAcara->id)->first();
        $baAppWfs = $baApps
            ? BaAppWf::where('ba_app_id', $baApps->id)
            ->where('Action', 'APP')
            ->orderBy('id', 'asc')
            ->get()
            : collect();

        // $certificateUrl = "https://docapproval.test/check-bast/" . $beritaAcara->id;
        // $qrcode64 = base64_encode(QrCode::format('svg')->size(80)->errorCorrection('H')->generate($certificateUrl));

        $certificateUrl = 'https://smartbast.example.com/check-bast/' . $beritaAcara->id . '/' . $project->key_protect;
        $qrcode64 = base64_encode(QrCode::format('svg')->size(80)->errorCorrection('H')->generate($certificateUrl));

        $poNums = $beritaAcara->worksheetBa ? $beritaAcara->worksheetBa->pluck('PONum')->unique()->filter() : collect();
        $poNumsString = $poNums->isEmpty() ? '-' : $poNums->implode(', ');

        // Generate PDF
        $pdf = Pdf::loadView('pdf', [
            'certificateUrl' => $certificateUrl,
            'qrcode64' => $qrcode64,
            'project' => $project,
            'beritaAcara' => $beritaAcara,
            'percentageKumulatif' => $percentageKumulatif,
            'baApps' => $baApps,
            'baAppWfs' => $baAppWfs,
            'poNumsString' => $poNumsString,
        ]);

        // Output PDF content
        $pdfContent = $pdf->output();
        $base64Pdf = base64_encode($pdfContent); // Encode PDF content to base64

        // Prepare filename
        $filename = 'Berita Acara - ' . $beritaAcara->BAType . ' - ' . $project->ProjectName . '.pdf';

        // $folderPath = 'ApprovalDoc/BAPPBAST/' . date('y') . '/' . $project->VendorId . $project->Abbreviation . '/' . str_replace('/', '', $filename);

        // $apiKey = setting('public_key_approval');

        // $response = Http::attach(
        //     'fileContent',
        //     file_get_contents($file->getPathname()),
        //     $filename
        // )->post($url, [
        //     'apiKey' => $apiKey,
        //     'fileName' => $filename,
        //     'folderPath' => $folderPath,
        // ]);

        // Return response with base64 PDF and filename
        return response()->json(['pdf' => $base64Pdf, 'filename' => $filename], 200);
    }

    // public function tesPDF($id)
    // {
    //     // Fetch Berita Acara by ID
    //     $beritaAcara = BeritaAcara::with([
    //         'worksheetBa' => function ($query) {
    //             $query->select(
    //                 'id',
    //                 'berita_acara_id',
    //                 'PONum',
    //                 'Invoice'
    //             );
    //         },
    //     ])->find($id);

    //     // dd($beritaAcara);

    //     if ($beritaAcara->BAType == 'BAPP') {
    //         // Get PONum from worksheetBa and match with ProjectPO
    //         $matchedProjectPOs = collect();
    //         $totalMatchedValue = 0;

    //         if ($beritaAcara->worksheetBa->isNotEmpty()) {
    //             // Get individual PONums from worksheetBa
    //             $worksheetPONums = $beritaAcara->worksheetBa->pluck('PONum')->toArray();

    //             // Get matching ProjectPOs with TotalValue
    //             $matchedProjectPOs = ProjectPO::where('project_id', $beritaAcara->project_id)
    //                 ->whereIn('PONum', $worksheetPONums)
    //                 ->select('PONum', 'TotalValue')
    //                 ->get();

    //             // Calculate total value from matched ProjectPOs
    //             $totalMatchedValue = $matchedProjectPOs->sum('TotalValue');
    //         }        // Check if Berita Acara exists

    //         // dd($matchedProjectPOs);
    //         if (! $beritaAcara) {
    //             return response()->json(['error' => 'Berita Acara not found'], 404);
    //         }

    //         // Fetch the project with related data
    //         $project = Project::with(['projectPos' => function ($query) {
    //             $query->select(
    //                 'project_id',
    //                 DB::raw('GROUP_CONCAT(PONum SEPARATOR ", ") as concatenated_PONum'),
    //                 DB::raw('SUM(TotalValue) as totalValue')
    //             )->groupBy('project_id');
    //         }])->where('id', $beritaAcara->project_id)->first();

    //         // dd($project);

    //         // Check if the project exists
    //         if (! $project) {
    //             return response()->json(['error' => 'Project not found'], 404);
    //         }

    //         if ($totalMatchedValue == 0) {
    //             $totalMatchedValue = ProjectPO::where('project_id', $beritaAcara->project_id)
    //                 ->sum('TotalValue');
    //         }
    //         // dd($beritaAcara->worksheetBa->toArray());

    //         // Format values and convert to words
    //         $formattedIDR = number_format($beritaAcara->ProgressValue, 0, ',', '.');
    //         $nilaiTagihan = $formattedIDR;
    //         $terbilangNilaiTagihan = convertIDRToWords(convertToInteger($nilaiTagihan));

    //         $formattedIDR2 = number_format($totalMatchedValue ?? 0, 0, ',', '.');
    //         $nilaiPekerjaan = $formattedIDR2;
    //         $terbilangNilaPekerjaan = convertIDRToWords(convertToInteger($nilaiPekerjaan));

    //         // Add formatted values to project and beritaAcara
    //         $project['nilaiPekerjaan'] = $nilaiPekerjaan;
    //         $project['terbilangNilaPekerjaan'] = $terbilangNilaPekerjaan;

    //         $beritaAcara['nilaiTagihan'] = $nilaiTagihan;
    //         $beritaAcara['terbilangNilaiTagihan'] = $terbilangNilaiTagihan;

    //         if ($beritaAcara->BAType == 'BAST' && $project->WithRetency == 1) {
    //             $retency = $project->PercentRetency;
    //         } else {
    //             $retency = 0;
    //         }
    //         $beritaAcara['WorkProgressPercentWithRetency'] = $beritaAcara->WorkProgressPercent - $retency;

    //         $beritaAcara['nilaiTagihanWithRetency'] = number_format($beritaAcara->ProgressValue - ($beritaAcara->ProgressValue * $retency / 100), 0, ',', '.');
    //         $beritaAcara['terbilangNilaiTagihanWithRetency'] = convertIDRToWords(convertToInteger($beritaAcara->ProgressValue - ($beritaAcara->ProgressValue * $retency / 100)));

    //         // Calculate percentage from nilaiTagihan / nilaiPekerjaan * 100
    //         // $persentaseNilaiPeriodik = $totalMatchedValue > 0
    //         //     ? ($beritaAcara->ProgressValue / $totalMatchedValue) * 100
    //         //     : 0;

    //         // Format percentage with 2 decimal places
    //         // $beritaAcara['persentaseNilaiPeriodik'] = number_format($persentaseNilaiPeriodik, 2, '.', '.');

    //         // Calculate total value of projectPos
    //         // $nilaiPerkiraan = $project->projectPos->isNotEmpty()
    //         //     ? number_format($project->projectPos->first()->totalValue, 0, ',', '.')
    //         //     : '0';
    //         // $project['TotalValuePO'] = $nilaiPerkiraan;
    //         // $project['terbilangTotalValuePO'] = convertIDRToWords(convertToInteger($nilaiPerkiraan));

    //         // Calculate total progress value
    //         $beritaAcaraProgress = BeritaAcara::where('project_id', $project->id)->get();
    //         $totalProgressValue = $beritaAcaraProgress->sum('ProgressValue');

    //         // Calculate cumulative percentage
    //         $percentageKumulatif = $project->ProjectValue > 0
    //             ? ($totalProgressValue / $project->ProjectValue) * 100
    //             : 0;

    //         // Fetch related BaApp and BaAppWf
    //         $baApps = BaApp::where('berita_acara_id', $beritaAcara->id)->first();
    //         $baAppWfs = $baApps
    //             ? BaAppWf::where('ba_app_id', $baApps->id)
    //                 ->where('Action', 'APP')
    //                 ->orderBy('id', 'asc')
    //                 ->get()
    //             : collect();

    //         $certificateUrl = 'https://docapproval.test/check-bast/'.$beritaAcara->id.'/'.$project->key_protect;
    //         $qrcode64 = base64_encode(QrCode::format('svg')->size(80)->errorCorrection('H')->generate($certificateUrl));

    //         $pdf = Pdf::loadView('pdf.withoutcontract.bapp', [
    //             'certificateUrl' => $certificateUrl,
    //             'qrcode64' => $qrcode64,
    //             'project' => $project,
    //             'beritaAcara' => $beritaAcara,
    //             'percentageKumulatif' => $percentageKumulatif,
    //             'baApps' => $baApps,
    //             'baAppWfs' => $baAppWfs,
    //         ]);

    //         // Step 4: Download or display the PDF
    //         return $pdf->stream('certificate_with_qrcode.pdf');

    //         // // Pass all necessary data to the view
    //         // return view('pdf.withoutcontract.bapp', compact(
    //         //     'qrcode64',
    //         //     'certificateUrl',
    //         //     'project',
    //         //     'beritaAcara',
    //         //     'totalProgressValue',
    //         //     'percentageKumulatif',
    //         //     'baApps',
    //         //     'baAppWfs',
    //         // ));
    //     } elseif ($beritaAcara->BAType == 'BAST') {
    //         // Check if Berita Acara exists
    //         if (! $beritaAcara) {
    //             return response()->json(['error' => 'Berita Acara not found'], 404);
    //         }

    //         // Calculate total value from Invoice in worksheetBa
    //         $totalMatchedValue = 0;

    //         if ($beritaAcara->worksheetBa && $beritaAcara->worksheetBa->isNotEmpty()) {
    //             // Sum all Invoice values from worksheetBa
    //             $totalMatchedValue = $beritaAcara->worksheetBa->sum(function ($item) {
    //                 return floatval($item->Invoice);
    //             });
    //         }

    //         // Fallback: if no worksheetBa data AND BAType is BAST, use ProgressValue as totalMatchedValue
    //         if ($totalMatchedValue == 0 && $beritaAcara->BAType == 'BAST') {
    //             $totalMatchedValue = $beritaAcara->ProgressValue;
    //         }

    //         // Fetch the project with related data
    //         $project = Project::with(['projectPos' => function ($query) {
    //             $query->select(
    //                 'project_id',
    //                 DB::raw('GROUP_CONCAT(PONum SEPARATOR ", ") as concatenated_PONum'),
    //                 DB::raw('SUM(TotalValue) as totalValue')
    //             )->groupBy('project_id');
    //         }])->where('id', $beritaAcara->project_id)->first();

    //         // Check if the project exists
    //         if (! $project) {
    //             return response()->json(['error' => 'Project not found'], 404);
    //         }

    //         // Format values and convert to words
    //         $formattedIDR = number_format($beritaAcara->ProgressValue, 0, ',', '.');
    //         $nilaiTagihan = $formattedIDR;
    //         $terbilangNilaiTagihan = convertIDRToWords(convertToInteger($nilaiTagihan));

    //         $formattedIDR2 = number_format($totalMatchedValue ?? 0, 0, ',', '.');
    //         $nilaiPekerjaan = $formattedIDR2;
    //         $terbilangNilaPekerjaan = convertIDRToWords(convertToInteger($nilaiPekerjaan));

    //         // Add formatted values to project and beritaAcara
    //         $project['nilaiPekerjaan'] = $nilaiPekerjaan;
    //         $project['terbilangNilaPekerjaan'] = $terbilangNilaPekerjaan;

    //         $beritaAcara['nilaiTagihan'] = $nilaiTagihan;
    //         $beritaAcara['terbilangNilaiTagihan'] = $terbilangNilaiTagihan;

    //         if ($beritaAcara->BAType == 'BAST' && $project->WithRetency == 1) {
    //             $retency = $project->PercentRetency;
    //         } else {
    //             $retency = 0;
    //         }
    //         $beritaAcara['WorkProgressPercentWithRetency'] = $beritaAcara->WorkProgressPercent - $retency;
    //         $beritaAcara['kumulatifProgress'] = $beritaAcara->WorkProgressPercent;
    //         $beritaAcara['nilaiTagihanWithRetency'] = number_format(($project->ProjectValue * ($beritaAcara->WorkProgressPercent - $retency)) / 100, 0, ',', '.');
    //         $beritaAcara['terbilangNilaiTagihanWithRetency'] = convertIDRToWords(convertToInteger(($project->ProjectValue * ($beritaAcara->WorkProgressPercent - $retency)) / 100));

    //         // Calculate percentage from nilaiTagihan / nilaiPekerjaan * 100
    //         // $persentaseNilaiPeriodik = $totalMatchedValue > 0
    //         //     ? ($beritaAcara->ProgressValue / $totalMatchedValue) * 100
    //         //     : 0;

    //         // Format percentage with 2 decimal places
    //         // $beritaAcara['persentaseNilaiPeriodik'] = number_format($persentaseNilaiPeriodik, 2, '.', '.');

    //         // Calculate total value of projectPos
    //         // $nilaiPerkiraan = $project->projectPos->isNotEmpty()
    //         //     ? number_format($project->projectPos->first()->totalValue, 0, ',', '.')
    //         //     : '0';
    //         // $project['TotalValuePO'] = $nilaiPerkiraan;
    //         // $project['terbilangTotalValuePO'] = convertIDRToWords(convertToInteger($nilaiPerkiraan));

    //         // Calculate total progress value
    //         $beritaAcaraProgress = BeritaAcara::where('project_id', $project->id)->get();
    //         $totalProgressValue = $beritaAcaraProgress->sum('ProgressValue');

    //         // Calculate cumulative percentage
    //         $percentageKumulatif = $project->ProjectValue > 0
    //             ? ($totalProgressValue / $project->ProjectValue) * 100
    //             : 0;

    //         // Fetch related BaApp and BaAppWf
    //         $baApps = BaApp::where('berita_acara_id', $beritaAcara->id)->first();
    //         $baAppWfs = $baApps
    //             ? BaAppWf::where('ba_app_id', $baApps->id)
    //                 ->where('Action', 'APP')
    //                 ->orderBy('id', 'asc')
    //                 ->get()
    //             : collect();

    //         $certificateUrl = 'https://docapproval.test/check-bast/'.$beritaAcara->id.'/'.$project->key_protect;
    //         $qrcode64 = base64_encode(QrCode::format('svg')->size(80)->errorCorrection('H')->generate($certificateUrl));

    //         $pdf = Pdf::loadView('pdf.withcontract.bast', [
    //             'certificateUrl' => $certificateUrl,
    //             'qrcode64' => $qrcode64,
    //             'project' => $project,
    //             'beritaAcara' => $beritaAcara,
    //             'percentageKumulatif' => $percentageKumulatif,
    //             'baApps' => $baApps,
    //             'baAppWfs' => $baAppWfs,
    //         ]);

    //         // Step 4: Download or display the PDF
    //         return $pdf->stream('certificate_with_qrcode.pdf');
    //     }

    // }

    public function tesPDF($id)
    {
        $beritaAcara = BeritaAcara::with([
            'worksheetBa' => function ($query) {
                $query->select(
                    'id',
                    'berita_acara_id',
                    'PONum',
                    'Invoice'
                );
            },
        ])->find($id);

        if (!$beritaAcara) {
            return response()->json(['error' => 'Berita Acara not found'], 404);
        }

        $matchedProjectPOs = collect();
        $totalMatchedValue = 0;

        // Fetch the project with related data
        $project = Project::with('projectPos')->where('id', $beritaAcara->project_id)->first();

        // Check if the project exists
        if (!$project) {
            return response()->json(['error' => 'Project not found'], 404);
        }

        $baApps = BaApp::where('berita_acara_id', $beritaAcara->id)->first();

        if ($baApps) {
            $baApps->ensureApproversLoaded();
        }

        $baAppWfs = $baApps
            ? ($baApps->baAppWfs && $baApps->baAppWfs->isNotEmpty()
                ? $baApps->baAppWfs
                : BaAppWf::where('ba_app_id', $baApps->id)->whereNull('deleted_at')->orderBy('id', 'asc')->get())
            : collect();

        $customSteps = ($baApps && $baApps->approval_mode === 'CUSTOM')
            ? $baApps->customSteps
            : collect();

        // Calculate total progress value
        $beritaAcaraProgress = BeritaAcara::where('project_id', $project->id)->get();
        $totalProgressValue = $beritaAcaraProgress->sum('ProgressValue');

        // Standardized PO Number and Value logic
        $worksheetBa = $beritaAcara->worksheetBa;
        $poNums = $worksheetBa->pluck('PONum')->filter()->unique()->values();
        $poNumsString = $poNums->isEmpty() ? '-' : $poNums->implode(', ');

        // Calculate Nilai PO from worksheetBa
        $totalMatchedValue = 0;
        if ($poNums->isNotEmpty()) {
            $totalMatchedValue = ProjectPO::where('project_id', $beritaAcara->project_id)
                ->whereIn('PONum', $poNums)
                ->sum('TotalValue');
        }

        // Fallback to ProjectValue if no worksheetBa or totalMatchedValue is 0
        if ($totalMatchedValue == 0) {
            $totalMatchedValue = $project->ProjectValue;
        }

        $currency = $project->Currency ?? 'IDR';
        $rawProgressValue = (float) $beritaAcara->ProgressValue;
        $rawNilaiTagihan = (float) $beritaAcara->NilaiTagihan;

        if ($beritaAcara->BAType == 'BAST') {
            if ($project->WithRetency == 1) {
                $retency = $project->PercentRetency;
            } else {
                $retency = 0;
            }
            $rawNilaiWithRetency = ($project->ProjectValue * ($beritaAcara->WorkProgressPercent - $retency)) / 100;
            $beritaAcara['WorkProgressPercentWithRetency'] = $beritaAcara->WorkProgressPercent - $retency;
            $beritaAcara['kumulatifProgress'] = $beritaAcara->WorkProgressPercent;
            $beritaAcara['nilaiTagihanWithRetency'] = number_format($rawNilaiWithRetency, 0, ',', '.');
            $beritaAcara['terbilangNilaiTagihanWithRetency'] = convertCurrencyToWords($rawNilaiWithRetency, $currency);

            $percentageKumulatif = $project->ProjectValue > 0
                ? ($totalProgressValue / $project->ProjectValue) * 100
                : 0;
        } elseif ($beritaAcara->BAType == 'BAPP') {
            $persentaseNilaiPeriodik = $totalMatchedValue > 0
                ? ($rawProgressValue / $totalMatchedValue) * 100
                : 0;
            $beritaAcara['persentaseNilaiPeriodik'] = number_format($persentaseNilaiPeriodik, 2, '.', '.');

            $nilaiPerkiraan = number_format($totalMatchedValue, 0, ',', '.');
            $project['TotalValuePO'] = $nilaiPerkiraan;
            $project['terbilangTotalValuePO'] = convertCurrencyToWords($totalMatchedValue, $currency);
            $percentageKumulatif = ($totalProgressValue / $project->ProjectValue) * 100;
        }

        $isActiveAdjustment = $beritaAcara->isAdjusmentActive;
        if ($isActiveAdjustment == 1) {
            $baNilaiTagihan = 0;
            if ($beritaAcara->adjusment) {
                $baNilaiTagihan = $beritaAcara->adjusmentMode == 'plus'
                    ? $rawNilaiTagihan + $beritaAcara->adjusment
                    : $rawNilaiTagihan - $beritaAcara->adjusment;
            }

            $beritaAcara['nilaiTagihan'] = number_format($baNilaiTagihan, 0, ',', '.');
            $beritaAcara['terbilangNilaiTagihan'] = convertCurrencyToWords($baNilaiTagihan, $currency);

            $project['nilaiPekerjaan'] = number_format($totalMatchedValue ?? 0, 0, ',', '.');
            $project['terbilangNilaPekerjaan'] = convertCurrencyToWords($totalMatchedValue ?? 0, $currency);

            $TotalPotonganUangMuka = $rawNilaiTagihan * ($beritaAcara->PotonganUangMuka / 100);
            $beritaAcara['TotalPotonganUangMuka'] = number_format($TotalPotonganUangMuka, 0, ',', '.');
            $beritaAcara['terbilangTotalPotonganUangMuka'] = convertCurrencyToWords($TotalPotonganUangMuka, $currency);

            if ($project->WithPotongDiakhir == 1 || $project->WithPotongProposional == 1) {
                $TotalPotonganRetensi = $rawNilaiTagihan * ($beritaAcara->PotonganRetensi / 100);
                $beritaAcara['TotalPotonganRetensi'] = number_format($TotalPotonganRetensi, 0, ',', '.');
                $beritaAcara['terbilangTotalPotonganRetensi'] = convertCurrencyToWords($TotalPotonganRetensi, $currency);
            }

            $nilaiTagihan1 = $rawNilaiTagihan - $TotalPotonganUangMuka - ($TotalPotonganRetensi ?? 0);
            if ($beritaAcara->adjusment) {
                $nilaiTagihan1 = $beritaAcara->adjusmentMode == 'plus'
                    ? $rawNilaiTagihan + $beritaAcara->adjusment
                    : $rawNilaiTagihan - $beritaAcara->adjusment;
            }

            $beritaAcara['NilaiTagihan'] = number_format($nilaiTagihan1 ?? 0, 0, ',', '.');
            $beritaAcara['terbilangNilaiTagihan1'] = convertCurrencyToWords($nilaiTagihan1 ?? 0, $currency);
            $rawCurrentInvoice = (float) ($nilaiTagihan1 ?? 0);
        } else {
            $beritaAcara['nilaiTagihan'] = number_format($rawProgressValue, 0, ',', '.');
            $beritaAcara['terbilangNilaiTagihan'] = convertCurrencyToWords($rawProgressValue, $currency);

            $project['nilaiPekerjaan'] = number_format($totalMatchedValue ?? 0, 0, ',', '.');
            $project['terbilangNilaPekerjaan'] = convertCurrencyToWords($totalMatchedValue ?? 0, $currency);

            $TotalPotonganUangMuka = $rawNilaiTagihan * ($beritaAcara->PotonganUangMuka / 100);
            $beritaAcara['TotalPotonganUangMuka'] = number_format($TotalPotonganUangMuka, 0, ',', '.');
            $beritaAcara['terbilangTotalPotonganUangMuka'] = convertCurrencyToWords($TotalPotonganUangMuka, $currency);

            if ($project->WithPotongDiakhir == 1 || $project->WithPotongProposional == 1) {
                $TotalPotonganRetensi = $rawNilaiTagihan * ($beritaAcara->PotonganRetensi / 100);
                $beritaAcara['TotalPotonganRetensi'] = number_format($TotalPotonganRetensi, 0, ',', '.');
                $beritaAcara['terbilangTotalPotonganRetensi'] = convertCurrencyToWords($TotalPotonganRetensi, $currency);
            }

            $beritaAcara['NilaiTagihan'] = number_format($rawNilaiTagihan, 0, ',', '.');
            $beritaAcara['terbilangNilaiTagihan1'] = convertCurrencyToWords($rawNilaiTagihan, $currency);
            $rawCurrentInvoice = $rawNilaiTagihan;
        }

        $modifiedString = str_replace('/', '', $beritaAcara->DocNum);
        $poNumsString = $beritaAcara->worksheetBa->pluck('PONum')->unique()->filter()->implode(', ');
        $invoicePosition = calculateCumulativeInvoicePosition($beritaAcara, (float) ($totalMatchedValue ?? 0), $rawCurrentInvoice, $currency);

        $documentType = $beritaAcara->BAType == 'BAST' ? 'bast' : 'bapp';
        $viewSuffix = isEnglishProject($project) ? "{$documentType}_en" : $documentType;
        $viewPath = $project->ContractSign == 1
            ? "pdf.withcontract.{$viewSuffix}"
            : "pdf.withoutcontract.{$viewSuffix}";

        $pdf = Pdf::loadView($viewPath, [
            'project' => $project,
            'beritaAcara' => $beritaAcara,
            'percentageKumulatif' => $percentageKumulatif,
            'baApps' => $baApps,
            'baAppWfs' => $baAppWfs,
            'poNumsString' => $poNumsString,
            'invoicePosition' => $invoicePosition,
        ]);

        return $pdf->stream(strtoupper($documentType) . '_' . $modifiedString . '.pdf');
    }

    public function overwritePdf(Request $request)
    {
        try {
            // Validasi input
            $request->validate([
                'idAttach' => 'required|integer',
                'AllAttachment' => 'required|file|mimes:pdf|max:10240', // Max 10MB
                'NameType' => 'nullable|string',
            ]);

            $idAttach = $request->input('idAttach');
            $file = $request->file('AllAttachment');
            $nameType = $request->input('NameType') ?? 'AllAttachment';

            // Cari data terkait idAttach
            $attachment = Attachment::find($idAttach);
            if (! $attachment) {
                return response()->json([
                    'success' => false,
                    'message' => 'Attachment not found',
                ], 404);
            }

            // Ambil info project & beritaAcara dengan null check
            $beritaAcara = BeritaAcara::find($attachment->berita_acara_id);
            if (! $beritaAcara) {
                return response()->json([
                    'success' => false,
                    'message' => 'Berita Acara not found',
                ], 404);
            }

            $project = Project::find($beritaAcara->project_id);
            if (! $project) {
                return response()->json([
                    'success' => false,
                    'message' => 'Project not found',
                ], 404);
            }

            // Siapkan folderPath sesuai pola Anda
            $folderPath = 'ApprovalDoc/BAPPBAST/' . date('y') . '/' . $project->VendorId . $project->Abbreviation . '/' . str_replace('/', '', $beritaAcara->DocNum);

            $url = setting('power_automate_upload_file_sharepoint');
            //  $url = setting('power_automate_upload_file_sharepoint');
            $apiKey = setting('api_key_upload_file_sharepoint');

            $filename = $file->getClientOriginalName();

            // Upload ke SharePoint via Power Automate
            $response = Http::timeout(60)->attach(
                'fileContent',
                file_get_contents($file->getPathname()),
                $filename
            )->post($url, [
                'apiKey' => $apiKey,
                'fileName' => $filename,
                'folderPath' => $folderPath,
            ]);

            if ($response->successful()) {
                // Update database
                $attachment->update([
                    'AttchName' => $filename,
                    'UrlPath' => $response->json('SpUrl') ?? $attachment->UrlPath,
                    'SizeKB' => $response->json('FileSize') ?? round($file->getSize() / 1024, 2),
                    'NameType' => $nameType,
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'PDF berhasil di-overwrite',
                    'url' => $response->json('SpUrl'),
                    'data' => [
                        'attachment_id' => $attachment->id,
                        'filename' => $filename,
                        'size' => $attachment->SizeKB,
                    ],
                ]);
            } else {
                Log::error('SharePoint upload failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Upload ke SharePoint gagal',
                    'error' => $response->body(),
                ], 500);
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error in overwritePdf', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function printPDF($id)
    {
        $attachment = Attachment::where('berita_acara_id', $id)->where('NameType', 'FullApprove')->first();

        if (! $attachment) {
            return ResponseFormatter::error('Attachment not found', 404);
        }

        return ResponseFormatter::success([
            'url' => $attachment->UrlPath,
        ], 'Attachment retrieved successfully');
    }

    // public function tesPDF($id)
    // {
    //     // Fetch Berita Acara by ID
    //     $beritaAcara = BeritaAcara::with([
    //         'worksheetBa' => function ($query) {
    //             $query->select(
    //                 'id',
    //                 'berita_acara_id',
    //                 'PONum',
    //                 'Invoice'
    //             );
    //         },
    //     ])->find($id);

    //     // dd($beritaAcara);

    //     if ($beritaAcara->BAType == 'BAPP') {
    //         // Get PONum from worksheetBa and match with ProjectPO
    //         $matchedProjectPOs = collect();
    //         $totalMatchedValue = 0;

    //         if ($beritaAcara->worksheetBa->isNotEmpty()) {
    //             // Get individual PONums from worksheetBa
    //             $worksheetPONums = $beritaAcara->worksheetBa->pluck('PONum')->toArray();

    //             // Get matching ProjectPOs with TotalValue
    //             $matchedProjectPOs = ProjectPO::where('project_id', $beritaAcara->project_id)
    //                 ->whereIn('PONum', $worksheetPONums)
    //                 ->select('PONum', 'TotalValue')
    //                 ->get();

    //             // Calculate total value from matched ProjectPOs
    //             $totalMatchedValue = $matchedProjectPOs->sum('TotalValue');
    //         }        // Check if Berita Acara exists

    //         // dd($matchedProjectPOs);
    //         if (! $beritaAcara) {
    //             return response()->json(['error' => 'Berita Acara not found'], 404);
    //         }

    //         // Fetch the project with related data
    //         $project = Project::with(['projectPos' => function ($query) {
    //             $query->select(
    //                 'project_id',
    //                 DB::raw('GROUP_CONCAT(PONum SEPARATOR ", ") as concatenated_PONum'),
    //                 DB::raw('SUM(TotalValue) as totalValue')
    //             )->groupBy('project_id');
    //         }])->where('id', $beritaAcara->project_id)->first();

    //         // dd($project);

    //         // Check if the project exists
    //         if (! $project) {
    //             return response()->json(['error' => 'Project not found'], 404);
    //         }

    //         if ($totalMatchedValue == 0) {
    //             $totalMatchedValue = ProjectPO::where('project_id', $beritaAcara->project_id)
    //                 ->sum('TotalValue');
    //         }
    //         // dd($beritaAcara->worksheetBa->toArray());

    //         // Format values and convert to words
    //         $formattedIDR = number_format($beritaAcara->ProgressValue, 0, ',', '.');
    //         $nilaiTagihan = $formattedIDR;
    //         $terbilangNilaiTagihan = convertIDRToWords(convertToInteger($nilaiTagihan));

    //         $formattedIDR2 = number_format($totalMatchedValue ?? 0, 0, ',', '.');
    //         $nilaiPekerjaan = $formattedIDR2;
    //         $terbilangNilaPekerjaan = convertIDRToWords(convertToInteger($nilaiPekerjaan));

    //         // Add formatted values to project and beritaAcara
    //         $project['nilaiPekerjaan'] = $nilaiPekerjaan;
    //         $project['terbilangNilaPekerjaan'] = $terbilangNilaPekerjaan;

    //         $beritaAcara['nilaiTagihan'] = $nilaiTagihan;
    //         $beritaAcara['terbilangNilaiTagihan'] = $terbilangNilaiTagihan;

    //         if ($beritaAcara->BAType == 'BAST' && $project->WithRetency == 1) {
    //             $retency = $project->PercentRetency;
    //         } else {
    //             $retency = 0;
    //         }
    //         $beritaAcara['WorkProgressPercentWithRetency'] = $beritaAcara->WorkProgressPercent - $retency;

    //         $beritaAcara['nilaiTagihanWithRetency'] = number_format($beritaAcara->ProgressValue - ($beritaAcara->ProgressValue * $retency / 100), 0, ',', '.');
    //         $beritaAcara['terbilangNilaiTagihanWithRetency'] = convertIDRToWords(convertToInteger($beritaAcara->ProgressValue - ($beritaAcara->ProgressValue * $retency / 100)));

    //         // Calculate percentage from nilaiTagihan / nilaiPekerjaan * 100
    //         // $persentaseNilaiPeriodik = $totalMatchedValue > 0
    //         //     ? ($beritaAcara->ProgressValue / $totalMatchedValue) * 100
    //         //     : 0;

    //         // Format percentage with 2 decimal places
    //         // $beritaAcara['persentaseNilaiPeriodik'] = number_format($persentaseNilaiPeriodik, 2, '.', '.');

    //         // Calculate total value of projectPos
    //         // $nilaiPerkiraan = $project->projectPos->isNotEmpty()
    //         //     ? number_format($project->projectPos->first()->totalValue, 0, ',', '.')
    //         //     : '0';
    //         // $project['TotalValuePO'] = $nilaiPerkiraan;
    //         // $project['terbilangTotalValuePO'] = convertIDRToWords(convertToInteger($nilaiPerkiraan));

    //         // Calculate total progress value
    //         $beritaAcaraProgress = BeritaAcara::where('project_id', $project->id)->get();
    //         $totalProgressValue = $beritaAcaraProgress->sum('ProgressValue');

    //         // Calculate cumulative percentage
    //         $percentageKumulatif = $project->ProjectValue > 0
    //             ? ($totalProgressValue / $project->ProjectValue) * 100
    //             : 0;

    //         // Fetch related BaApp and BaAppWf
    //         $baApps = BaApp::where('berita_acara_id', $beritaAcara->id)->first();
    //         $baAppWfs = $baApps
    //             ? BaAppWf::where('ba_app_id', $baApps->id)
    //                 ->where('Action', 'APP')
    //                 ->orderBy('id', 'asc')
    //                 ->get()
    //             : collect();

    //         $certificateUrl = 'https://docapproval.test/check-bast/'.$beritaAcara->id.'/'.$project->key_protect;
    //         $qrcode64 = base64_encode(QrCode::format('svg')->size(80)->errorCorrection('H')->generate($certificateUrl));

    //         $pdf = Pdf::loadView('pdf.withoutcontract.bapp', [
    //             'certificateUrl' => $certificateUrl,
    //             'qrcode64' => $qrcode64,
    //             'project' => $project,
    //             'beritaAcara' => $beritaAcara,
    //             'percentageKumulatif' => $percentageKumulatif,
    //             'baApps' => $baApps,
    //             'baAppWfs' => $baAppWfs,
    //         ]);

    //         // Step 4: Download or display the PDF
    //         return $pdf->stream('certificate_with_qrcode.pdf');

    //         // // Pass all necessary data to the view
    //         // return view('pdf.withoutcontract.bapp', compact(
    //         //     'qrcode64',
    //         //     'certificateUrl',
    //         //     'project',
    //         //     'beritaAcara',
    //         //     'totalProgressValue',
    //         //     'percentageKumulatif',
    //         //     'baApps',
    //         //     'baAppWfs',
    //         // ));
    //     } elseif ($beritaAcara->BAType == 'BAST') {
    //         // Check if Berita Acara exists
    //         if (! $beritaAcara) {
    //             return response()->json(['error' => 'Berita Acara not found'], 404);
    //         }

    //         // Calculate total value from Invoice in worksheetBa
    //         $totalMatchedValue = 0;

    //         if ($beritaAcara->worksheetBa && $beritaAcara->worksheetBa->isNotEmpty()) {
    //             // Sum all Invoice values from worksheetBa
    //             $totalMatchedValue = $beritaAcara->worksheetBa->sum(function ($item) {
    //                 return floatval($item->Invoice);
    //             });
    //         }

    //         // Fallback: if no worksheetBa data AND BAType is BAST, use ProgressValue as totalMatchedValue
    //         if ($totalMatchedValue == 0 && $beritaAcara->BAType == 'BAST') {
    //             $totalMatchedValue = $beritaAcara->ProgressValue;
    //         }

    //         // Fetch the project with related data
    //         $project = Project::with(['projectPos' => function ($query) {
    //             $query->select(
    //                 'project_id',
    //                 DB::raw('GROUP_CONCAT(PONum SEPARATOR ", ") as concatenated_PONum'),
    //                 DB::raw('SUM(TotalValue) as totalValue')
    //             )->groupBy('project_id');
    //         }])->where('id', $beritaAcara->project_id)->first();

    //         // Check if the project exists
    //         if (! $project) {
    //             return response()->json(['error' => 'Project not found'], 404);
    //         }

    //         // Format values and convert to words
    //         $formattedIDR = number_format($beritaAcara->ProgressValue, 0, ',', '.');
    //         $nilaiTagihan = $formattedIDR;
    //         $terbilangNilaiTagihan = convertIDRToWords(convertToInteger($nilaiTagihan));

    //         $formattedIDR2 = number_format($totalMatchedValue ?? 0, 0, ',', '.');
    //         $nilaiPekerjaan = $formattedIDR2;
    //         $terbilangNilaPekerjaan = convertIDRToWords(convertToInteger($nilaiPekerjaan));

    //         // Add formatted values to project and beritaAcara
    //         $project['nilaiPekerjaan'] = $nilaiPekerjaan;
    //         $project['terbilangNilaPekerjaan'] = $terbilangNilaPekerjaan;

    //         $beritaAcara['nilaiTagihan'] = $nilaiTagihan;
    //         $beritaAcara['terbilangNilaiTagihan'] = $terbilangNilaiTagihan;

    //         if ($beritaAcara->BAType == 'BAST' && $project->WithRetency == 1) {
    //             $retency = $project->PercentRetency;
    //         } else {
    //             $retency = 0;
    //         }
    //         $beritaAcara['WorkProgressPercentWithRetency'] = $beritaAcara->WorkProgressPercent - $retency;
    //         $beritaAcara['kumulatifProgress'] = $beritaAcara->WorkProgressPercent;
    //         $beritaAcara['nilaiTagihanWithRetency'] = number_format(($project->ProjectValue * ($beritaAcara->WorkProgressPercent - $retencyz1)) / 100, 0, ',', '.');
    //         $beritaAcara['terbilangNilaiTagihanWithRetency'] = convertIDRToWords(convertToInteger($project->ProjectValue - ($beritaAcara->ProgressValue * $retency / 100)));

    //         // Calculate percentage from nilaiTagihan / nilaiPekerjaan * 100
    //         // $persentaseNilaiPeriodik = $totalMatchedValue > 0
    //         //     ? ($beritaAcara->ProgressValue / $totalMatchedValue) * 100
    //         //     : 0;

    //         // Format percentage with 2 decimal places
    //         // $beritaAcara['persentaseNilaiPeriodik'] = number_format($persentaseNilaiPeriodik, 2, '.', '.');

    //         // Calculate total value of projectPos
    //         // $nilaiPerkiraan = $project->projectPos->isNotEmpty()
    //         //     ? number_format($project->projectPos->first()->totalValue, 0, ',', '.')
    //         //     : '0';
    //         // $project['TotalValuePO'] = $nilaiPerkiraan;
    //         // $project['terbilangTotalValuePO'] = convertIDRToWords(convertToInteger($nilaiPerkiraan));

    //         // Calculate total progress value
    //         $beritaAcaraProgress = BeritaAcara::where('project_id', $project->id)->get();
    //         $totalProgressValue = $beritaAcaraProgress->sum('ProgressValue');

    //         // Calculate cumulative percentage
    //         $percentageKumulatif = $project->ProjectValue > 0
    //             ? ($totalProgressValue / $project->ProjectValue) * 100
    //             : 0;

    //         // Fetch related BaApp and BaAppWf
    //         $baApps = BaApp::where('berita_acara_id', $beritaAcara->id)->first();
    //         $baAppWfs = $baApps
    //             ? BaAppWf::where('ba_app_id', $baApps->id)
    //                 ->where('Action', 'APP')
    //                 ->orderBy('id', 'asc')
    //                 ->get()
    //             : collect();

    //         $certificateUrl = 'https://docapproval.test/check-bast/'.$beritaAcara->id.'/'.$project->key_protect;
    //         $qrcode64 = base64_encode(QrCode::format('svg')->size(80)->errorCorrection('H')->generate($certificateUrl));

    //         $pdf = Pdf::loadView('pdf.withcontract.bast', [
    //             'certificateUrl' => $certificateUrl,
    //             'qrcode64' => $qrcode64,
    //             'project' => $project,
    //             'beritaAcara' => $beritaAcara,
    //             'percentageKumulatif' => $percentageKumulatif,
    //             'baApps' => $baApps,
    //             'baAppWfs' => $baAppWfs,
    //         ]);

    //         // Step 4: Download or display the PDF
    //         return $pdf->stream('certificate_with_qrcode.pdf');
    //     }

    // }

    public function checkCertificate($id, $key)
    {
        // Validate the project using the provided key
        $project = Project::where('key_protect', $key)->first();

        if (! $project) {
            return ResponseFormatter::error(null, 'Project tidak ditemukan atau key tidak valid', 404);
        }

        // Retrieve BeritaAcara data with nested relationships
        $beritaAcara = BeritaAcara::with([
            'beritaAcaraApp' => function ($query) {
                $query->select(
                    'id',
                    'berita_acara_id',
                    'DocNum',
                    'ApprovalStatus',
                    'project_id'
                )->with(['baAppWfs' => function ($subQuery) {
                    $subQuery->select(
                        'id',
                        'ba_app_id',
                        'ApproverName',
                        'Action',
                        'ActionDate',
                        'ApprovalLevel'
                    );
                }]);
            },
            'project' => function ($query) {
                $query->select(
                    'id',
                    'ProjectName',
                    'Abbreviation',
                    'VendorId',
                    'ProjectValue',
                    'Currency',
                    'PICName',
                    'PICPosition',
                    'PICAddress',
                    'DpValue'
                )->with(['vendor' => function ($subQuery) {
                    $subQuery->select('VendorNo', 'VendorName');
                }]);
            },
        ])
            ->where('id', $id) // Filter by the given ID
            ->select('id', 'project_id', 'ProgressValue', 'BAType') // Select only required fields from BeritaAcara
            ->first(); // Retrieve the first matching record

        // Check if the BeritaAcara record exists
        if (! $beritaAcara) {
            return ResponseFormatter::error(null, 'Data Berita Acara tidak ditemukan', 404);
        }

        // Return the formatted response
        return inertia('CheckBast', [
            'beritaAcara' => $beritaAcara,
        ]);
    }

    public function downloadExcel(Request $request)
    {
        // Path to the template file in the storage directory
        $filePath = 'template/template.xlsx';

        // Check if the file exists (using the public disk)
        if (! Storage::disk('public')->exists($filePath)) {
            return response()->json(['error' => 'File not found'], 404);
        }

        // Get the file content
        $fileContent = Storage::disk('public')->get($filePath);

        // Encode the file content as Base64
        $base64Content = base64_encode($fileContent);

        return response($fileContent)
            ->header('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->header('Content-Disposition', 'attachment; filename="template.xlsx"');
    }

    public function tesPDFSign()
    {
        return inertia('SignedDocumen/index');
    }
}
