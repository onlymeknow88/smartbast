<?php

namespace App\Http\Controllers\Admin\API;

use Illuminate\Http\Request;
use App\Models\OrchartApproval;
use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class OrchartApprovalController extends Controller
{
    public function index(Request $request)
    {
        $data = \Illuminate\Support\Facades\DB::table('vw_orchartapproval');

        if ($request->search) {
            $data->where(function ($q) use ($request) {
                $q->where('CompanyId', 'like', '%' . $request->search . '%')
                  ->orWhere('DeptId', 'like', '%' . $request->search . '%')
                  ->orWhere('DeptheadName', 'like', '%' . $request->search . '%')
                  ->orWhere('DivheadName', 'like', '%' . $request->search . '%')
                  ->orWhere('DirectorName', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filter && $request->direction) {
            $data->orderBy($request->filter, $request->direction);
        }

        if ($request->id) {
            $user = OrchartApproval::find($request->id);

            return ResponseFormatter::success(
                $user,
                'Data berhasil ditampilkan',
            );
        }

        if ($request->report_to) {
            $leaf = OrchartApproval::where('ReportTo', $request->report_to)->first();
            return ResponseFormatter::success($leaf, 'Data berhasil ditampilkan');
        }

        return ResponseFormatter::success(
            $data->paginate($request->load ?? 10)
        );
    }

    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'CompanyId' => 'required',
                'DeptId' => 'required',
                'DeptHeadName' => 'required',
                'DeptHeadEmail' => 'required|email',
                'DivHeadName' => 'required',
                'DivHeadEmail' => 'required|email',
                'DirectorName' => 'required',
                'DirectorEmail' => 'required|email',
            ], [
                'CompanyId.required' => 'Company harus diisi',
                'DeptId.required' => 'Department harus diisi',
                'DeptHeadName.required' => 'Nama Department Head harus diisi',
                'DeptHeadEmail.required' => 'Email Department Head harus diisi',
                'DeptHeadEmail.email' => 'Email Department Head tidak valid',
                'DivHeadName.required' => 'Nama Division Head harus diisi',
                'DivHeadEmail.required' => 'Email Division Head harus diisi',
                'DivHeadEmail.email' => 'Email Division Head tidak valid',
                'DirectorName.required' => 'Nama Director harus diisi',
                'DirectorEmail.required' => 'Email Director harus diisi',
                'DirectorEmail.email' => 'Email Director tidak valid',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => true,
                    'message' => 'Validation error',
                    'data' => $validator->errors()
                ], 422);
            }

            $createdBy = auth('api')->check() 
                ? auth('api')->user()->name 
                : (auth('api_vendor')->check() ? auth('api_vendor')->user()->name : 'System Admin');

            $result = DB::transaction(function () use ($request, $createdBy) {
                // 1. Director (Level 3)
                $director = OrchartApproval::where('Position', 'Director')
                    ->where('Email', $request->DirectorEmail)
                    ->first();
                if (!$director) {
                    $director = OrchartApproval::create([
                        'Name' => $request->DirectorName,
                        'Email' => $request->DirectorEmail,
                        'Position' => 'Director',
                        'CreatedBy' => $createdBy
                    ]);
                }

                // 2. DivHead (Level 2)
                $divHead = OrchartApproval::where('Position', 'DivHead')
                    ->where('Email', $request->DivHeadEmail)
                    ->first();
                
                $divHeadChecker = $request->DivHeadChecker ? implode('; ', $request->DivHeadChecker) : null;
                if (!$divHead) {
                    $divHead = OrchartApproval::create([
                        'Name' => $request->DivHeadName,
                        'Email' => $request->DivHeadEmail,
                        'Position' => 'DivHead',
                        'Checker' => $divHeadChecker,
                        'ReportTo' => $director->id,
                        'CreatedBy' => $createdBy
                    ]);
                }

                // 3. DeptHead (Level 1)
                $deptHead = OrchartApproval::where('Position', 'DeptHead')
                    ->where('Email', $request->DeptHeadEmail)
                    ->first();

                $deptHeadChecker = $request->DeptHeadChecker ? implode('; ', $request->DeptHeadChecker) : null;
                if (!$deptHead) {
                    $deptHead = OrchartApproval::create([
                        'Name' => $request->DeptHeadName,
                        'Email' => $request->DeptHeadEmail,
                        'Position' => 'DeptHead',
                        'Checker' => $deptHeadChecker,
                        'ReportTo' => $divHead->id,
                        'CreatedBy' => $createdBy
                    ]);
                }

                // 4. Leaf Node (Level 0 - Department Container)
                $leaf = OrchartApproval::create([
                    'CompanyId' => $request->CompanyId,
                    'DeptId' => $request->DeptId,
                    'Name' => '-',
                    'Email' => '-',
                    'Position' => '-',
                    'ReportTo' => $deptHead->id,
                    'CreatedBy' => $createdBy
                ]);

                return $leaf;
            });

            return ResponseFormatter::success($result, 'Data berhasil ditambahkan');
        } catch (\Exception $e) {
            return ResponseFormatter::error($e->getMessage());
        }
    }

    public function update(Request $request,$id)
    {
        try {

            $validator = Validator::make($request->all(), [
                // 'CompanyId' => 'required',
                // 'DeptId' => 'required',
                'Name' => 'required',
                'Email' => 'required',
                'Position' => 'required',
                // 'Checker' => 'required',
            ], [
                // 'CompanyId.required' => 'Company harus diisi',
                // 'DeptId.required' => 'Departemen harus diisi',
                'Name.required' => 'Nama harus diisi',
                'Email.required' => 'Email harus diisi',
                'Position.required' => 'Position harus diisi',
                // 'Checker.required' => 'Checker harus diisi',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => true,
                    'message' => 'Validation error',
                    'data' => $validator->errors()
                ], 422);
            }

            $data = $request->except('Checker');

            if ($request->Checker) {
                $data['Checker'] = implode('; ', $request->Checker);
            }

            $data['UpdatedBy'] = auth('api')->check() ? auth('api')->user()->name : auth('api_vendor')->user()->name;

            $orchart = OrchartApproval::find($id);
            $orchart->update($data);

            return ResponseFormatter::success($orchart, 'Data berhasil diubah');
        } catch (\Exception $e) {
            return ResponseFormatter::error($e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $orchart = OrchartApproval::find($id);
            $orchart->delete();
            return ResponseFormatter::success($orchart, 'Data berhasil dihapus');
        } catch (\Exception $e) {
            return ResponseFormatter::error($e->getMessage());
        }
    }

    public function export(Request $request)
    {
        try {
            $query = DB::table('vw_orchartapproval');

            if ($request->search) {
                $query->where(function ($q) use ($request) {
                    $q->where('CompanyId', 'like', '%' . $request->search . '%')
                      ->orWhere('DeptId', 'like', '%' . $request->search . '%')
                      ->orWhere('DeptheadName', 'like', '%' . $request->search . '%')
                      ->orWhere('DivheadName', 'like', '%' . $request->search . '%')
                      ->orWhere('DirectorName', 'like', '%' . $request->search . '%');
                });
            }

            $rows = $query->get();

            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Orchart Approval');

            // Header row
            $headers = [
                'No', 'Company', 'Dept',
                'Dept Head', 'Dept Head Email', 'Checker Dept',
                'Div Head', 'Div Head Email', 'Checker Div',
                'Director', 'Director Email',
            ];
            $sheet->fromArray([$headers], null, 'A1');

            // Style header
            $headerRange = 'A1:K1';
            $sheet->getStyle($headerRange)->getFont()->setBold(true)->setSize(11);
            $sheet->getStyle($headerRange)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB('2563EB');
            $sheet->getStyle($headerRange)->getFont()->getColor()->setRGB('FFFFFF');
            $sheet->getStyle($headerRange)->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);

            // Data rows
            foreach ($rows as $i => $row) {
                $rowNum = $i + 2;
                $sheet->fromArray([
                    $i + 1,
                    $row->CompanyId ?? '',
                    $row->DeptId ?? '',
                    $row->DeptheadName ?? '',
                    $row->DeptheadEmail ?? '',
                    $row->CheckerDept ?? '',
                    $row->DivheadName ?? '',
                    $row->DivheadEmail ?? '',
                    $row->CheckerDiv ?? '',
                    $row->DirectorName ?? '',
                    $row->DirectorEmail ?? '',
                ], null, 'A' . $rowNum);

                // Zebra striping
                if ($i % 2 === 1) {
                    $sheet->getStyle('A' . $rowNum . ':K' . $rowNum)
                        ->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setRGB('F1F5F9');
                }
            }

            // Auto-size columns
            foreach (range('A', 'K') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            // Freeze header row
            $sheet->freezePane('A2');

            $filename = 'orchart-approval-' . now()->format('Ymd') . '.xlsx';
            $tempPath = tempnam(sys_get_temp_dir(), 'orchart_') . '.xlsx';

            $writer = new Xlsx($spreadsheet);
            $writer->save($tempPath);

            return response()->download($tempPath, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Access-Control-Expose-Headers' => 'Content-Disposition',
            ])->deleteFileAfterSend(true);

        } catch (\Exception $e) {
            return ResponseFormatter::error($e->getMessage());
        }
    }

    public function import(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => true,
                    'message' => 'Validation error',
                    'data' => $validator->errors()
                ], 422);
            }

            $file = $request->file('file');
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();

            $createdBy = auth('api')->check() 
                ? auth('api')->user()->name 
                : (auth('api_vendor')->check() ? auth('api_vendor')->user()->name : 'System Admin');

            $successCount = 0;
            $errors = [];

            // Helper to check if value is a placeholder
            $isPlaceholder = function ($email) {
                $trimmed = trim($email ?? '');
                return empty($trimmed) || $trimmed === '-';
            };

            // Helper to clean checker list
            $cleanChecker = function ($checkerStr) {
                if (empty($checkerStr) || trim($checkerStr) === '-') {
                    return null;
                }
                $emails = explode(';', $checkerStr);
                $cleaned = [];
                foreach ($emails as $email) {
                    $trimmed = trim($email);
                    if (!empty($trimmed)) {
                        $cleaned[] = $trimmed;
                    }
                }
                return empty($cleaned) ? null : implode('; ', $cleaned);
            };

            DB::beginTransaction();

            foreach ($rows as $index => $row) {
                if ($index === 0) continue; // Skip header row

                // Skip completely empty rows
                if (empty($row[1]) && empty($row[2])) {
                    continue;
                }

                $companyId = trim($row[1] ?? '');
                $deptId = trim($row[2] ?? '');
                $deptHeadName = trim($row[3] ?? '');
                $deptHeadEmail = trim($row[4] ?? '');
                $checkerDept = $cleanChecker($row[5] ?? '');
                $divHeadName = trim($row[6] ?? '');
                $divHeadEmail = trim($row[7] ?? '');
                $checkerDiv = $cleanChecker($row[8] ?? '');
                $directorName = trim($row[9] ?? '');
                $directorEmail = trim($row[10] ?? '');

                if (empty($companyId) || empty($deptId)) {
                    $errors[] = "Baris " . ($index + 1) . ": CompanyId dan DeptId wajib diisi.";
                    continue;
                }

                // Find existing leaf node (representing this department)
                $leaf = OrchartApproval::where('CompanyId', $companyId)
                    ->where('DeptId', $deptId)
                    ->where('Position', '-')
                    ->first();

                // Trace existing hierarchy
                $existingDeptHead = ($leaf && $leaf->ReportTo) ? OrchartApproval::find($leaf->ReportTo) : null;
                $existingDivHead = ($existingDeptHead && $existingDeptHead->ReportTo) ? OrchartApproval::find($existingDeptHead->ReportTo) : null;
                $existingDirector = ($existingDivHead && $existingDivHead->ReportTo) ? OrchartApproval::find($existingDivHead->ReportTo) : null;

                // 1. Resolve Director (Level 3)
                $directorId = null;
                if ($isPlaceholder($directorEmail)) {
                    if ($existingDirector && $existingDirector->Position === 'Director') {
                        $existingDirector->update([
                            'Name' => '-',
                            'Email' => '-',
                            'UpdatedBy' => $createdBy
                        ]);
                        $directorId = $existingDirector->id;
                    } else {
                        $newDirector = OrchartApproval::create([
                            'Name' => '-',
                            'Email' => '-',
                            'Position' => 'Director',
                            'CreatedBy' => $createdBy
                        ]);
                        $directorId = $newDirector->id;
                    }
                } else {
                    $director = OrchartApproval::where('Position', 'Director')
                        ->where('Email', $directorEmail)
                        ->first();
                    if ($director) {
                        $director->update([
                            'Name' => ($directorName && $directorName !== '-') ? $directorName : $director->Name,
                            'UpdatedBy' => $createdBy
                        ]);
                        $directorId = $director->id;
                    } else {
                        $newDirector = OrchartApproval::create([
                            'Name' => $directorName ?: '-',
                            'Email' => $directorEmail,
                            'Position' => 'Director',
                            'CreatedBy' => $createdBy
                        ]);
                        $directorId = $newDirector->id;
                    }
                }

                // 2. Resolve DivHead (Level 2)
                $divHeadId = null;
                if ($isPlaceholder($divHeadEmail)) {
                    if ($existingDivHead && $existingDivHead->Position === 'DivHead') {
                        $existingDivHead->update([
                            'Name' => '-',
                            'Email' => '-',
                            'Checker' => $checkerDiv ?: null,
                            'ReportTo' => $directorId,
                            'UpdatedBy' => $createdBy
                        ]);
                        $divHeadId = $existingDivHead->id;
                    } else {
                        $newDivHead = OrchartApproval::create([
                            'Name' => '-',
                            'Email' => '-',
                            'Position' => 'DivHead',
                            'Checker' => $checkerDiv ?: null,
                            'ReportTo' => $directorId,
                            'CreatedBy' => $createdBy
                        ]);
                        $divHeadId = $newDivHead->id;
                    }
                } else {
                    $divHead = OrchartApproval::where('Position', 'DivHead')
                        ->where('Email', $divHeadEmail)
                        ->first();
                    if ($divHead) {
                        $divHead->update([
                            'Name' => ($divHeadName && $divHeadName !== '-') ? $divHeadName : $divHead->Name,
                            'Checker' => $checkerDiv ?: $divHead->Checker,
                            'ReportTo' => $directorId,
                            'UpdatedBy' => $createdBy
                        ]);
                        $divHeadId = $divHead->id;
                    } else {
                        $newDivHead = OrchartApproval::create([
                            'Name' => $divHeadName ?: '-',
                            'Email' => $divHeadEmail,
                            'Position' => 'DivHead',
                            'Checker' => $checkerDiv ?: null,
                            'ReportTo' => $directorId,
                            'CreatedBy' => $createdBy
                        ]);
                        $divHeadId = $newDivHead->id;
                    }
                }

                // 3. Resolve DeptHead (Level 1)
                $deptHeadId = null;
                if ($isPlaceholder($deptHeadEmail)) {
                    if ($existingDeptHead && $existingDeptHead->Position === 'DeptHead') {
                        $existingDeptHead->update([
                            'Name' => '-',
                            'Email' => '-',
                            'Checker' => $checkerDept ?: null,
                            'ReportTo' => $divHeadId,
                            'UpdatedBy' => $createdBy
                        ]);
                        $deptHeadId = $existingDeptHead->id;
                    } else {
                        $newDeptHead = OrchartApproval::create([
                            'Name' => '-',
                            'Email' => '-',
                            'Position' => 'DeptHead',
                            'Checker' => $checkerDept ?: null,
                            'ReportTo' => $divHeadId,
                            'CreatedBy' => $createdBy
                        ]);
                        $deptHeadId = $newDeptHead->id;
                    }
                } else {
                    $deptHead = OrchartApproval::where('Position', 'DeptHead')
                        ->where('Email', $deptHeadEmail)
                        ->first();
                    if ($deptHead) {
                        $deptHead->update([
                            'Name' => ($deptHeadName && $deptHeadName !== '-') ? $deptHeadName : $deptHead->Name,
                            'Checker' => $checkerDept ?: $deptHead->Checker,
                            'ReportTo' => $divHeadId,
                            'UpdatedBy' => $createdBy
                        ]);
                        $deptHeadId = $deptHead->id;
                    } else {
                        $newDeptHead = OrchartApproval::create([
                            'Name' => $deptHeadName ?: '-',
                            'Email' => $deptHeadEmail,
                            'Position' => 'DeptHead',
                            'Checker' => $checkerDept ?: null,
                            'ReportTo' => $divHeadId,
                            'CreatedBy' => $createdBy
                        ]);
                        $deptHeadId = $newDeptHead->id;
                    }
                }

                // 4. Resolve Leaf Node (Level 0 - Department Container)
                if ($leaf) {
                    $leaf->update([
                        'ReportTo' => $deptHeadId,
                        'UpdatedBy' => $createdBy
                    ]);
                } else {
                    OrchartApproval::create([
                        'CompanyId' => $companyId,
                        'DeptId' => $deptId,
                        'Name' => '-',
                        'Email' => '-',
                        'Position' => '-',
                        'ReportTo' => $deptHeadId,
                        'CreatedBy' => $createdBy
                    ]);
                }

                $successCount++;
            }

            if (count($errors) > 0 && $successCount === 0) {
                DB::rollBack();
                return response()->json([
                    'error' => true,
                    'message' => 'Gagal mengimpor data',
                    'data' => $errors
                ], 422);
            }

            DB::commit();

            return ResponseFormatter::success([
                'success_count' => $successCount,
                'errors' => $errors
            ], "Berhasil mengimpor $successCount data hirarki.");

        } catch (\Exception $e) {
            DB::rollBack();
            return ResponseFormatter::error($e->getMessage(), 'Terjadi kesalahan sistem');
        }
    }
}
