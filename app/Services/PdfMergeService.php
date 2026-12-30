<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use setasign\Fpdi\Fpdi;

/**
 * Merge PDF + normalisasi PDF modern agar bisa dibaca parser gratis FPDI.
 *
 * Masalah: FPDI gratis gagal untuk PDF 1.5+ dengan /ObjStm dan /XRef stream
 * (output Adobe Acrobat / Chrome / scanner modern) dengan error:
 * "compression technique which is not supported by the free parser".
 *
 * Solusi: expand object streams dan rebuild xref klasik PDF-1.4 sebelum import.
 * Urutan: external tools (qpdf/gs/mutool/python) jika tersedia,
 * fallback ke cleaner pure-PHP (tanpa dependensi baru).
 */
class PdfMergeService
{
    /**
     * Merge multiple PDF files into one using FPDI (dengan auto-clean).
     *
     * @param  array  $inputPaths  Array path file PDF yang akan di-merge
     * @param  string $outputPath  Path output file PDF hasil merge
     * @throws \Exception Jika tidak ada halaman yang berhasil di-import.
     */
    public function merge(array $inputPaths, string $outputPath): void
    {
        $fpdi = new Fpdi();
        $fpdi->SetAutoPageBreak(false);

        $totalPages = 0;
        $cleanedTempFiles = [];

        foreach ($inputPaths as $pdfPath) {
            if (! file_exists($pdfPath)) {
                Log::warning('PdfMergeService: file not found, skipping', ['path' => $pdfPath]);
                continue;
            }

            try {
                $totalPages += $this->importInto($fpdi, $pdfPath);
            } catch (\Exception $e) {
                // Kemungkinan PDF 1.5+ (ObjStm/XRef stream). Coba normalisasi lalu import ulang.
                Log::warning('PdfMergeService: direct import failed, trying clean', [
                    'path'  => $pdfPath,
                    'error' => $e->getMessage(),
                ]);

                $cleanedPath = $this->normalize($pdfPath);
                if ($cleanedPath === null || ! file_exists($cleanedPath)) {
                    Log::warning('PdfMergeService: skipping corrupt PDF', [
                        'path'  => $pdfPath,
                        'error' => $e->getMessage(),
                    ]);
                    continue;
                }

                $cleanedTempFiles[] = $cleanedPath;

                try {
                    $pageCount = $this->importInto($fpdi, $cleanedPath);
                    $totalPages += $pageCount;
                    Log::info('PdfMergeService: cleaned PDF imported', [
                        'path'  => $pdfPath,
                        'clean' => $cleanedPath,
                        'pages' => $pageCount,
                    ]);
                } catch (\Exception $e2) {
                    Log::warning('PdfMergeService: skipping corrupt PDF', [
                        'path'  => $pdfPath,
                        'error' => $e2->getMessage(),
                    ]);
                    continue;
                }
            }
        }

        foreach ($cleanedTempFiles as $tmp) {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }

        if ($totalPages === 0) {
            throw new \Exception('Tidak ada halaman PDF yang berhasil di-import.');
        }

        $fpdi->Output($outputPath, 'F');
    }

    /**
     * Import satu file ke instance FPDI yang sudah ada. Return jumlah halaman.
     */
    private function importInto(Fpdi $fpdi, string $pdfPath): int
    {
        $count = 0;
        $pageCount = $fpdi->setSourceFile($pdfPath);
        for ($i = 1; $i <= $pageCount; $i++) {
            $tplIdx = $fpdi->importPage($i);
            $size = $fpdi->getTemplateSize($tplIdx);
            $fpdi->AddPage(
                $size['width'] > $size['height'] ? 'L' : 'P',
                [$size['width'], $size['height']]
            );
            $fpdi->useTemplate($tplIdx);
            $count++;
        }

        return $count;
    }

    /**
     * Normalisasi PDF agar bisa dibaca parser gratis FPDI.
     *
     * @return string|null Path file hasil clean, atau null jika tidak perlu / tidak bisa.
     */
    public function normalize(string $srcPath): ?string
    {
        if (! is_file($srcPath) || filesize($srcPath) < 10) {
            return null;
        }

        $raw = @file_get_contents($srcPath, false, null, 0, 512000);
        if ($raw === false || strpos($raw, '%PDF') === false) {
            return null;
        }
        $hasObjStm = strpos($raw, '/ObjStm') !== false;
        $hasXRefStream = (bool) preg_match('#/Type\s*/XRef#', $raw);
        unset($raw);

        if (! $hasObjStm && ! $hasXRefStream) {
            return null; // bukan kasus kompresi object-stream, cleaning tidak membantu
        }

        $dstPath = $srcPath . '.fpdi-clean.pdf';

        // 1) External tools jika tersedia di server (lebih robust untuk kasus kompleks)
        if ($this->cleanWithExternalTools($srcPath, $dstPath)) {
            Log::info('PdfMergeService: cleaned via external tool', ['src' => $srcPath]);
            return $dstPath;
        }

        // 2) Pure-PHP fallback
        try {
            if ($this->cleanPurePhp($srcPath, $dstPath)) {
                Log::info('PdfMergeService: cleaned via pure-PHP', ['src' => $srcPath]);
                return $dstPath;
            }
        } catch (\Exception $e) {
            Log::warning('PdfMergeService: pure-PHP clean failed', [
                'src'   => $srcPath,
                'error' => $e->getMessage(),
            ]);
        }

        if (is_file($dstPath)) {
            @unlink($dstPath);
        }

        return null;
    }

