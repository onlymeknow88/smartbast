<?php

namespace App\Http\Controllers\API;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Http\Resources\DepartmentResource;
use App\Models\MasterLookupValue;
use App\Models\OrchartApproval;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DepartmentController extends Controller
{
    /**
     * Display a listing of departments (Group = DeptGroup).
     */
    public function index(Request $request)
    {
        $query = MasterLookupValue::where('Group', 'DeptGroup');

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('Text', 'like', '%' . $search . '%')
                  ->orWhere('Value', 'like', '%' . $search . '%');
            });
        }

        if ($request->has('is_active') && $request->is_active !== '' && $request->is_active !== null) {
            $query->where('IsActive', (int) $request->is_active);
        }

        if ($request->filter && $request->direction) {
            $query->orderBy($request->filter, $request->direction);
        } else {
            $query->orderBy('Text', 'asc');
        }

        $load = $request->load ?? 10;
        $data = $query->paginate($load);

        return ResponseFormatter::success(
            $data,
            'Berhasil mengambil data department',
            DepartmentResource::class
        );
    }

    /**
     * Store a newly created department and optionally create orchart approval hierarchy.
     */
    public function store(Request $request)
    {
        try {
            $rules = [
                'Text' => 'required|string|max:255',
                'Value' => 'required|string|max:100',
                'IsActive' => 'nullable|in:0,1',
                'with_orchart' => 'nullable',
            ];

            if ($request->boolean('with_orchart')) {
                $rules['CompanyId'] = 'required|string';
                $rules['DeptHeadName'] = 'required|string';
                $rules['DeptHeadEmail'] = 'required|email';
                $rules['DivHeadName'] = 'required|string';
                $rules['DivHeadEmail'] = 'required|email';
                $rules['DirectorName'] = 'required|string';
                $rules['DirectorEmail'] = 'required|email';
            }

            $validator = Validator::make($request->all(), $rules);

            if ($validator->fails()) {
                return response()->json([
                    'error' => true,
                    'message' => 'Validation error',
                    'data' => $validator->errors()
                ], 422);
            }

            // Cek duplikasi kode Department (Value) dalam Group DeptGroup
            $existing = MasterLookupValue::where('Group', 'DeptGroup')
                ->where('Value', strtoupper(trim($request->Value)))
                ->first();

            if ($existing) {
                return response()->json([
                    'error' => true,
                    'message' => 'Validation error',
                    'data' => ['Value' => ['Kode Department sudah digunakan.']]
                ], 422);
            }

            $currentUser = auth('api')->user();
            $createdBy = $currentUser ? $currentUser->name : 'System Admin';

            $result = DB::transaction(function () use ($request, $createdBy) {
                $deptCode = strtoupper(trim($request->Value));
                $deptName = strtoupper(trim($request->Text));

                // 1. Buat data MasterLookupValue
                $department = MasterLookupValue::create([
                    'Group' => 'DeptGroup',
                    'Text' => $deptName,
                    'Value' => $deptCode,
                    'IsActive' => $request->has('IsActive') ? (int) $request->IsActive : 1,
                    'CreatedBy' => $createdBy,
                    'UpdatedBy' => $createdBy,
                ]);

                // 2. Jika toggle with_orchart aktif, buat hirarki Orchart Approval
                if ($request->boolean('with_orchart')) {
                    // Director (Level 3)
                    $director = OrchartApproval::where('Position', 'Director')
                        ->where('Email', $request->DirectorEmail)
                        ->first();
                    if (!$director) {
                        $director = OrchartApproval::create([
                            'Name' => $request->DirectorName,
                            'Email' => $request->DirectorEmail,
                            'Position' => 'Director',
                            'CreatedBy' => $createdBy,
                        ]);
                    }

                    // DivHead (Level 2)
                    $divHead = OrchartApproval::where('Position', 'DivHead')
                        ->where('Email', $request->DivHeadEmail)
                        ->first();

                    $divHeadChecker = is_array($request->DivHeadChecker)
                        ? implode('; ', $request->DivHeadChecker)
                        : $request->DivHeadChecker;

                    if (!$divHead) {
                        $divHead = OrchartApproval::create([
                            'Name' => $request->DivHeadName,
                            'Email' => $request->DivHeadEmail,
                            'Position' => 'DivHead',
                            'Checker' => $divHeadChecker,
                            'ReportTo' => $director->id,
                            'CreatedBy' => $createdBy,
                        ]);
                    }

                    // DeptHead (Level 1)
                    $deptHead = OrchartApproval::where('Position', 'DeptHead')
                        ->where('Email', $request->DeptHeadEmail)
                        ->first();

                    $deptHeadChecker = is_array($request->DeptHeadChecker)
                        ? implode('; ', $request->DeptHeadChecker)
                        : $request->DeptHeadChecker;

                    if (!$deptHead) {
                        $deptHead = OrchartApproval::create([
                            'Name' => $request->DeptHeadName,
                            'Email' => $request->DeptHeadEmail,
                            'Position' => 'DeptHead',
                            'Checker' => $deptHeadChecker,
                            'ReportTo' => $divHead->id,
                            'CreatedBy' => $createdBy,
                        ]);
                    }

                    // Leaf Node (Level 0 - Department Container)
                    OrchartApproval::create([
                        'CompanyId' => $request->CompanyId,
                        'DeptId' => $deptCode,
                        'Name' => '-',
                        'Email' => '-',
                        'Position' => '-',
                        'ReportTo' => $deptHead->id,
                        'CreatedBy' => $createdBy,
                    ]);
                }

                return $department;
            });

                return ResponseFormatter::success(
                    new DepartmentResource($result),
                    'Department berhasil ditambahkan'
                );

        } catch (\Exception $e) {
            return ResponseFormatter::error(
                $e->getMessage(),
                'Gagal menambahkan department',
                500
            );
        }
    }

    /**
     * Display the specified department.
     */
    public function show($id)
    {
        $department = MasterLookupValue::where('Group', 'DeptGroup')->find($id);

        if (!$department) {
            return ResponseFormatter::error(null, 'Data department tidak ditemukan', 404);
        }

        return ResponseFormatter::success(
            new DepartmentResource($department),
            'Berhasil mengambil detail department'
        );
    }

    /**
     * Update the specified department.
     */
    public function update(Request $request, $id)
    {
        try {
            $department = MasterLookupValue::where('Group', 'DeptGroup')->find($id);

            if (!$department) {
                return ResponseFormatter::error(null, 'Data department tidak ditemukan', 404);
            }

            $validator = Validator::make($request->all(), [
                'Text' => 'required|string|max:255',
                'Value' => 'required|string|max:100',
                'IsActive' => 'required|in:0,1',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => true,
                    'message' => 'Validation error',
                    'data' => $validator->errors()
                ], 422);
            }

            $newCode = strtoupper(trim($request->Value));
            $newName = strtoupper(trim($request->Text));

            // Cek duplikasi kode pada ID lain
            $existing = MasterLookupValue::where('Group', 'DeptGroup')
                ->where('Value', $newCode)
                ->where('id', '!=', $id)
                ->first();

            if ($existing) {
                return response()->json([
                    'error' => true,
                    'message' => 'Validation error',
                    'data' => ['Value' => ['Kode Department sudah digunakan oleh data lain.']]
                ], 422);
            }

            $currentUser = auth('api')->user();
            $updatedBy = $currentUser ? $currentUser->name : 'System Admin';

            $oldCode = $department->Value;

            DB::transaction(function () use ($department, $newCode, $newName, $request, $updatedBy, $oldCode) {
                $department->update([
                    'Text' => $newName,
                    'Value' => $newCode,
                    'IsActive' => (int) $request->IsActive,
                    'UpdatedBy' => $updatedBy,
                ]);

                // Jika kode berubah, sync ke orchart_approvals leaf node jika ada
                if ($oldCode !== $newCode) {
                    OrchartApproval::where('DeptId', $oldCode)->update([
                        'DeptId' => $newCode,
                        'UpdatedBy' => $updatedBy,
                    ]);
                }
            });

            return ResponseFormatter::success(
                new DepartmentResource($department->fresh()),
                'Department berhasil diperbarui'
            );

        } catch (\Exception $e) {
            return ResponseFormatter::error(
                $e->getMessage(),
                'Gagal memperbarui department',
                500
            );
        }
    }

    /**
     * Remove the specified department (Soft delete by setting IsActive = 0, or permanent delete).
     */
    public function destroy($id)
    {
        try {
            $department = MasterLookupValue::where('Group', 'DeptGroup')->find($id);

            if (!$department) {
                return ResponseFormatter::error(null, 'Data department tidak ditemukan', 404);
            }

            // Hapus permanen
            $department->delete();

            return ResponseFormatter::success(null, 'Department berhasil dihapus');

        } catch (\Exception $e) {
            return ResponseFormatter::error(
                $e->getMessage(),
                'Gagal menghapus department',
                500
            );
        }
    }
}
