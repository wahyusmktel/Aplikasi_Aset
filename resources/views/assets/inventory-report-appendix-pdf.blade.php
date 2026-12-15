<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Lampiran Daftar Inventaris Aset - {{ $periodLabel }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 11mm 12mm 13mm 12mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            color: #1F2937;
            font-size: 8.5px;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }

        /* ISO Header Style */
        .iso-header {
            width: 100%;
            border: 1.5px solid #111827;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .iso-header td {
            border: 1px solid #111827;
            padding: 4px 6px;
            vertical-align: middle;
        }
        .iso-logo-cell {
            width: 9%;
            text-align: center;
        }
        .iso-title-cell {
            width: 63%;
            text-align: center;
            font-weight: bold;
        }
        .iso-meta-label {
            width: 11%;
            font-size: 8px;
            background-color: #F3F4F6;
            color: #374151;
        }
        .iso-meta-value {
            width: 17%;
            font-size: 8px;
            font-weight: bold;
            color: #111827;
        }

        /* Landscape Appendix Table - Formal Gray Headers */
        table.inv-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.inv-table thead {
            display: table-header-group;
        }
        table.inv-table th,
        table.inv-table td {
            border: 1px solid #9CA3AF;
            padding: 3px 4px;
            font-size: 7px;
            line-height: 1.3;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        table.inv-table th {
            background-color: #E5E7EB;
            color: #111827;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            font-size: 7px;
            padding: 4.5px 4px;
            border-bottom: 1.5px solid #4B5563;
        }
        table.inv-table tbody tr:nth-child(even) td {
            background-color: #F9FAFB;
        }
        table.inv-table tfoot td {
            background-color: #F3F4F6;
            color: #111827;
            font-weight: bold;
            font-size: 7.5px;
            padding: 5px 4px;
            border-top: 1.5px solid #111827;
        }

        .code-ypt {
            font-family: 'Courier', monospace;
            font-size: 6.5px;
            font-weight: bold;
            color: #111827;
        }

        /* Signature Block */
        .sign-wrapper {
            margin-top: 20px;
            page-break-inside: avoid;
        }
        .sign-table {
            width: 100%;
            border-collapse: collapse;
            border: none;
        }
        .sign-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            border: none;
            padding: 4px 12px;
            font-size: 9px;
            color: #111827;
        }
        .sign-space {
            height: 52px;
        }
        .sign-qr {
            margin: 5px auto 3px;
            text-align: center;
        }
        .sign-qr img {
            width: 64px;
            height: 64px;
        }
        .sign-name {
            font-weight: bold;
            text-decoration: underline;
            font-size: 9.5px;
        }
        .sign-nip {
            font-size: 8px;
            color: #374151;
            margin-top: 2px;
        }
        .sign-role {
            font-size: 8.5px;
            color: #374151;
        }
        .sign-footer {
            margin-top: 10px;
            font-size: 7.5px;
            color: #4B5563;
            border-top: 1px solid #D1D5DB;
            padding-top: 5px;
            text-align: center;
        }
    </style>
