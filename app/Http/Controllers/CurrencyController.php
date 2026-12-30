<?php

namespace App\Http\Controllers;

use App\Models\Currency;
use Illuminate\Http\Request;

class CurrencyController extends Controller
{
    public function Index()
    {
        return inertia('Currency/Index',[
            'page_settings' => [
                'title' => 'Currency',
                'subtitle' => 'Displays all currency data'
            ],
            'currency' => Currency::select('Currency')->get(),
        ]);
    }
}
