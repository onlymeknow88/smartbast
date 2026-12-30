{{-- Lampiran BAPP: status persetujuan (tanpa tabel).
     HANYA tampil setelah Submit (DocStatus bukan Draft). Saat Draft tidak output apa-apa.
     Blok tanda tangan basah sudah pindah ke pdf.partials.bapp-wetsign
     (tepat di bawah footnote DoA, hanya saat Draft).
     Variabel: $baAppWfs (alur lama / ba_app_wfs) dan $customSteps (alur
     kustom). Keduanya tidak pernah dicampur — kustom diprioritaskan. --}}
@if (($beritaAcara->DocStatus ?? 'Draft') !== 'Draft')
    <div style="page-break-before: always; font-family: Arial; width: 100%;">
        <p style="font-size: 14px; font-weight: bold; text-align: center; margin: 0 0 4px 0;">
            STATUS PERSETUJUAN / APPROVAL STATUS
        </p>
        <p style="font-size: 12px; text-align: center; margin: 0 0 12px 0;">
            {{ $beritaAcara->DocNum ?? '' }} ({{ $beritaAcara->BAType ?? 'BAPP' }})
        </p>

        @php($approvalRows = count($customSteps ?? []) > 0 ? $customSteps : $baAppWfs ?? [])
        @if (count($customSteps ?? []) > 0)
            <p style="font-size: 12px; margin: 0 0 8px 0;">
                <span style="font-weight: bold;">Alur :</span> Approval Kustom (disusun di halaman Custom Approval)
            </p>
        @endif

        @forelse ($approvalRows as $item)
            <div style="border-bottom: 1px solid #C1C1C1; padding: 6px 0;">
                <p style="font-size: 12px; margin: 0;">
                    <span style="font-weight: bold;">Approver Level :</span>
                    @if (!empty($item->LevelLabel))
                        {{ $item->LevelLabel }}
                    @else
                        @switch($item->ApprovalLevel)
                            @case('Checker')
                                Reviewer
                            @break

                            @case('Depthead')
                                Department Head
                            @break

                            @case('Divhead')
                                Division Head
                            @break

                            @case('Director')
                                Director
                            @break

                            @default
                                {{ $item->ApprovalLevel }}
                        @endswitch
                    @endif
                </p>
                <p style="font-size: 12px; margin: 0;">
                    <span style="font-weight: bold;">Approver Name :</span> {{ $item->ApproverName ?? '-' }}
                </p>
                <p style="font-size: 12px; margin: 0;">
                    <span style="font-weight: bold;">Date Approval :</span>
                    @if (count($customSteps ?? []) > 0 && !empty($item->ActionDate))
                        {{ \Illuminate\Support\Carbon::parse($item->ActionDate)->format('d-m-Y H:i') }}
                    @else
                        {{ $item->ActionDate ?? '-' }}
                    @endif
                </p>
                <p style="font-size: 12px; margin: 0;">
                    <span style="font-weight: bold;">Status :</span>
                    @switch($item->Action)
                        @case('APP')
                            Approved
                        @break

                        @case('REJ')
                            Rejected
                        @break

                        @case('ONP')
                            OnProgress
                        @break

                        @default
                            Waiting
                    @endswitch
                </p>
            </div>
            @empty
                <p style="font-size: 12px; margin: 0 0 12px 0;">
                    Persetujuan sedang diproses.
                </p>
            @endforelse
        </div>
    @endif
