<?php

use Carbon\Carbon;
use App\Models\Project;
use App\Models\AppSetting;
use Carbon\CarbonInterface;
use App\Models\OrchartApproval;
use App\Models\MasterLookupValue;

function setting($key){
    $setting = AppSetting::where('key', '=', $key)->first();
    return $setting ? ($setting->value ?? '') : '';
}

if (!function_exists('terbilang')) {
    function terbilang($angka)
    {
        $angka = abs($angka);
        $bilangan = ["", "Satu", "Dua", "Tiga", "Empat", "Lima", "Enam", "Tujuh", "Delapan", "Sembilan", "Sepuluh", "Sebelas"];
        $temp = "";

        if ($angka < 12) {
            $temp = " ". $bilangan[$angka];
        } else if ($angka < 20) {
            $temp = terbilang($angka - 10) . " Belas";
        } else if ($angka < 100) {
            $temp = terbilang($angka / 10) . " Puluh" . terbilang($angka % 10);
        } else if ($angka < 200) {
            $temp = " Seratus" . terbilang($angka - 100);
        } else if ($angka < 1000) {
            $temp = terbilang($angka / 100) . " Ratus" . terbilang($angka % 100);
        } else if ($angka < 2000) {
            $temp = " Seribu" . terbilang($angka - 1000);
        } else if ($angka < 1000000) {
            $temp = terbilang($angka / 1000) . " Ribu" . terbilang($angka % 1000);
        } else if ($angka < 1000000000) {
        $temp = terbilang($angka / 1000000) . " Juta" . terbilang($angka % 1000000);
        } else if ($angka < 1000000000000) {
            $temp = terbilang($angka / 1000000000) . " Miliar" . terbilang($angka % 1000000000);
        } else if ($angka < 1000000000000000) {
            $temp = terbilang($angka / 1000000000000) . " Triliun" . terbilang($angka % 1000000000000);
        }

        return $temp;
    }

    function convertIDRToWords($angka)
    {
        if ($angka < 0) {
            return "minus " . trim(terbilang(abs($angka)));
        } else if ($angka == 0) {
            return "nol";
        } else {
            return trim(terbilang($angka)) . " Rupiah";
        }
    }
}

function convertToInteger($formattedNumber) {
    // Remove dots from the string
    $numberWithoutDots = str_replace('.', '', $formattedNumber);
    return (int)$numberWithoutDots; // Convert to integer
}

function numberToWords($num) {
    $num = (int) $num;
    if ($num < 0) {
        return 'Minus ' . numberToWords(abs($num));
    }

    $ones = [
        0 => 'Zero', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four',
        5 => 'Five', 6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine',
        10 => 'Ten', 11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen',
        14 => 'Fourteen', 15 => 'Fifteen', 16 => 'Sixteen', 17 => 'Seventeen',
        18 => 'Eighteen', 19 => 'Nineteen'
    ];

    $tens = [
        0 => '', 1 => 'Ten', 2 => 'Twenty', 3 => 'Thirty', 4 => 'Forty',
        5 => 'Fifty', 6 => 'Sixty', 7 => 'Seventy', 8 => 'Eighty', 9 => 'Ninety'
    ];

    $thousands = [
        0 => '', 1 => 'Thousand', 2 => 'Million', 3 => 'Billion', 4 => 'Trillion'
    ];

    if ($num < 20) {
        return $ones[$num];
    } elseif ($num < 100) {
        return $tens[intval($num / 10)] . ($num % 10 ? ' ' . $ones[$num % 10] : '');
    } elseif ($num < 1000) {
        return $ones[intval($num / 100)] . ' Hundred' . ($num % 100 ? ' and ' . numberToWords($num % 100) : '');
    }

    $parts = [];
    $thousandIndex = 0;
    while ($num > 0) {
        $chunk = $num % 1000;
        if ($chunk > 0) {
            $chunkWords = numberToWords($chunk);
            if ($thousands[$thousandIndex] !== '') {
                $chunkWords .= ' ' . $thousands[$thousandIndex];
            }
            array_unshift($parts, $chunkWords);
        }
        $num = intval($num / 1000);
        $thousandIndex++;
    }

    return implode(' ', $parts);
}

