<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Password;

class EInvoiceController extends Controller
{
    public function index()
    {


        return inertia('Admin/EInvoice/Index', [
            'page_settings' => [
                'title' => 'Vendor',
                'subtitle' => 'Menampilkan semua data vendor yang tersedia pada platform ini'
            ],
        ]);
    }

    public function showResetForm(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'VendorNo' => 'required',
        ]);

        $user = \App\Models\User::where('VendorNo', $request->VendorNo)->first();
        if (!$user) {
            return redirect()->back()->withErrors(['VendorNo' => 'VendorNo tidak ditemukan.']);
        }

        // Opsional: validasi token via Password::getRepository()->exists()
        // Jika ingin validasi dini di sini
         $validToken = Password::getRepository()->exists($user, $request->token);

        if (!$validToken) {
            return inertia('404', ['message' => 'Token reset password tidak valid atau telah kedaluwarsa.']);
        }

        return inertia('Auth/ResetPassword', [
            'VendorNo' => $request->VendorNo,
            'token' => $request->token,
        ]);
    }
}
