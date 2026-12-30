<?php

namespace App\Http\Controllers\Admin\API;

use App\Models\Role;
use App\Models\User;
use App\Models\AppSetting;
use Illuminate\Http\Request;
use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserSingleResource;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
    public function index(Request $request)
    {
        try {
            $data = User::query()->with('roles')
            ->where('email', 'like', 'demo.user8@example.com');

            if ($request->search) {
                $data->where(function ($q) use ($request) {
                    $q->where('username', 'like', '%' . $request->search . '%')
                      ->orWhere('name', 'like', '%' . $request->search . '%')
                      ->orWhere('email', 'like', '%' . $request->search . '%');
                });
            }

            if ($request->filter && $request->direction) {
                $data->orderBy($request->filter, $request->direction);
            }

            return ResponseFormatter::success(
                $data->paginate($request->load ?? 10)
            );
        } catch (\Exception $e) {
            return ResponseFormatter::error($e->getMessage());
        }
    }

    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name'     => 'required',
                'username' => 'required|unique:users,username',
                'email'    => 'required|email|unique:users,email',
            ], [
                'name.required'      => 'Nama harus diisi',
                'username.required'  => 'Username harus diisi',
                'username.unique'    => 'Username sudah digunakan',
                'email.required'     => 'Email harus diisi',
                'email.unique'       => 'Email sudah digunakan',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error'   => true,
                    'message' => 'Validation error',
                    'data'    => $validator->errors()
                ], 422);
            }

            $data = $request->only(['name', 'username', 'email', 'DeptId', 'is_active']);
            $data['password'] = Hash::make($request->password ?: 'password');

            $user = User::create($data);

            // Assign roles if provided (supports multiple roles)
            if ($request->filled('role_id')) {
                $roleIds = is_array($request->role_id) 
                    ? $request->role_id 
                    : explode(',', $request->role_id);
                $user->roles()->sync($roleIds);
            }

            $user->load('roles');

            return ResponseFormatter::success($user, 'Data berhasil ditambahkan');
        } catch (\Exception $e) {
            return ResponseFormatter::error($e->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name'     => 'required',
                'username' => 'required|unique:users,username,' . $id,
                'email'    => 'required|email|unique:users,email,' . $id,
            ], [
                'name.required'     => 'Nama harus diisi',
                'username.required' => 'Username harus diisi',
                'username.unique'   => 'Username sudah digunakan',
                'email.required'    => 'Email harus diisi',
                'email.unique'      => 'Email sudah digunakan',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error'   => true,
                    'message' => 'Validation error',
                    'data'    => $validator->errors()
                ], 422);
            }

            $user = User::findOrFail($id);

            $data = $request->only(['name', 'username', 'email', 'DeptId', 'is_active']);
            if ($request->filled('password')) {
                $data['password'] = Hash::make($request->password);
            }

            $user->update($data);

            // Sync roles if provided (supports multiple roles)
            if ($request->filled('role_id')) {
                $roleIds = is_array($request->role_id) 
                    ? $request->role_id 
                    : explode(',', $request->role_id);
                $user->roles()->sync($roleIds);
            }

            $user->load('roles');

            return ResponseFormatter::success($user, 'Data berhasil diubah');
        } catch (\Exception $e) {
            return ResponseFormatter::error($e->getMessage());
        }
    }

    public function checkUsername(Request $request)
    {
        $user = User::where('username', $request->username)->first();
        if ($user) {
            return response()->json([
                'error'   => true,
                'message' => 'Validation error',
                'data'    => 'Username sudah digunakan'
            ], 422);
        }
        return ResponseFormatter::success(null, 'Username tersedia');
    }

    public function destroy($id)
    {
        try {
            $user = User::findOrFail($id);
            $user->roles()->detach();
            $user->delete();
            return ResponseFormatter::success($user, 'Data berhasil dihapus');
        } catch (\Exception $e) {
            return ResponseFormatter::error($e->getMessage());
        }
    }

    public function checkEmployee(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error'   => true,
                    'message' => 'Email is required',
                    'data'    => $validator->errors(),
                ], 422);
            }

            $url       = AppSetting::getValue('empdb_url');
            $publicKey = AppSetting::getValue('empdb_public_key');
            $sender    = AppSetting::getValue('empdb_sender') ?? 'HRC';

            $response = Http::post($url, [
                'Email'     => $request->email,
                'Sender'    => $sender,
                'PublicKey' => $publicKey,
            ]);

            if ($response->failed()) {
                return response()->json([
                    'error'   => true,
                    'message' => 'Failed to connect to employee database',
                ], 500);
            }

            $employee = $response->json();

            // Cek apakah employee sudah resign
            if (!empty($employee['resignDate'])) {
                $resignDate = \Carbon\Carbon::parse($employee['resignDate']);
                if ($resignDate->isPast()) {
                    return response()->json([
                        'error'        => true,
                        'message'      => 'Employee has already resigned on ' . $resignDate->format('d M Y') . ' and cannot be added.',
                        'is_resigned'  => true,
                        'resign_date'  => $employee['resignDate'],
                    ], 422);
                }
            }

            // Cek apakah employee ditemukan (email kosong berarti tidak ditemukan)
            if (empty($employee['empNo']) && empty($employee['name'])) {
                return response()->json([
                    'error'       => true,
                    'message'     => 'Employee not found in the database.',
                    'not_found'   => true,
                ], 404);
            }

            return ResponseFormatter::success([
                'name'           => $employee['name'] ?? '',
                'emp_no'         => $employee['empNo'] ?? '',
                'department'     => $employee['departmentName'] ?? '',
                'job_title'      => $employee['jobTitle'] ?? '',
                'company'        => $employee['company'] ?? '',
                'is_resigned'    => false,
            ], 'Employee found');

        } catch (\Exception $e) {
            return ResponseFormatter::error($e->getMessage());
        }
    }

    public function updateMfa(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'mfa_enabled' => 'required|in:0,1',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error'   => true,
                    'message' => 'Validation error',
                    'data'    => $validator->errors()
                ], 422);
            }

            $user = User::findOrFail($id);
            $user->update(['mfa_enabled' => $request->mfa_enabled]);

            return ResponseFormatter::success($user, 'Status MFA berhasil diubah.');
        } catch (\Exception $e) {
            return ResponseFormatter::error($e->getMessage());
        }
    }
}
