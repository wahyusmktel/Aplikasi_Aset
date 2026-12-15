<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Inventaris & Labeling Aset - {{ $periodLabel }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm 15mm 14mm 15mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            color: #1F2937;
            font-size: 9.5px;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }

        .cover-section {
            page-break-after: always;
        }

        /* Cover Styling (A4 Portrait 210x297mm, printable ~180x269mm) */
        .cover-frame {
            border: 2px solid #991B1B;
            padding: 20px 24px;
            height: 244mm;
            position: relative;
            background-color: #FFFFFF;
        }
        .cover-top-bar {
            height: 8px;
            background-color: #991B1B;
            margin: -20px -24px 18px -24px;
        }
        .cover-accent-line {
            height: 2px;
            background-color: #D1D5DB;
            width: 100%;
            margin: 16px 0;
        }
        .cover-badge {
            display: inline-block;
            background-color: #F3F4F6;
            color: #374151;
            border: 1px solid #9CA3AF;
            padding: 5px 14px;
            font-size: 8.5px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-top: 22px;
        }
        .cover-title {
            font-size: 22px;
            font-weight: bold;
            color: #111827;
            line-height: 1.28;
            margin: 16px 0 8px 0;
            text-transform: uppercase;
        }
        .cover-subtitle {
            font-size: 11px;
            color: #4B5563;
            margin: 0 0 26px 0;
        }
        .cover-info-box {
            background-color: #F9FAFB;
            border: 1px solid #D1D5DB;
            border-left: 5px solid #991B1B;
            padding: 15px 18px;
            margin-bottom: 22px;
        }
        .cover-info-table {
            width: 100%;
            border-collapse: collapse;
        }
        .cover-info-table td {
            padding: 5px 4px;
            font-size: 9.5px;
            vertical-align: top;
        }
        .cover-kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 10px -8px 0 -8px;
        }
        .cover-kpi-card {
            background-color: #F9FAFB;
            border: 1px solid #D1D5DB;
            border-top: 3px solid #6B7280;
            padding: 12px 10px;
            text-align: center;
            width: 33.33%;
        }
        .cover-kpi-label {
            font-size: 7.5px;
            color: #6B7280;
            text-transform: uppercase;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }
        .cover-kpi-val {
            font-size: 13px;
            font-weight: bold;
            color: #111827;
        }
        .cover-footer {
            position: absolute;
            bottom: 22px;
            left: 26px;
            right: 26px;
            border-top: 1.5px solid #991B1B;
            padding-top: 10px;
            text-align: center;
        }

        /* ISO Header Style */
        .iso-header {
            width: 100%;
            border: 1.5px solid #111827;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .iso-header td {
            border: 1px solid #111827;
            padding: 4px 6px;
            vertical-align: middle;
        }
        .iso-logo-cell {
            width: 14%;
            text-align: center;
        }
        .iso-title-cell {
            width: 54%;
            text-align: center;
            font-weight: bold;
        }
        .iso-meta-label {
            width: 14%;
            font-size: 8px;
            background-color: #F3F4F6;
            color: #374151;
        }
        .iso-meta-value {
            width: 18%;
            font-size: 8px;
            font-weight: bold;
            color: #111827;
        }

        /* Section Headings & Gray Formal Tables */
        .sec-title {
            font-size: 10px;
            font-weight: bold;
            color: #111827;
            text-transform: uppercase;
            border-bottom: 1.5px solid #6B7280;
            padding-bottom: 3px;
            margin: 13px 0 7px 0;
        }

        table.std-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.std-table th,
        table.std-table td {
            border: 1px solid #9CA3AF;
            padding: 4.5px 6px;
            font-size: 8.5px;
            vertical-align: middle;
        }
        table.std-table th {
            background-color: #E5E7EB;
            color: #111827;
            font-weight: bold;
            text-align: left;
        }
        table.std-table tr:nth-child(even) td {
            background-color: #F9FAFB;
        }
    </style>
