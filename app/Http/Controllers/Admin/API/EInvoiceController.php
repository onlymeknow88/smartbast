<?php

namespace App\Http\Controllers\Admin\API;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Models\BaAppWf;
use App\Models\EInvoice\Vendor;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

class EInvoiceController extends Controller
{
    public function index(Request $request)
    {
        // Jika ada request->id, cari vendor spesifik by ID
        if ($request->filled('id')) {
            $vendor = Vendor::where('Id', $request->id)->first();

            if (! $vendor) {
                return ResponseFormatter::error(null, 'Vendor not found', 404);
            }

            // --- GENERATE TOKEN RESET PASSWORD ---
            $user = User::where('email', $vendor->EmailPIC)->first();

            $resetUrl = null;

            if ($user) {
                $token = Password::getRepository()->create($user);

                // Gunakan UserName agar konsisten dengan proses reset
                $resetUrl = URL::to('/reset-password').'?'.http_build_query([
                    'UserName' => $vendor->UserName, // GUNAKAN UserName
                    'token' => $token,
                ]);
            }
            // --------------------------------------

            return ResponseFormatter::success([
                'vendor' => $vendor,
                'reset_url' => $resetUrl, // <-- kembalikan URL, bukan token
            ], 'Vendor retrieved successfully with reset link');
        }

        // Jika tidak ada id, lakukan query seperti biasa (search, sort, paginate)
        $vendorQuery = Vendor::query();

        if ($request->search) {
            $vendorQuery->where('UserName', 'like', '%'.$request->search.'%')
                ->orWhere('VendorName', 'like', '%'.$request->search.'%')
                ->orWhere('Email', 'like', '%'.$request->search.'%');
        }

        if ($request->filter && $request->direction) {
            $vendorQuery->orderBy($request->filter, $request->direction);
        }

        $paginatedData = $vendorQuery->paginate($request->load ?? 10);

        return ResponseFormatter::success($paginatedData);
    }

    public function store(Request $request)
    {
        // Validasi input sesuai kebutuhan
        $request->validate([
            'VendorNo' => 'required|unique:vendors,VendorNo',
            'Abbreviation' => 'required',
            'UserName' => 'required|unique:vendors,UserName',
            'VendorName' => 'required',
            'EmailPIC' => 'required|email',
            'Email' => 'required|email',
            // tambahkan validasi lainnya sesuai kebutuhan
        ]);

        $nextId = $this->getNextVendorId();

        // Buat vendor baru
        $vendor = Vendor::create([
            'Id' => $nextId,
            'VendorNo' => $request->VendorNo,
            'VendorName' => $request->VendorName,
            'Abbreviation' => $request->Abbreviation,
            'Password' => Hash::make($request->VendorNo),
            'UserName' => $request->UserName,
            'EmailPIC' => $request->EmailPIC,
            'Email' => $request->Email,
            // tambahkan field lainnya sesuai kebutuhan
        ]);

        return ResponseFormatter::success($vendor, 'Vendor created successfully');
    }

    public function update(Request $request, $id)
    {
        // Validasi input sesuai kebutuhan
        $request->validate([
            'VendorNo' => 'required|unique:vendors,VendorNo,'.$id.',Id',
            'Abbreviation' => 'required',
            'UserName' => 'required|unique:vendors,UserName,'.$id.',Id',
            'VendorName' => 'required',
            'EmailPIC' => 'required|email',
            'Email' => 'required|email',
            // tambahkan validasi lainnya sesuai kebutuhan
        ]);

        // Cari vendor berdasarkan ID
        $vendor = Vendor::find($id);

        if (! $vendor) {
            return ResponseFormatter::error(null, 'Vendor not found', 404);
        }

        // Update data vendor
        $vendor->update([
            'VendorNo' => $request->VendorNo,
            'VendorName' => $request->VendorName,
            'Abbreviation' => $request->Abbreviation,
            'UserName' => $request->UserName,
            'EmailPIC' => $request->EmailPIC,
            'Email' => $request->Email,
            // tambahkan field lainnya sesuai kebutuhan
        ]);

        return ResponseFormatter::success($vendor, 'Vendor updated successfully');
    }

