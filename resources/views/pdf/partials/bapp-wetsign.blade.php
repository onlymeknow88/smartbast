{{-- Blok tanda tangan basah BAPP: kiri Diajukan (vendor + PIC), kanan Disetujui (perusahaan).
     Dipasang tepat di bawah footnote "* Penandatanganan menyesuaikan dengan matrix DoA".
     HANYA tampil saat Draft (disembunyikan setelah Submit).
     Variabel yang tersedia: $beritaAcara, $project, $isDraft (opsional). --}}
@if(($beritaAcara->DocStatus ?? 'Draft') === 'Draft')
@php($signOrchart = $orchart ?? GetOrchart($project))
@php($isEn = ($lang ?? 'id') === 'en')
<table style="width: 100%; border-collapse: collapse; font-family: Arial; margin-top: 12px;">
    <tr style="vertical-align: top;">
        <td style="width: 50%; text-align: center; padding: 0 12px;">
            <p style="font-size: 12px; font-weight: bold; margin: 0;">{{ $isEn ? 'Submitted By' : 'Diajukan Oleh' }}</p>
            <p style="font-size: 12px; font-weight: bold; margin: 0;">{{ $project->vendor->VendorName ?? '-' }}</p>
            <div style="height: 90px;"></div>
            <p style="font-size: 12px; font-weight: bold; margin: 4px 0 0 0;text-decoration: underline;">{{ $project->PICName ?? '' }}</p>
            <p style="font-size: 12px; margin: 0;">{{ $project->PICPosition ?? '' }}</p>
        </td>
        <td style="width: 50%; text-align: center; padding: 0 12px;">
            <p style="font-size: 12px; font-weight: bold; margin: 0;">{{ $isEn ? 'Approved By' : 'Disetujui Oleh' }}</p>
            <p style="font-size: 12px; font-weight: bold; margin: 0;">{{ getCompany($project->Company) ?? $project->Company }}</p>
            <div style="height: 90px; line-height: 90px; text-align: center; font-size: 11px; font-style: italic; color: #555555;">
                {{ $isEn ? 'E-Approval via Web System' : 'E-Approval Melalui System WEB' }}
            </div>
            <p style="font-size: 12px; font-weight: bold; margin: 4px 0 0 0;text-decoration: underline;">{{ $signOrchart['Name'] ?? '-' }}</p>
            <p style="font-size: 12px; margin: 0;">@switch($signOrchart['Position'] ?? null)
                    @case('DeptHead')
                        Department Head
                    @break

                    @case('DivHead')
                        Division Head
                    @break

                    @default
                @endswitch</p>
        </td>
    </tr>
</table>
@endif