function convertUSDToWords($amount) {
    $amount = round((float) $amount, 2);
    $dollars = (int) floor($amount);
    $cents = (int) round(($amount - $dollars) * 100);
    if ($cents === 100) {
        $dollars++;
        $cents = 0;
    }

    $dollarWord = numberToWords($dollars) . ' Dollar' . ($dollars > 1 ? 's' : '');
    $centWord = $cents > 0 ? ' and ' . numberToWords($cents) . ' Cent' . ($cents > 1 ? 's' : '') : '';

    return $dollarWord . $centWord;
}

function convertCurrencyToWords($amount, $currency = 'IDR')
{
    if (str_starts_with(strtoupper((string) $currency), 'USD')) {
        return convertUSDToWords((float) $amount);
    }

    return convertIDRToWords((int) round((float) $amount));
}

if (!function_exists('isEnglishProject')) {
    function isEnglishProject($project): bool
    {
        $currency = strtoupper(trim((string) ($project->Currency ?? 'IDR')));
        return str_starts_with($currency, 'USD');
    }
}

function calculateCumulativeInvoicePosition($beritaAcara, float $poValue, ?float $currentInvoice = null, ?string $currency = null): array
{
    $current = $currentInvoice ?? (float) $beritaAcara->NilaiTagihan;
    $resolvedCurrency = $currency ?? ($beritaAcara->project->Currency ?? 'IDR');

    $previous = (float) \App\Models\BeritaAcara::where('project_id', $beritaAcara->project_id)
        ->where('id', '<', $beritaAcara->id)
        ->where(function ($query) {
            $query->whereNull('DocStatus')
                ->orWhere('DocStatus', '!=', 'REJ');
        })
        ->sum('NilaiTagihan');

    $totalCumulative = $previous + $current;
    $remainingPo = $poValue - $totalCumulative;
    $upperCurrency = strtoupper((string) $resolvedCurrency);
    if (str_starts_with($upperCurrency, 'USD')) {
        $currencyLabel = 'USD';
    } elseif (str_starts_with($upperCurrency, 'IDR')) {
        $currencyLabel = 'IDR';
    } else {
        $currencyLabel = $upperCurrency ?: 'IDR';
    }

    return [
        'currency' => $currencyLabel,
        'poValue' => $poValue,
        'previousInvoices' => $previous,
        'currentInvoice' => $current,
        'totalCumulativeInvoices' => $totalCumulative,
        'remainingPoValue' => $remainingPo,
    ];
}

function GetName($email) {

    $orchart = OrchartApproval::where('Email',$email)->first();

    return $orchart;
}

function getCompany($company)
{
    $masterValue = MasterLookupValue::where('Group','Company')->where('Value',$company)->first();

    return $masterValue ? $masterValue->Text : null;
}

function GetOrchart($project)
{
    $defaultResult = [
        'Name' => '-',
        'Position' => '-'
    ];

    if (!$project || !$project->DeptId) {
        return $defaultResult;
    }

    $orchart = OrchartApproval::where('DeptId', $project->DeptId)->first();
    if (!$orchart) {
        return $defaultResult;
    }

    $reportTo = $orchart->ReportTo ?? $orchart->reportto;
    $deptHead = OrchartApproval::where('id', $reportTo)->where('Position', 'DeptHead')->first();
    if (!$deptHead) {
        return $defaultResult;
    }

    $deptHeadReportTo = $deptHead->ReportTo ?? $deptHead->reportto;
    $divHead = OrchartApproval::where('id', $deptHeadReportTo)->where('Position', 'DivHead')->first();

    $result = $defaultResult;
    if ($project->ProjectType === 'Project') {
        $result = [
            'Name' => $divHead ? ($divHead->Name ?? $divHead->name ?? '-') : '-',
            'Position' => $divHead ? ($divHead->Position ?? $divHead->position ?? '-') : '-'
        ];
    } elseif ($project->ProjectType === 'Non Project') {
        $result = [
            'Name' => $deptHead->Name ?? $deptHead->name ?? '-',
            'Position' => $deptHead->Position ?? $deptHead->position ?? '-'
        ];
    }
    return $result;
}