    /**
     * Coba bersihkan PDF memakai binary yang umum tersedia.
     * Return true jika $dst terbentuk dan valid (%PDF).
     */
    private function cleanWithExternalTools(string $src, string $dst): bool
    {
        @unlink($dst);
        $escSrc = escapeshellarg($src);
        $escDst = escapeshellarg($dst);

        $commands = [
            // qpdf: disable object streams (paling tepat untuk kasus ini)
            "qpdf --qdf --object-streams=disable {$escSrc} {$escDst} 2>/dev/null",
            // ghostscript: rewrite sebagai 1.4 tanpa object streams
            "gs -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dNOPAUSE -dBATCH -dQUIET -sOutputFile={$escDst} {$escSrc} 2>/dev/null",
            // mutool (mupdf)
            "mutool clean -d {$escSrc} {$escDst} 2>/dev/null",
        ];

        foreach ($commands as $cmd) {
            $bin = explode(' ', $cmd, 2)[0];
            $which = trim((string) @shell_exec('command -v ' . escapeshellarg($bin) . ' 2>/dev/null'));
            if ($which === '') {
                continue;
            }
            @shell_exec($cmd);
            if ($this->isValidPdf($dst)) {
                return true;
            }
            @unlink($dst);
        }

        // python fallback (pypdf / pymupdf) jika tersedia
        $hasPython = trim((string) @shell_exec('command -v python3 2>/dev/null')) !== '';
        if ($hasPython) {
            $py = 'import sys;'
                . 'src=sys.argv[1];dst=sys.argv[2];'
                . 'ok=False;'
                . 'try:'
                . ' import fitz;'
                . ' d=fitz.open(src);'
                . ' d.save(dst,garbage=4,deflate=False,clean=True);'
                . ' ok=True;'
                . 'except Exception:'
                . ' try:'
                . '  from pypdf import PdfReader,PdfWriter;'
                . '  r=PdfReader(src);w=PdfWriter();'
                . '  [w.add_page(p) for p in r.pages];'
                . '  w.write(dst);ok=True;'
                . ' except Exception:'
                . '  pass;';
            @shell_exec('python3 -c ' . escapeshellarg($py) . ' ' . $escSrc . ' ' . $escDst . ' 2>/dev/null');
            if ($this->isValidPdf($dst)) {
                return true;
            }
            @unlink($dst);
        }

        return false;
    }

    private function isValidPdf(string $path): bool
    {
        if (! is_file($path) || filesize($path) < 10) {
            return false;
        }
        $head = @file_get_contents($path, false, null, 0, 8);
        return $head !== false && strpos($head, '%PDF') === 0;
    }

    private function decodeFlateStream(string $data): ?string
    {
        $d = @gzuncompress($data);
        if ($d !== false) {
            return $d;
        }
        $d = @gzinflate($data);
        if ($d !== false) {
            return $d;
        }
        if (strlen($data) > 6) {
            $d = @gzinflate(substr($data, 2, -4));
            if ($d !== false) {
                return $d;
            }
        }

        return null;
    }