    public function destroy($id)
    {
        // Cari vendor berdasarkan ID
        $vendor = Vendor::find($id);

        if (! $vendor) {
            return ResponseFormatter::error(null, 'Vendor not found', 404);
        }

        // Hapus vendor
        $vendor->delete();

        return ResponseFormatter::success(null, 'Vendor deleted successfully');
    }

    private function getNextVendorId()
    {
        $lastId = Vendor::max('Id');

        return $lastId ? $lastId + 1 : 1; // Jika belum ada data, mulai dari 1
    }

    public function sendEmailReset(Request $request)
    {

        $vendorNo = $request->VendorNo;
        $resetUrl = $request->resetUrl;

        $vendor = Vendor::where('VendorNo', $vendorNo)->first();

        // dd($vendor);

        if (! $vendor) {
            return ResponseFormatter::error('Vendor not found');
        }

        // Render view dengan data
        $msgBody = View::make('email.notif-resetpassword', [
            'resetUrl' => $resetUrl,
        ])->render();

        // dd($msgBody);

        $data = [
            'Title' => 'Reset Password for your SMARTBAST/BAPP account',
            'AttchmentPath' => '',
            'AttchmentName' => '',
            'MsgBody' => $msgBody,
            'SendTo' => $vendor->EmailPIC, // pastikan kamu kirim email tujuan
            'SendCC' => '',
            'Key' => setting('power_automate_notification_key'), // Key for security
        ];

        if (! app()->environment('production')) {
            \Illuminate\Support\Facades\Log::info('EInvoiceController: skip reset password email (non-production)', [
                'env' => app()->environment(),
                'send_to' => $vendor->EmailPIC,
            ]);

            return ResponseFormatter::success('Email skipped (non-production)');
        }

        $url = setting('power_automate_email');
         $response = Http::post($url, $data);

        // Handle response jika perlu
        if ($response->successful()) {
            return ResponseFormatter::success('Email sent successfully');
        } else {
            return ResponseFormatter::error('Failed to send email');
        }
    }

    /**
     * Handle reset password (after user clicks the link)
     * Force password to "H@ru564nt1" for both User and Vendor
     */
    public function resetPassword(Request $request)
    {
        //   $token = Password::getRepository()->create($user);
        // dd($id);
        $request->validate([
            'token' => 'required',
            'password' => 'required',
            'VendorNo' => 'required',
            // 'password' dan 'password_confirmation' tidak lagi diperlukan karena dipaksa
        ]);

        // Cari user dan vendor berdasarkan email
        $vendor = Vendor::where('UserName', $request->VendorNo)->first();
        $user = User::where('email', $vendor->EmailPIC)->first();

        // dd($user);


        // Jika user ditemukan
        if ($user) {
            // Verifikasi token reset (opsional, jika ingin tetap memvalidasi token)
            $tokenValid = \Illuminate\Support\Facades\Password::getRepository()
                ->exists($user, $request->token);

            if (! $tokenValid) {
                return ResponseFormatter::error('Invalid or expired token');
            }

            // Reset password user
            $user->forceFill([
                'password' => Hash::make($request->password),
            ])->setRememberToken(Str::random(60));

            $user->save();
            event(new PasswordReset($user));
        }

        // Jika vendor ditemukan
        if ($vendor) {
            // Jika vendor juga menggunakan sistem token, Anda bisa tambahkan validasi token
            // Tapi jika tidak, langsung reset password

            $vendor->forceFill([
                'Password' => $request->password,
            ]);

            $vendor->save();

            // Opsional: jika Vendor juga menggunakan event PasswordReset, pastikan model Vendor bisa ditrigger
            // event(new PasswordReset($vendor)); // Hati-hati, pastikan Vendor bisa diproses oleh event ini
        }

        // Jika tidak ada user maupun vendor ditemukan
        if (! $user && ! $vendor) {
            return ResponseFormatter::error('Email not found');
        }

        // Sukses
        return ResponseFormatter::success('Password has been reset successfully to "H@ru564nt1".');
    }

    public function bappWfs()
    {
        $abc = BaAppWf::all();

        return ResponseFormatter::success($abc);
    }

    /**
     * backup() DIHAPUS (security fix):
     * - Endpoint publik tanpa auth memungkinkan siapa pun mengunduh dump database penuh.
     * - Kredensial DB hardcoded di source (kredensial harus dirotasi & dipindah ke .env).
     */

}