</head>
<body>

    <table class="iso-header">
        <tr>
            <td rowspan="3" class="iso-logo-cell">
                @if($logo && file_exists(public_path('storage/' . $logo)))
                    <img src="{{ public_path('storage/' . $logo) }}" style="width: 46px;">
                @else
                    <div style="font-weight: bold; font-size: 9px;">LOGO</div>
                @endif
            </td>
            <td rowspan="2" class="iso-title-cell">
                <div style="font-size: 11px; margin-bottom: 1px;">SMK TELKOM LAMPUNG</div>
                <div style="font-size: 7.5px; font-weight: normal;">
                    Jl. Raya Gadingrejo, RT001/RW002 Gadingrejo Timur, Kec. Gadingrejo, Kab. Pringsewu, Lampung 35374
                </div>
            </td>
            <td class="iso-meta-label">No. Dokumen</td>
            <td class="iso-meta-value">{{ $docNumber }}</td>
        </tr>
        <tr>
            <td class="iso-meta-label">Lampiran</td>
            <td class="iso-meta-value">Daftar Inventaris Aset</td>
        </tr>
        <tr>
            <td class="iso-title-cell" style="font-size: 8.5px; padding: 3px;">
                LAMPIRAN INVENTARISASI &amp; LABELING ASET - {{ strtoupper($periodLabel) }}
            </td>
            <td class="iso-meta-label">Unit Kerja</td>
            <td class="iso-meta-value">Unit Sarpras</td>
        </tr>
    </table>

    <table class="inv-table">
        <thead>
            <tr>
                <th style="width: 24px;">No</th>
                <th style="width: 118px;">Kode Aset YPT / Label</th>
                <th style="width: 135px;">Nama Barang</th>
                <th style="width: 68px;">Kategori</th>
                <th style="width: 28px;">Thn</th>
                <th style="width: 68px;">Gedung</th>
                <th style="width: 78px;">Ruangan</th>
                <th style="width: 82px;">Unit / PIC</th>
                <th style="width: 80px;">Fungsi &amp; Sumber Dana</th>
                <th style="width: 46px;">Status</th>
                <th style="width: 68px;">Harga (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($assets as $index => $asset)
                <tr>
                    <td style="text-align: center;">{{ $index + 1 }}</td>
                    <td class="code-ypt">{{ $asset->asset_code_ypt ?? '-' }}</td>
                    <td style="font-weight: bold; color: #111827;">{{ $asset->name ?? '-' }}</td>
                    <td>{{ $asset->category->name ?? '-' }}</td>
                    <td style="text-align: center;">{{ $asset->purchase_year ?? '-' }}</td>
                    <td>{{ $asset->building->name ?? '-' }}</td>
                    <td>{{ $asset->room->name ?? '-' }}</td>
                    <td>
                        {{ $asset->department->name ?? '-' }}
                        @if($asset->personInCharge)
                            <br><span style="color: #6B7280; font-size: 6.5px;">PIC: {{ $asset->personInCharge->name }}</span>
                        @endif
                    </td>
                    <td>
                        {{ $asset->assetFunction->name ?? '-' }}
                        @if($asset->fundingSource)
                            <br><span style="color: #6B7280; font-size: 6.5px;">{{ $asset->fundingSource->name }}</span>
                        @endif
                    </td>
                    <td style="text-align: center; font-weight: bold;">{{ $asset->current_status ?? 'Tersedia' }}</td>
                    <td style="text-align: right;">{{ number_format((float) ($asset->purchase_cost ?? 0), 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" style="text-align: center; padding: 18px; color: #6B7280;">
                        Tidak ada data aset ditemukan untuk {{ $periodLabel }}.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2" style="text-align: center;">TOTAL</td>
                <td colspan="8">
                    {{ number_format($totalAssets) }} Unit Aset ({{ number_format($labeledCount) }} Terlabel Kode YPT)
                </td>
                <td style="text-align: right;">Rp {{ number_format($totalValue, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    {{-- TANDA TANGAN BAGIAN PALING BAWAH --}}
    @php
        $hasAnyDigital = !empty($leftData['doc']) || !empty($rightData['doc']);
    @endphp
    <div class="sign-wrapper">
        <table class="sign-table">
            <tr>
                {{-- KIRI: Kaur Sarpra --}}
                <td>
                    <div>&nbsp;</div>
                    <div>&nbsp;</div>
                    <div class="sign-role">{{ $leftTitle }}</div>
                    @if(!empty($leftData['qr']))
                        <div class="sign-qr"><img src="{{ $leftData['qr'] }}"></div>
                    @else
                        <div class="sign-space"></div>
                    @endif
                    <div class="sign-name">{{ $leftName }}</div>
                    @if(!empty($leftNip))
                        <div class="sign-nip">NIP. {{ $leftNip }}</div>
                    @endif
                </td>

                {{-- KANAN: Mengetahui Kepala Sekolah --}}
                <td>
                    <div>{{ $signLocationDate }}</div>
                    <div>Mengetahui</div>
                    <div class="sign-role">{{ $rightTitle }}</div>
                    @if(!empty($rightData['qr']))
                        <div class="sign-qr"><img src="{{ $rightData['qr'] }}"></div>
                    @else
                        <div class="sign-space"></div>
                    @endif
                    <div class="sign-name">{{ $rightName }}</div>
                    @if(!empty($rightNip))
                        <div class="sign-nip">NIP. {{ $rightNip }}</div>
                    @endif
                </td>
            </tr>
        </table>

        @if($hasAnyDigital)
            <div class="sign-footer">
                <strong>*)</strong> Scan QR Code pada tanda tangan untuk memverifikasi keaslian tanda tangan digital secara online di:
                <strong>{{ url('/verify/signature') }}/{token}</strong>
            </div>
        @endif
    </div>

</body>
</html>
