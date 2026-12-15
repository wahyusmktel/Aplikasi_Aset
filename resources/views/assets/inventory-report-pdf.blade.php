<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Inventaris & Labeling Aset - {{ $periodLabel }}</title>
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
            color: #1E293B;
            font-size: 9px;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }

        .cover-section {
            page-break-after: always;
        }

        .summary-section {
            page-break-after: always;
        }

        /* Cover Styling (A4 Landscape 297x210mm, printable ~273x186mm) */
        .cover-frame {
            border: 2px solid #991B1B;
            padding: 16px 24px;
            height: 168mm;
            position: relative;
            background-color: #FFFFFF;
        }
        .cover-top-bar {
            height: 7px;
            background-color: #991B1B;
            margin: -16px -24px 14px -24px;
        }
        .cover-badge {
            display: inline-block;
            background-color: #FEF2F2;
            color: #991B1B;
            border: 1px solid #FECACA;
            padding: 4px 14px;
            font-size: 8px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-top: 8px;
        }
        .cover-title {
            font-size: 22px;
            font-weight: bold;
            color: #0F172A;
            line-height: 1.25;
            margin: 10px 0 6px 0;
            text-transform: uppercase;
        }
        .cover-subtitle {
            font-size: 10.5px;
            color: #475569;
            margin: 0 0 18px 0;
        }
        .cover-grid {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        .cover-info-box {
            background-color: #F8FAFC;
            border: 1px solid #CBD5E1;
            border-left: 5px solid #991B1B;
            padding: 12px 16px;
        }
        .cover-info-table {
            width: 100%;
            border-collapse: collapse;
        }
        .cover-info-table td {
            padding: 4px 4px;
            font-size: 9px;
            vertical-align: top;
        }
        .cover-kpi-card {
            background-color: #FFFFFF;
            border: 1px solid #CBD5E1;
            border-left: 4px solid #991B1B;
            padding: 10px 14px;
            margin-bottom: 8px;
        }
        .cover-kpi-label {
            font-size: 7.5px;
            color: #64748B;
            text-transform: uppercase;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin-bottom: 3px;
        }
        .cover-kpi-val {
            font-size: 13.5px;
            font-weight: bold;
            color: #0F172A;
        }
        .cover-footer {
            position: absolute;
            bottom: 16px;
            left: 28px;
            right: 28px;
            border-top: 1.5px solid #991B1B;
            padding-top: 9px;
            text-align: center;
        }

        /* ISO Header Style */
        .iso-header {
            width: 100%;
            border: 1.5px solid #0F172A;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .iso-header td {
            border: 1px solid #0F172A;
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
            background-color: #F8FAFC;
            color: #334155;
        }
        .iso-meta-value {
            width: 17%;
            font-size: 8px;
            font-weight: bold;
            color: #0F172A;
        }

        /* Section Headings & Tables */
        .sec-title {
            font-size: 10px;
            font-weight: bold;
            color: #991B1B;
            text-transform: uppercase;
            border-bottom: 1.5px solid #991B1B;
            padding-bottom: 2px;
            margin: 10px 0 6px 0;
        }

        table.std-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        table.std-table th,
        table.std-table td {
            border: 1px solid #CBD5E1;
            padding: 3.5px 6px;
            font-size: 8px;
            vertical-align: middle;
        }
        table.std-table th {
            background-color: #1E293B;
            color: #FFFFFF;
            font-weight: bold;
            text-align: left;
        }
        table.std-table tr:nth-child(even) td {
            background-color: #F8FAFC;
        }

        /* Landscape Appendix Table */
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
            border: 1px solid #94A3B8;
            padding: 3px 4px;
            font-size: 7px;
            line-height: 1.3;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        table.inv-table th {
            background-color: #1E293B;
            color: #FFFFFF;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            font-size: 7px;
            padding: 4.5px 4px;
        }
        table.inv-table tbody tr:nth-child(even) td {
            background-color: #F8FAFC;
        }
        table.inv-table tfoot td {
            background-color: #F1F5F9;
            font-weight: bold;
            font-size: 7.5px;
            padding: 5px 4px;
            border-top: 1.5px solid #0F172A;
        }

        .code-ypt {
            font-family: 'Courier', monospace;
            font-size: 6.5px;
            font-weight: bold;
            color: #991B1B;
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
            color: #0F172A;
        }
        .sign-space {
            height: 52px;
        }
        .sign-name {
            font-weight: bold;
            text-decoration: underline;
            font-size: 9.5px;
        }
        .sign-role {
            font-size: 8.5px;
            color: #334155;
        }
    </style>
</head>
<body>

    {{-- ===================================================================== --}}
    {{-- HALAMAN 1: COVER LAPORAN (A4 LANDSCAPE)                               --}}
    {{-- ===================================================================== --}}
    <div class="cover-section">
        <div class="cover-frame">
            <div class="cover-top-bar"></div>

            <table style="width: 100%; border-collapse: collapse; border-bottom: 1.5px solid #E2E8F0; padding-bottom: 10px; margin-bottom: 14px;">
                <tr>
                    <td style="width: 72px; vertical-align: middle;">
                        @if($logo && file_exists(public_path('storage/' . $logo)))
                            <img src="{{ public_path('storage/' . $logo) }}" style="width: 62px;">
                        @endif
                    </td>
                    <td style="vertical-align: middle;">
                        <div style="font-size: 10px; font-weight: bold; color: #991B1B; letter-spacing: 1.5px; text-transform: uppercase;">
                            YAYASAN PENDIDIKAN TELKOM
                        </div>
                        <div style="font-size: 17px; font-weight: bold; color: #0F172A; margin-top: 2px;">
                            SMK TELKOM LAMPUNG
                        </div>
                        <div style="font-size: 8.5px; color: #64748B; margin-top: 2px;">
                            Terakreditasi A &middot; Sekolah Menengah Kejuruan Bidang Teknologi Informasi &amp; Komunikasi
                        </div>
                    </td>
                    <td style="text-align: right; vertical-align: middle;">
                        <span class="cover-badge">Standar Mutu ISO &middot; Unit Sarpras</span>
                    </td>
                </tr>
            </table>

            <div style="text-align: center; margin-bottom: 14px;">
                <h1 class="cover-title">
                    Laporan Inventarisasi &amp; Labeling Aset Sekolah
                </h1>
                <p class="cover-subtitle">
                    Rekapitulasi Pengelolaan Aset, Kodifikasi Label YPT, Distribusi Lokasi, dan Status Kondisi Barang Milik Sekolah
                </p>
            </div>

            <table class="cover-grid">
                <tr>
                    <td style="width: 62%; vertical-align: top; padding-right: 14px;">
                        <div class="cover-info-box">
                            <table class="cover-info-table">
                                <tr>
                                    <td style="width: 36%; color: #64748B; font-weight: bold;">PERIODE LAPORAN</td>
                                    <td style="width: 4%;">:</td>
                                    <td style="font-weight: bold; color: #991B1B;">{{ strtoupper($periodLabel) }}</td>
                                </tr>
                                <tr>
                                    <td style="color: #64748B; font-weight: bold;">UNIT PENANGGUNG JAWAB</td>
                                    <td>:</td>
                                    <td style="font-weight: bold; color: #0F172A;">Unit Sarana Prasarana (Sarpras)</td>
                                </tr>
                                <tr>
                                    <td style="color: #64748B; font-weight: bold;">NOMOR DOKUMEN ISO</td>
                                    <td>:</td>
                                    <td style="font-weight: bold; color: #0F172A;">{{ $docNumber }}</td>
                                </tr>
                                <tr>
                                    <td style="color: #64748B; font-weight: bold;">PENYUSUN / KAUR SARPRA</td>
                                    <td>:</td>
                                    <td>{{ $leftName }} ({{ $leftTitle }})</td>
                                </tr>
                                <tr>
                                    <td style="color: #64748B; font-weight: bold;">DISAHKAN OLEH</td>
                                    <td>:</td>
                                    <td>{{ $rightName }} ({{ $rightTitle }})</td>
                                </tr>
                                <tr>
                                    <td style="color: #64748B; font-weight: bold;">TANGGAL PENERBITAN</td>
                                    <td>:</td>
                                    <td>{{ $signLocationDate }}</td>
                                </tr>
                            </table>
                        </div>
                    </td>
                    <td style="width: 38%; vertical-align: top;">
                        <div class="cover-kpi-card">
                            <div class="cover-kpi-label">Total Aset Terdata</div>
                            <div class="cover-kpi-val">{{ number_format($totalAssets) }} Unit</div>
                        </div>
                        <div class="cover-kpi-card">
                            <div class="cover-kpi-label">Cakupan Labeling Kode YPT</div>
                            <div class="cover-kpi-val" style="color: #047857;">
                                {{ $totalAssets > 0 ? round(($labeledCount / $totalAssets) * 100, 1) : 0 }}%
                                <span style="font-size: 9.5px; color: #475569; font-weight: normal;">({{ number_format($labeledCount) }} Unit)</span>
                            </div>
                        </div>
                        <div class="cover-kpi-card" style="margin-bottom: 0;">
                            <div class="cover-kpi-label">Total Nilai Perolehan</div>
                            <div class="cover-kpi-val">Rp {{ number_format($totalValue, 0, ',', '.') }}</div>
                        </div>
                    </td>
                </tr>
            </table>

            <div class="cover-footer">
                <div style="font-size: 9.5px; font-weight: bold; color: #0F172A;">SMK TELKOM LAMPUNG - UNIT SARANA PRASARANA</div>
                <div style="font-size: 8px; color: #475569; margin-top: 2px;">
                    Jl. Raya Gadingrejo, RT001/RW002 Gadingrejo Timur, Kec. Gadingrejo, Kab. Pringsewu, Lampung 35374 &middot; TAHUN ANGGARAN {{ ($year && $year !== 'all') ? $year : date('Y') }}
                </div>
            </div>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- HALAMAN 2: RINGKASAN LAPORAN STANDAR ISO (A4 LANDSCAPE)               --}}
    {{-- ===================================================================== --}}
    <div class="summary-section">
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
                <td class="iso-meta-label">No. Revisi</td>
                <td class="iso-meta-value">00</td>
            </tr>
            <tr>
                <td class="iso-title-cell" style="font-size: 8.5px; padding: 3px;">
                    LAPORAN INVENTARISASI &amp; LABELING ASET - UNIT SARPRAS
                </td>
                <td class="iso-meta-label">Periode</td>
                <td class="iso-meta-value">{{ ($year && $year !== 'all') ? "Jan - Des {$year}" : 'Semua Tahun' }}</td>
            </tr>
        </table>

        <div class="sec-title">I. Pendahuluan &amp; Ringkasan Eksekutif</div>
        <p style="margin: 0 0 8px 0; text-align: justify; font-size: 8.5px;">
            Laporan ini disusun oleh <strong>Unit Sarana Prasarana (Sarpras) SMK Telkom Lampung</strong> sebagai bentuk pertanggungjawaban pengelolaan barang inventaris sekolah serta pelaksanaan kodifikasi label aset standar Yayasan Pendidikan Telkom (YPT) untuk <strong>{{ $periodLabel }}</strong>. Seluruh data mencakup aset aktif yang tercatat pada sistem manajemen aset sekolah beserta status kelayakan dan sebaran ruangannya.
        </p>

        <table class="std-table">
            <thead>
                <tr>
                    <th style="width: 25%; text-align: center;">Total Aset Tercatat</th>
                    <th style="width: 25%; text-align: center;">Sudah Berlabel Kode YPT</th>
                    <th style="width: 25%; text-align: center;">Cakupan Labeling</th>
                    <th style="width: 25%; text-align: center;">Total Nilai Perolehan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="text-align: center; font-weight: bold; font-size: 9.5px;">{{ number_format($totalAssets) }} Unit</td>
                    <td style="text-align: center; font-weight: bold; font-size: 9.5px;">{{ number_format($labeledCount) }} Unit</td>
                    <td style="text-align: center; font-weight: bold; font-size: 9.5px; color: #047857;">
                        {{ $totalAssets > 0 ? round(($labeledCount / $totalAssets) * 100, 1) : 0 }}%
                    </td>
                    <td style="text-align: center; font-weight: bold; font-size: 9.5px;">Rp {{ number_format($totalValue, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>

        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 56%; vertical-align: top; padding-right: 10px;">
                    <div class="sec-title">II. Rekapitulasi Inventarisasi &amp; Labeling per Kategori</div>
                    <table class="std-table">
                        <thead>
                            <tr>
                                <th style="width: 24px; text-align: center;">No</th>
                                <th>Kategori Aset</th>
                                <th style="width: 56px; text-align: center;">Unit</th>
                                <th style="width: 60px; text-align: center;">Terlabel</th>
                                <th style="width: 46px; text-align: center;">%</th>
                                <th style="width: 95px; text-align: right;">Total Nilai (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($categorySummary as $catName => $catStat)
                                <tr>
                                    <td style="text-align: center;">{{ $loop->iteration }}</td>
                                    <td style="font-weight: bold;">{{ $catName }}</td>
                                    <td style="text-align: center;">{{ number_format($catStat['count']) }}</td>
                                    <td style="text-align: center;">{{ number_format($catStat['labeled']) }}</td>
                                    <td style="text-align: center;">
                                        {{ $catStat['count'] > 0 ? round(($catStat['labeled'] / $catStat['count']) * 100, 1) : 0 }}%
                                    </td>
                                    <td style="text-align: right;">{{ number_format($catStat['value'], 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" style="text-align: center; color: #64748B;">Tidak ada data aset pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>
                <td style="width: 44%; vertical-align: top; padding-left: 10px;">
                    <div class="sec-title">III. Status Operasional / Kondisi</div>
                    <table class="std-table">
                        <thead>
                            <tr>
                                <th>Status Kondisi</th>
                                <th style="width: 75px; text-align: center;">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($statusSummary as $stName => $stCount)
                                <tr>
                                    <td style="font-weight: bold;">{{ $stName }}</td>
                                    <td style="text-align: center;">{{ number_format($stCount) }} Unit</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" style="text-align: center;">-</td></tr>
                            @endforelse
                        </tbody>
                    </table>

                    <div class="sec-title">IV. Sebaran Lokasi Gedung</div>
                    <table class="std-table">
                        <thead>
                            <tr>
                                <th>Lokasi Gedung</th>
                                <th style="width: 75px; text-align: center;">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($buildingSummary as $bldName => $bldCount)
                                <tr>
                                    <td style="font-weight: bold;">{{ $bldName }}</td>
                                    <td style="text-align: center;">{{ number_format($bldCount) }} Unit</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" style="text-align: center;">-</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>

        <p style="font-size: 8px; color: #475569; margin-top: 4px;">
            <em>Catatan: Rincian lengkap masing-masing unit barang beserta kode label YPT terlampir pada halaman Lampiran Daftar Inventarisasi Aset di halaman berikutnya.</em>
        </p>
    </div>

    {{-- ===================================================================== --}}
    {{-- HALAMAN 3+: LAMPIRAN DAFTAR INVENTARIS ASET (A4 LANDSCAPE)            --}}
    {{-- ===================================================================== --}}
    <div class="appendix-section">
        <table class="iso-header" style="margin-bottom: 10px;">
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
                        <td style="font-weight: bold; color: #0F172A;">{{ $asset->name ?? '-' }}</td>
                        <td>{{ $asset->category->name ?? '-' }}</td>
                        <td style="text-align: center;">{{ $asset->purchase_year ?? '-' }}</td>
                        <td>{{ $asset->building->name ?? '-' }}</td>
                        <td>{{ $asset->room->name ?? '-' }}</td>
                        <td>
                            {{ $asset->department->name ?? '-' }}
                            @if($asset->personInCharge)
                                <br><span style="color: #64748B; font-size: 6.5px;">PIC: {{ $asset->personInCharge->name }}</span>
                            @endif
                        </td>
                        <td>
                            {{ $asset->assetFunction->name ?? '-' }}
                            @if($asset->fundingSource)
                                <br><span style="color: #64748B; font-size: 6.5px;">{{ $asset->fundingSource->name }}</span>
                            @endif
                        </td>
                        <td style="text-align: center; font-weight: bold;">{{ $asset->current_status ?? 'Tersedia' }}</td>
                        <td style="text-align: right;">{{ number_format((float) ($asset->purchase_cost ?? 0), 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" style="text-align: center; padding: 18px; color: #64748B;">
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
        <div class="sign-wrapper">
            <table class="sign-table">
                <tr>
                    {{-- KIRI: Kaur Sarpra --}}
                    <td>
                        <div>&nbsp;</div>
                        <div>&nbsp;</div>
                        <div class="sign-role">{{ $leftTitle }}</div>
                        <div class="sign-space"></div>
                        <div class="sign-name">{{ $leftName }}</div>
                    </td>

                    {{-- KANAN: Mengetahui Kepala Sekolah --}}
                    <td>
                        <div>{{ $signLocationDate }}</div>
                        <div>Mengetahui</div>
                        <div class="sign-role">{{ $rightTitle }}</div>
                        <div class="sign-space"></div>
                        <div class="sign-name">{{ $rightName }}</div>
                    </td>
                </tr>
            </table>
        </div>
    </div>

</body>
</html>