    /**
     * Pure-PHP: expand /ObjStm, drop /XRef stream + /Linearized, rebuild xref klasik PDF-1.4.
     * Cukup untuk file seperti Adobe Acrobat Image Conversion (N kecil, FlateDecode).
     */
    private function cleanPurePhp(string $src, string $dst): bool
    {
        $raw = @file_get_contents($src);
        if ($raw === false || strlen($raw) < 10 || strpos($raw, '%PDF') === false) {
            return false;
        }

        preg_match_all('/(\d+)\s+(\d+)\s+obj\b/', $raw, $m, PREG_OFFSET_CAPTURE);
        if (empty($m[0])) {
            return false;
        }

        $count = count($m[0]);
        $objs = [];
        for ($i = 0; $i < $count; $i++) {
            $num = (int) $m[1][$i][0];
            $gen = (int) $m[2][$i][0];
            $start = $m[0][$i][1];
            $end = ($i + 1 < $count) ? $m[0][$i + 1][1] : strlen($raw);
            $chunk = substr($raw, $start, $end - $start);
            $endPos = strpos($chunk, 'endobj');
            if ($endPos === false) {
                continue;
            }
            $rawObj = substr($chunk, 0, $endPos + 6);
            $objKwPos = strpos($rawObj, 'obj');
            $streamPos = strpos($rawObj, 'stream');
            if ($streamPos !== false && $streamPos > $objKwPos) {
                $dict = substr($rawObj, $objKwPos + 3, $streamPos - ($objKwPos + 3));
            } else {
                $dict = substr($rawObj, $objKwPos + 3, $endPos - ($objKwPos + 3));
            }
            // Simpan kemunculan terakhir (incremental update)
            $objs[$num] = ['gen' => $gen, 'raw' => $rawObj, 'dict' => $dict];
        }

        if (empty($objs)) {
            return false;
        }

        $rootNum = null;
        $rootGen = 0;
        $infoNum = null;
        $infoGen = 0;
        if (preg_match('/\/Root\s+(\d+)\s+(\d+)\s+R/', $raw, $rm)) {
            $rootNum = (int) $rm[1];
            $rootGen = (int) $rm[2];
        }
        if (preg_match('/\/Info\s+(\d+)\s+(\d+)\s+R/', $raw, $im)) {
            $infoNum = (int) $im[1];
            $infoGen = (int) $im[2];
        }
        if ($rootNum === null) {
            foreach ($objs as $num => $o) {
                if (strpos($o['dict'], '/Catalog') !== false) {
                    $rootNum = $num;
                    $rootGen = $o['gen'];
                    break;
                }
            }
        }
        if ($rootNum === null) {
            return false;
        }

        $plain = [];
        $objStmRaws = [];
        foreach ($objs as $num => $o) {
            $dict = $o['dict'];
            if ((bool) preg_match('#/Type\s*/XRef#', $dict) || strpos($dict, '/Linearized') !== false) {
                continue;
            }
            if (strpos($dict, '/ObjStm') !== false) {
                $objStmRaws[] = $o + ['num' => $num];
                continue;
            }
            $plain[$num] = $o['raw'];
        }

        $expanded = 0;
        foreach ($objStmRaws as $o) {
            $rawObj = $o['raw'];
            $dict = $o['dict'];
            if (! preg_match('/\/N\s+(\d+)/', $dict, $nm)) {
                continue;
            }
            if (! preg_match('/\/First\s+(\d+)/', $dict, $fm)) {
                continue;
            }
            $n = (int) $nm[1];
            $first = (int) $fm[1];
            if ($n <= 0 || $n > 500) {
                continue;
            }
            $streamPos = strpos($rawObj, 'stream');
            $endStreamPos = strpos($rawObj, 'endstream');
            if ($streamPos === false || $endStreamPos === false || $endStreamPos <= $streamPos) {
                continue;
            }
            $s = $streamPos + 6;
            while ($s < strlen($rawObj) && ($rawObj[$s] === "\r" || $rawObj[$s] === "\n")) {
                $s++;
            }
            $streamData = substr($rawObj, $s, $endStreamPos - $s);
            if (strpos($dict, 'FlateDecode') !== false) {
                $dec = $this->decodeFlateStream($streamData);
                if ($dec === null) {
                    $dec = $this->decodeFlateStream(rtrim($streamData, "\r\n"));
                }
                if ($dec === null) {
                    continue;
                }
            } else {
                $dec = $streamData;
            }
            if (strlen($dec) < $first) {
                continue;
            }
            $nums = preg_split('/\s+/', trim(substr($dec, 0, $first)));
            if (! is_array($nums) || count($nums) < 2 * $n) {
                continue;
            }
            for ($j = 0; $j < $n; $j++) {
                $objNum = (int) $nums[2 * $j];
                $off = (int) $nums[2 * $j + 1];
                $nextOff = ($j + 1 < $n) ? (int) $nums[2 * ($j + 1) + 1] : (strlen($dec) - $first);
                $len = $nextOff - $off;
                if ($objNum <= 0 || $off < 0 || $len <= 0) {
                    continue;
                }
                $body = substr($dec, $first + $off, $len);
                if ($body === false || trim($body) === '') {
                    continue;
                }
                $plain[$objNum] = $objNum . " 0 obj\n" . trim($body) . "\nendobj";
                $expanded++;
            }
        }

        if ($expanded === 0 && empty($objStmRaws)) {
            return false;
        }
        if (empty($plain) || ! isset($plain[$rootNum])) {
            return false;
        }

        ksort($plain, SORT_NUMERIC);
        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($plain as $num => $rawObj) {
            $offsets[$num] = strlen($out);
            $t = rtrim($rawObj);
            if (substr($t, -6) !== 'endobj') {
                $t .= "\nendobj";
            }
            $out .= $t . "\n";
        }
        $maxObj = max(array_keys($plain));
        $xrefPos = strlen($out);
        $out .= 'xref' . "\n" . '0 ' . ($maxObj + 1) . "\n";
        for ($i = 0; $i <= $maxObj; $i++) {
            $out .= isset($offsets[$i])
                ? sprintf('%010d 00000 n ' . "\n", $offsets[$i])
                : "0000000000 65535 f \n";
        }
        $out .= 'trailer' . "\n" . '<< /Size ' . ($maxObj + 1) . ' /Root ' . $rootNum . ' ' . $rootGen . ' R';
        if ($infoNum !== null && isset($plain[$infoNum])) {
            $out .= ' /Info ' . $infoNum . ' ' . $infoGen . ' R';
        }
        $out .= " >>\nstartxref\n{$xrefPos}\n%%EOF";

        return @file_put_contents($dst, $out) !== false;
    }
}