</head>
<body>

    {{-- ===================================================================== --}}
    {{-- HALAMAN 1: COVER LAPORAN (PORTRAIT A4)                                --}}
    {{-- ===================================================================== --}}
    <div class="cover-section">
        <div class="cover-frame">
            <div class="cover-top-bar"></div>

            <div style="text-align: center; margin-top: 8px;">
                @if($logo && file_exists(public_path('storage/' . $logo)))
                    <img src="{{ public_path('storage/' . $logo) }}" style="width: 74px; margin-bottom: 10px;">
                @endif
                <div style="font-size: 11px; font-weight: bold; color: #991B1B; letter-spacing: 1.5px; text-transform: uppercase;">
                    YAYASAN PENDIDIKAN TELKOM
                </div>
                <div style="font-size: 17px; font-weight: bold; color: #111827; margin-top: 3px; letter-spacing: 0.5px;">
                    SMK TELKOM LAMPUNG
                </div>
                <div style="font-size: 8.5px; color: #6B7280; margin-top: 3px;">
                    Terakreditasi A &middot; Sekolah Menengah Kejuruan Bidang Teknologi Informasi &amp; Komunikasi
                </div>
            </div>

            <div class="cover-accent-line"></div>

            <div style="text-align: center;">
                <span class="cover-badge">Laporan Standar Mutu ISO &middot; Unit Sarana Prasarana</span>

                <h1 class="cover-title">
                    Laporan Inventarisasi &amp;<br>Labeling Aset Sekolah
                </h1>
                <p class="cover-subtitle">
                    Rekapitulasi Pengelolaan Aset, Kodifikasi Label YPT, Distribusi Lokasi,<br>
                    dan Status Kondisi Barang Milik Sekolah
                </p>
            </div>

            <div class="cover-info-box">
                <table class="cover-info-table">
                    <tr>
                        <td style="width: 35%; color: #4B5563; font-weight: bold;">PERIODE LAPORAN</td>
                        <td style="width: 3%;">:</td>
                        <td style="font-weight: bold; color: #991B1B;">{{ strtoupper($periodLabel) }}</td>
                    </tr>
                    <tr>
                        <td style="color: #4B5563; font-weight: bold;">UNIT PENANGGUNG JAWAB</td>
                        <td>:</td>
                        <td style="font-weight: bold; color: #111827;">Unit Sarana Prasarana (Sarpras)</td>
                    </tr>
                    <tr>
                        <td style="color: #4B5563; font-weight: bold;">NOMOR DOKUMEN ISO</td>
                        <td>:</td>
                        <td style="font-weight: bold; color: #111827;">{{ $docNumber }}</td>
                    </tr>
                    <tr>
                        <td style="color: #4B5563; font-weight: bold;">PENYUSUN / KAUR SARPRA</td>
                        <td>:</td>
                        <td>{{ $leftName }} ({{ $leftTitle }})</td>
                    </tr>
                    <tr>
                        <td style="color: #4B5563; font-weight: bold;">DISAHKAN OLEH</td>
                        <td>:</td>
                        <td>{{ $rightName }} ({{ $rightTitle }})</td>
                    </tr>
                    <tr>
                        <td style="color: #4B5563; font-weight: bold;">TANGGAL PENERBITAN</td>
                        <td>:</td>
                        <td>{{ $signLocationDate }}</td>
                    </tr>
                </table>
            </div>

            <table class="cover-kpi-table">
                <tr>
                    <td class="cover-kpi-card">
                        <div class="cover-kpi-label">Total Aset Terdata</div>
                        <div class="cover-kpi-val">{{ number_format($totalAssets) }} Unit</div>
                    </td>
                    <td class="cover-kpi-card">
                        <div class="cover-kpi-label">Terlabel Kode YPT</div>
                        <div class="cover-kpi-val">
                            {{ $totalAssets > 0 ? round(($labeledCount / $totalAssets) * 100, 1) : 0 }}%
                        </div>
                    </td>
                    <td class="cover-kpi-card">
                        <div class="cover-kpi-label">Total Nilai Perolehan</div>
                        <div class="cover-kpi-val" style="font-size: 11.5px;">Rp {{ number_format($totalValue, 0, ',', '.') }}</div>
                    </td>
                </tr>
            </table>

            <div class="cover-footer">
                <div style="font-size: 9.5px; font-weight: bold; color: #111827;">SMK TELKOM LAMPUNG - UNIT SARANA PRASARANA</div>
                <div style="font-size: 8px; color: #4B5563; margin-top: 2px;">
                    Jl. Raya Gadingrejo, RT001/RW002 Gadingrejo Timur, Kec. Gadingrejo, Kab. Pringsewu, Lampung 35374
                </div>
                <div style="font-size: 8px; color: #991B1B; font-weight: bold; margin-top: 3px;">
                    TAHUN ANGGARAN {{ ($year && $year !== 'all') ? $year : date('Y') }}
                </div>
            </div>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- HALAMAN 2: RINGKASAN LAPORAN STANDAR ISO (PORTRAIT A4)                --}}
    {{-- ===================================================================== --}}
    <div>
        <table class="iso-header">
            <tr>
                <td rowspan="3" class="iso-logo-cell">
                    @if($logo && file_exists(public_path('storage/' . $logo)))
                        <img src="{{ public_path('storage/' . $logo) }}" style="width: 50px;">
                    @else
                        <div style="font-weight: bold; font-size: 9px;">LOGO</div>
                    @endif
                </td>
                <td rowspan="2" class="iso-title-cell">
                    <div style="font-size: 12px; margin-bottom: 2px;">SMK TELKOM LAMPUNG</div>
                    <div style="font-size: 7.5px; font-weight: normal; line-height: 1.25;">
                        Jl. Raya Gadingrejo, RT001/RW002 Gadingrejo Timur,<br>
                        Kec. Gadingrejo, Kab. Pringsewu, Lampung 35374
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
                    <td style="text-align: center; font-weight: bold; font-size: 9.5px;">
                        {{ $totalAssets > 0 ? round(($labeledCount / $totalAssets) * 100, 1) : 0 }}%
                    </td>
                    <td style="text-align: center; font-weight: bold; font-size: 9.5px;">Rp {{ number_format($totalValue, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>

        <div class="sec-title">II. Rekapitulasi Inventarisasi &amp; Labeling per Kategori</div>
        <table class="std-table">
            <thead>
                <tr>
                    <th style="width: 26px; text-align: center;">No</th>
                    <th>Kategori Aset</th>
                    <th style="width: 68px; text-align: center;">Jumlah Unit</th>
                    <th style="width: 72px; text-align: center;">Terlabel YPT</th>
                    <th style="width: 52px; text-align: center;">% Label</th>
                    <th style="width: 105px; text-align: right;">Total Nilai (Rp)</th>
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
                        <td style="text-align: right;">Rp {{ number_format($catStat['value'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; color: #6B7280;">Tidak ada data aset pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="sec-title">III. Rekapitulasi Status Kondisi &amp; Sebaran Gedung</div>
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 48%; vertical-align: top; padding-right: 8px;">
                    <table class="std-table">
                        <thead>
                            <tr>
                                <th>Status Operasional / Kondisi</th>
                                <th style="width: 70px; text-align: center;">Jumlah</th>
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
                </td>
                <td style="width: 52%; vertical-align: top; padding-left: 8px;">
                    <table class="std-table">
                        <thead>
                            <tr>
                                <th>Lokasi Gedung</th>
                                <th style="width: 70px; text-align: center;">Jumlah</th>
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

        <p style="font-size: 8px; color: #4B5563; margin-top: 6px;">
            <em>Catatan: Rincian lengkap masing-masing unit barang beserta kode label YPT terlampir pada halaman Lampiran Daftar Inventarisasi Aset (A4 Landscape).</em>
        </p>
    </div>

</body>
</html>
