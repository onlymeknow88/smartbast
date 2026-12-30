public function update(Request $request, $id)
    {
        try {
            // 1. Validasi request
            $validator = Validator::make($request->all(), [
                'WorkProgressPercent' => 'required',
                'PICName' => 'required',
                'PICAddress' => 'required',
                'PICPosition' => 'required',
                'BAType' => 'required',
                'ProgressValue' => 'required',
            ]);
            if ($validator->fails()) {
                return $this->validationErrorResponse($validator);
            }

            // 2. Ambil data utama
            $beritaAcara = BeritaAcara::find($request->idBeritaAcara);
            if (! $beritaAcara) {
                return ResponseFormatter::error('Berita Acara not found');
            }
            $project = Project::find($request->idProject);
            if (! $project) {
                return ResponseFormatter::error('Project not found');
            }

            // Keep track if it's already Completed
            $isCompleted = $beritaAcara->DocStatus === 'Completed';

            // 3. Update PIC
            $this->updateProjectPIC($project, $request);

            // 4. Generate DocNum jika perlu
            $docNum = $this->getOrGenerateDocNumForUpdate($beritaAcara, $project, $request);

            // 5. Siapkan data utama
            $WithDeviasi = $request->WithDeviasi ? 1 : 0;
            $WorkProgressPercent = $this->getWorkProgressPercent($request, $project->id);
            $ProgressValue = $request->ProgressValue;

            // 6. Update BeritaAcara
            $beritaAcara->update([
                'project_id' => $project->id,
                'po_id' => null,
                'BAType' => $request->BAType,
                'DocNum' => $docNum,
                'WithDeviasi' => $WithDeviasi,
                'KetDeviasi' => $request->KetDeviasi,
                'ProgressValue' => $ProgressValue,
                'WorkProgressPercent' => $WorkProgressPercent,
                'is_progress_pekerjaan' => $request->has('is_progress_pekerjaan') ? (int) $request->is_progress_pekerjaan : null,
                'DocStatus' => $isCompleted ? 'Completed' : ($request->type == 'Draft' ? 'Draft' : 'Submit'),
                'NilaiTagihan' => $request->NilaiTagihan ?? 0,
                'PotonganUangMuka' => $request->PotonganUangMuka ?? 0,
                'PotonganRetensi' => $request->PotonganRetensi ?? 0,
                'adjusment' => $request->adjusment ?? 0,
                'adjusmentMode' => $request->adjusmentMode ?? 'plus',
                'isAdjusmentActive' => filter_var($request->isAdjusmentActive, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                'CreatedBy' => auth('api')->user()->name,
            ]);

            // 7. Update summary jika BAST
            if ($request->BAType == 'BAST' && $request->filled('berita_acara_summary')) {
                $this->updateBeritaAcaraSummary($beritaAcara, $request->berita_acara_summary);
            }

            // 8. Update atau create BaApp (ONLY if not completed)
            if (! $isCompleted) {
                $this->updateOrCreateBaApp($beritaAcara, $project, $docNum, $request->type);
            }

            // 9. Update worksheet BA
            $worksheetBA = $this->updateWorksheetBA($beritaAcara, $request->worksheet_bas);

            // 10. Approval tracking & log
            if ($isCompleted) {
                // $this->LogActivity(null, 'Updated Completed - '.strtoupper($beritaAcara->DocNum), auth('api')->user()->name, '');

                // Regenerate and update the FullApprove PDF
                try {
                    // Refresh relations to ensure they contain updated values
                    $beritaAcara->load(['worksheetBa', 'project.projectPos', 'summary']);

                    // Calculate cumulative percentage
                    $beritaAcaraProgress = BeritaAcara::where('project_id', $project->id)->get();
                    $totalProgressValue = $beritaAcaraProgress->sum('ProgressValue');

                    // Standardized PO Number and Value logic
                    $worksheetBa = $beritaAcara->worksheetBa;
                    $poNums = $worksheetBa->pluck('PONum')->filter()->unique()->values();
                    $poNumsString = $poNums->isEmpty() ? '-' : $poNums->implode(', ');

                    // Calculate Nilai PO from worksheetBa
                    $totalMatchedValue = 0;
                    if ($poNums->isNotEmpty()) {
                        $totalMatchedValue = \App\Models\ProjectPO::where('project_id', $beritaAcara->project_id)
                            ->whereIn('PONum', $poNums)
                            ->sum('TotalValue');
                    }

                    // Fallback to ProjectValue if no worksheetBa or totalMatchedValue is 0
                    if ($totalMatchedValue == 0) {
                        $totalMatchedValue = $project->ProjectValue;
                    }

                    if ($beritaAcara->BAType == 'BAST') {
                        if ($project->WithRetency == 1) {
                            $retency = $project->PercentRetency;
                        } else {
                            $retency = 0;
                        }
                        $beritaAcara['WorkProgressPercentWithRetency'] = $beritaAcara->WorkProgressPercent - $retency;
                        $beritaAcara['kumulatifProgress'] = $beritaAcara->WorkProgressPercent;
                        $beritaAcara['nilaiTagihanWithRetency'] = number_format(($project->ProjectValue * ($beritaAcara->WorkProgressPercent - $retency)) / 100, 0, ',', '.');
                        $beritaAcara['terbilangNilaiTagihanWithRetency'] = convertIDRToWords(convertToInteger(($project->ProjectValue * ($beritaAcara->WorkProgressPercent - $retency)) / 100));

                        $percentageKumulatif = $project->ProjectValue > 0
                            ? ($totalProgressValue / $project->ProjectValue) * 100
                            : 0;

                    } elseif ($beritaAcara->BAType == 'BAPP') {
                        // Calculate percentage from nilaiTagihan / nilaiPekerjaan * 100
                        $persentaseNilaiPeriodik = $totalMatchedValue > 0
                            ? ($beritaAcara->ProgressValue / $totalMatchedValue) * 100
                            : 0;

                        // Format percentage with 2 decimal places
                        $beritaAcara['persentaseNilaiPeriodik'] = number_format($persentaseNilaiPeriodik, 2, '.', '.');

                        // Calculate total value of projectPos
                        $nilaiPerkiraan = number_format($totalMatchedValue, 0, ',', '.');
                        $project['TotalValuePO'] = $nilaiPerkiraan;
                        $project['terbilangTotalValuePO'] = convertIDRToWords(convertToInteger($nilaiPerkiraan));
                        $percentageKumulatif = ($totalProgressValue / $project->ProjectValue) * 100;
                    }

                    $isActiveAdjustment = $beritaAcara->isAdjusmentActive;
                    $adjusment = $beritaAcara->adjusment;
                    $adjustmentMode = $beritaAcara->adjustmentMode;

                    if ($isActiveAdjustment == 1) {
                        // Format values and convert to words
                        $formattedIDR = number_format($beritaAcara->NilaiTagihan, 0, ',', '.');
                        $nilaiTagihan = $formattedIDR;
                        $terbilangNilaiTagihan = convertIDRToWords(convertToInteger($nilaiTagihan));

                        $beritaAcara['nilaiTagihan'] = $nilaiTagihan;
                        $beritaAcara['terbilangNilaiTagihan'] = $terbilangNilaiTagihan;

                        $formattedIDR2 = number_format($totalMatchedValue ?? 0, 0, ',', '.');
                        $nilaiPekerjaan = $formattedIDR2;
                        $terbilangNilaPekerjaan = convertIDRToWords(convertToInteger($nilaiPekerjaan));

                        // Add formatted values to project and beritaAcara
                        $project['nilaiPekerjaan'] = $nilaiPekerjaan;
                        $project['terbilangNilaPekerjaan'] = $terbilangNilaPekerjaan;

                        $TotalPotonganUangMuka = $beritaAcara->NilaiTagihan * ($beritaAcara->PotonganUangMuka / 100);

                        $beritaAcara['TotalPotonganUangMuka'] = number_format($TotalPotonganUangMuka, 0, ',', '.');
                        $beritaAcara['terbilangTotalPotonganUangMuka'] = convertIDRToWords(convertToInteger($TotalPotonganUangMuka));

                        $TotalPotonganRetensi = 0;
                        if ($project->WithPotongDiakhir == 1 || $project->WithPotongProposional == 1) {
                            $TotalPotonganRetensi = $beritaAcara->NilaiTagihan * ($beritaAcara->PotonganRetensi / 100);
                            $formattedIDR5 = number_format($TotalPotonganRetensi, 0, ',', '.');
                            $terbilangTotalPotonganRetensi = convertIDRToWords(convertToInteger($formattedIDR5));
                            $beritaAcara['TotalPotonganRetensi'] = $formattedIDR5;
                            $beritaAcara['terbilangTotalPotonganRetensi'] = $terbilangTotalPotonganRetensi;
                        }

                        $nilaiTagihan1 = $beritaAcara->NilaiTagihan - $TotalPotonganUangMuka - $TotalPotonganRetensi;

                        $formattedIDR3 = number_format($nilaiTagihan1 ?? 0, 0, ',', '.');
                        $beritaAcara['NilaiTagihan'] = $formattedIDR3;
                        $terbilangNilaiTagihan1 = convertIDRToWords(convertToInteger($nilaiTagihan1));
                        $beritaAcara['terbilangNilaiTagihan1'] = $terbilangNilaiTagihan1;
                    } else {
                        // Format values and convert to words
                        $formattedIDR = number_format($beritaAcara->ProgressValue, 0, ',', '.');
                        $nilaiTagihan = $formattedIDR;
                        $terbilangNilaiTagihan = convertIDRToWords(convertToInteger($nilaiTagihan));

                        $formattedIDR2 = number_format($totalMatchedValue ?? 0, 0, ',', '.');
                        $nilaiPekerjaan = $formattedIDR2;
                        $terbilangNilaPekerjaan = convertIDRToWords(convertToInteger($nilaiPekerjaan));

                        // Add formatted values to project and beritaAcara
                        $project['nilaiPekerjaan'] = $nilaiPekerjaan;
                        $project['terbilangNilaPekerjaan'] = $terbilangNilaPekerjaan;

                        $beritaAcara['nilaiTagihan'] = $nilaiTagihan;
                        $beritaAcara['terbilangNilaiTagihan'] = $terbilangNilaiTagihan;

                        $formattedIDR3 = number_format($beritaAcara->NilaiTagihan, 0, ',', '.');
                        $nilaiTagihan1 = $formattedIDR3;
                        $terbilangNilaiTagihan1 = convertIDRToWords(convertToInteger($nilaiTagihan1));

                        $TotalPotonganUangMuka = $beritaAcara->NilaiTagihan * ($beritaAcara->PotonganUangMuka / 100);

                        $beritaAcara['TotalPotonganUangMuka'] = number_format($TotalPotonganUangMuka, 0, ',', '.');
                        $beritaAcara['terbilangTotalPotonganUangMuka'] = convertIDRToWords(convertToInteger($TotalPotonganUangMuka));

                        $TotalPotonganRetensi = 0;
                        if ($project->WithPotongDiakhir == 1 || $project->WithPotongProposional == 1) {
                            $TotalPotonganRetensi = $beritaAcara->NilaiTagihan * ($beritaAcara->PotonganRetensi / 100);
                            $formattedIDR5 = number_format($TotalPotonganRetensi, 0, ',', '.');
                            $terbilangTotalPotonganRetensi = convertIDRToWords(convertToInteger($formattedIDR5));
                            $beritaAcara['TotalPotonganRetensi'] = $formattedIDR5;
                            $beritaAcara['terbilangTotalPotonganRetensi'] = $terbilangTotalPotonganRetensi;
                        }

                        $beritaAcara['NilaiTagihan'] = $nilaiTagihan1;
                        $beritaAcara['terbilangNilaiTagihan1'] = $terbilangNilaiTagihan1;
                    }

                    $modifiedString = str_replace('/', '', $beritaAcara->DocNum);

                    // Determine the template
                    $documentType = $beritaAcara->BAType === 'BAST' ? 'bast' : 'bapp';
                    $viewPath = $project->ContractSign == 1
                        ? "pdf.withcontract.{$documentType}"
                        : "pdf.withoutcontract.{$documentType}";

                    // Load approval workflow details
                    $baApps = BaApp::where('berita_acara_id', $beritaAcara->id)->first();
                    $baAppWfs = $baApps
                        ? BaAppWf::where('ba_app_id', $baApps->id)
                            ->where('Action', 'APP')
                            ->orderBy('id', 'asc')
                            ->get()
                        : collect();

                    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView($viewPath, [
                        'project' => $project,
                        'beritaAcara' => $beritaAcara,
                        'percentageKumulatif' => $percentageKumulatif,
                        'baApps' => $baApps,
                        'baAppWfs' => $baAppWfs,
                        'poNumsString' => $poNumsString,
                    ]);

                    $pdfContent = $pdf->output();
                    $filename = 'BAPPBAST - ' . strtoupper($modifiedString) . '_FullApprove.pdf';

                    // Save locally first
                    $filePath = 'pdf/' . $beritaAcara->id . '/' . $filename;
                    Storage::disk('public')->put($filePath, $pdfContent);

                    $path = storage_path('app/public/' . $filePath);
                    $url = setting('power_automate_upload_file_sharepoint');
                    $apiKey = setting('api_key_upload_file_sharepoint');

                    $folderPath = 'ApprovalDoc/BAPPBAST/' . date('y') . '/' . $project->VendorId . $project->Abbreviation . '/' . str_replace('/', '', $beritaAcara->DocNum);

                    $response = Http::attach(
                        'fileContent',
                        file_get_contents($path),
                        $filename
                    )->post($url, [
                        'apiKey' => $apiKey,
                        'fileName' => $filename,
                        'folderPath' => $folderPath,
                    ]);

                    if ($response->successful()) {
                        $attachment = Attachment::updateOrCreate(
                            [
                                'berita_acara_id' => $beritaAcara->id,
                                'NameType' => 'FullApprove',
                            ],
                            [
                                'SizeKB' => $response->json('FileSize'), // Calculate size in KB
                                'AttchName' => $filename,
                                'UrlPath' => $response->json('SpUrl') ?? '', // Assuming 'SpUrl' is part of the response
                                'CreatedBy' => 'SYS',
                            ]
                        );

                        if ($attachment) {
                            Storage::disk('public')->deleteDirectory('pdf/' . $beritaAcara->id);
                        }
                    } else {
                        Log::error('Regenerate and upload Completed PDF failed', [
                            'berita_acara_id' => $beritaAcara->id,
                            'error' => $response->body()
                        ]);
                    }
                } catch (\Exception $e) {
                    Log::error('Regenerate and upload Completed PDF Exception', [
                        'berita_acara_id' => $beritaAcara->id,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);
                }
            } else {
                $this->handleApprovalTrackingAndLog($beritaAcara, $project, $request->type);
            }

            // 11. Return response
            $approvalTrackingData = $this->getApprovalTrackingData($beritaAcara, $request->type);

            return ResponseFormatter::success([
                'project' => $project,
                'berita_acara' => $beritaAcara,
                'worksheet_ba' => $worksheetBA,
                'approval_tracking' => $approvalTrackingData,
            ], 'Data berhasil diupdate');
        } catch (\Exception $e) {
            return ResponseFormatter::error($e->getMessage());
        }
    }