if (!function_exists('format_date_indonesia')) {
    /**
     * Format a date in Indonesian style.
     *
     * @param CarbonInterface|string $date
     * @return string
     */
    function format_date_indonesia($date): string
    {
        // Check if the input is a string and convert it to a Carbon instance
        if (is_string($date)) {
            $date = Carbon::parse($date);
        }

        // Ensure the input is a Carbon instance
        if (!$date instanceof CarbonInterface) {
            throw new InvalidArgumentException('Input must be a string or a Carbon instance.');
        }

        // Set the locale to Indonesian
        $date->locale('id');

        // Format the date according to Indonesian conventions
        return $date->translatedFormat('d F Y');
    }
}

if (!function_exists('format_day_indonesia')) {
    /**
     * Format a date in Indonesian style to return only the day of the week.
     *
     * @param CarbonInterface|string $date
     * @return string
     */
    function format_day_indonesia($date): string
    {
        // Check if the input is a string and convert it to a Carbon instance
        if (is_string($date)) {
            $date = Carbon::parse($date);
        }

        // Ensure the input is a Carbon instance
        if (!$date instanceof CarbonInterface) {
            throw new InvalidArgumentException('Input must be a string or a Carbon instance.');
        }

        // Set the locale to Indonesian
        $date->locale('id');

        // Format the date to return only the day of the week
        return $date->translatedFormat('l');
    }
}


if (!function_exists('format_date_english')) {
    /**
     * Format a date in English style: "Wednesday, the 12th (twelfth) day of August 2026"
     */
    function format_date_english($date): string
    {
        if (is_string($date)) {
            $date = Carbon::parse($date);
        }
        if (!$date instanceof CarbonInterface) {
            throw new InvalidArgumentException('Input must be a string or a Carbon instance.');
        }
        $ordinals = [
            1=>'first',2=>'second',3=>'third',4=>'fourth',5=>'fifth',
            6=>'sixth',7=>'seventh',8=>'eighth',9=>'ninth',10=>'tenth',
            11=>'eleventh',12=>'twelfth',13=>'thirteenth',14=>'fourteenth',
            15=>'fifteenth',16=>'sixteenth',17=>'seventeenth',18=>'eighteenth',
            19=>'nineteenth',20=>'twentieth',21=>'twenty-first',22=>'twenty-second',
            23=>'twenty-third',24=>'twenty-fourth',25=>'twenty-fifth',26=>'twenty-sixth',
            27=>'twenty-seventh',28=>'twenty-eighth',29=>'twenty-ninth',30=>'thirtieth',
            31=>'thirty-first',
        ];
        $day      = (int) $date->format('j');
        $suffix   = $date->format('S'); // st, nd, rd, th
        $ordinal  = $ordinals[$day] ?? $day;
        $dayName  = $date->format('l');
        $month    = $date->format('F');
        $year     = $date->format('Y');
        return "{$dayName}, the {$day}{$suffix} ({$ordinal}) day of {$month} {$year}";
    }
}

if (!function_exists('format_day_english')) {
    function format_day_english($date): string
    {
        if (is_string($date)) {
            $date = Carbon::parse($date);
        }
        return $date->format('l');
    }
}

if (!function_exists('formatCurrency')) {
    function formatCurrency($amount, $currency = 'USD')
    {
        if(!$currency)
        {
            return $amount;
        }

        if (str_starts_with($currency, 'IDR')) {
            return 'Rp' . $amount;
        }

        if (str_starts_with($currency, 'USD')) {
            return '$' . $amount;
        }
    }
}
