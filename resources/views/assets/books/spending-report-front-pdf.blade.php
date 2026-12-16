<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Data Penyerapan Belanja Buku - {{ $periodLabel }}</title>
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
            margin-top: 18px;
        }
        .cover-title {
            font-size: 21px;
            font-weight: bold;
            color: #111827;
            line-height: 1.28;
            margin: 16px 0 8px 0;
            text-transform: uppercase;
        }
        .cover-subtitle {
            font-size: 10.5px;
            color: #4B5563;
            margin: 0 0 24px 0;
        }
        .cover-info-box {
            background-color: #F9FAFB;
            border: 1px solid #D1D5DB;
            border-left: 5px solid #991B1B;
            padding: 14px 18px;
            margin-bottom: 20px;
        }
        .cover-info-table {
            width: 100%;
            border-collapse: collapse;
        }
        .cover-info-table td {
            padding: 4.5px 4px;
            font-size: 9.5px;
            vertical-align: top;
        }
        .cover-kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 8px -8px 0 -8px;
        }
        .cover-kpi-card {
            background-color: #F9FAFB;
            border: 1px solid #D1D5DB;
            border-top: 3px solid #6B7280;
            padding: 11px 10px;
            text-align: center;
            width: 33.33%;
        }
        .cover-kpi-label {
            font-size: 7.5px;
            color: #6B7280;
            text-transform: uppercase;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }
        .cover-kpi-val {
            font-size: 13px;
            font-weight: bold;
            color: #111827;
        }
        .cover-footer {
            position: absolute;
            bottom: 20px;
            left: 24px;
            right: 24px;
            border-top: 1.5px solid #991B1B;
            padding-top: 9px;
            text-align: center;
        }

        .iso-header {
            width: 100%;
            border: 1.5px solid #111827;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .iso-header td {
            border: 1px solid #111827;
            padding: 4px 6px;
            vertical-align: middle;
        }
        .iso-logo-cell { width: 14%; text-align: center; }
        .iso-title-cell { width: 54%; text-align: center; font-weight: bold; }
        .iso-meta-label { width: 14%; font-size: 8px; background-color: #F3F4F6; color: #374151; }
        .iso-meta-value { width: 18%; font-size: 8px; font-weight: bold; color: #111827; }

        .sec-title {
            font-size: 10px;
            font-weight: bold;
            color: #111827;
            text-transform: uppercase;
            border-bottom: 1.5px solid #6B7280;
            padding-bottom: 2.5px;
            margin: 12px 0 6px 0;
        }

        table.std-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 9px;
        }
        table.std-table th,
        table.std-table td {
            border: 1px solid #9CA3AF;
            padding: 4px 6px;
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

    {{-- HALAMAN 1: COVER LAPORAN (PORTRAIT A4) --}}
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
                <div style="font-size: 17px; font-weight: bold; color: #111827; margin-top: 3px;">
                    SMK TELKOM LAMPUNG
                </div>
                <div style="font-size: 8.5px; color: #6B7280; margin-top: 3px;">
                    Terakreditasi A &middot; Unit Sarana Prasarana &amp; Perpustakaan Sekolah
                </div>
            </div>

            <div class="cover-accent-line"></div>

            <div style="text-align: center;">
                <span class="cover-badge">Laporan Realisasi Pengadaan &middot; Standar Mutu ISO</span>
                <h1 class="cover-title">
                    Laporan Data Penyerapan<br>Belanja Buku &amp; Pustaka
                </h1>
                <p class="cover-subtitle">
                    Rekapitulasi Realisasi Pengadaan Buku, Klasifikasi Sumber Dana (BOS / Yayasan / Hibah),<br>
                    dan Distribusi Koleksi Pustaka Sekolah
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
                        <td style="color: #4B5563; font-weight: bold;">SUMBER DANA / ANGGARAN</td>
                        <td>:</td>
                        <td style="font-weight: bold; color: #111827;">{{ $fundingLabel }}</td>
                    </tr>
                    <tr>
                        <td style="color: #4B5563; font-weight: bold;">NOMOR DOKUMEN</td>
                        <td>:</td>
                        <td style="font-weight: bold; color: #111827;">{{ $docNumber }}</td>
                    </tr>
                    <tr>
                        <td style="color: #4B5563; font-weight: bold;">PENYUSUN LAPORAN</td>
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
                        <div class="cover-kpi-label">Total Eksemplar Terserap</div>
                        <div class="cover-kpi-val">{{ number_format($totalUnits) }} Unit</div>
                    </td>
                    <td class="cover-kpi-card">
                        <div class="cover-kpi-label">Variasi Judul Buku</div>
                        <div class="cover-kpi-val">{{ number_format($uniqueTitles) }} Judul</div>
                    </td>
                    <td class="cover-kpi-card">
                        <div class="cover-kpi-label">Total Nilai Penyerapan</div>
                        <div class="cover-kpi-val" style="font-size: 11.5px;">Rp {{ number_format($totalSpent, 0, ',', '.') }}</div>
                    </td>
                </tr>
            </table>

            <div class="cover-footer">
                <div style="font-size: 9.5px; font-weight: bold; color: #111827;">SMK TELKOM LAMPUNG - UNIT SARANA PRASARANA</div>
                <div style="font-size: 8px; color: #4B5563; margin-top: 2px;">
                    Jl. Raya Gadingrejo, RT001/RW002 Gadingrejo Timur, Kec. Gadingrejo, Kab. Pringsewu, Lampung 35374
                </div>
            </div>
        </div>
    </div>

    {{-- HALAMAN 2: REKAPITULASI PENYERAPAN BELANJA BUKU (PORTRAIT A4) --}}
    <div>
        <table class="iso-header">
            <tr>
                <td rowspan="3" class="iso-logo-cell">
                    @if($logo && file_exists(public_path('storage/' . $logo)))
                        <img src="{{ public_path('storage/' . $logo) }}" style="width: 48px;">
                    @else
                        <div style="font-weight: bold; font-size: 9px;">LOGO</div>
                    @endif
                </td>
                <td rowspan="2" class="iso-title-cell">
                    <div style="font-size: 12px; margin-bottom: 2px;">SMK TELKOM LAMPUNG</div>
                    <div style="font-size: 7.5px; font-weight: normal; line-height: 1.25;">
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
                    LAPORAN DATA PENYERAPAN BELANJA BUKU - UNIT SARPRAS
                </td>
                <td class="iso-meta-label">Periode</td>
                <td class="iso-meta-value">{{ ($year && $year !== 'all') ? "Tahun {$year}" : 'Semua Tahun' }}</td>
            </tr>
        </table>

        <div class="sec-title">I. Ringkasan Eksekutif Penyerapan Belanja Buku</div>
        <p style="margin: 0 0 8px 0; text-align: justify; font-size: 8.5px;">
            Laporan ini menyajikan rekapitulasi realisasi penyerapan pengadaan buku dan koleksi pustaka pada <strong>SMK Telkom Lampung</strong> untuk <strong>{{ $periodLabel }}</strong> (Filter Sumber Dana: <strong>{{ $fundingLabel }}</strong>), mencakup volume eksemplar yang terealisasi, variasi judul, sumber pendanaan, serta sebaran ruang penempatan.
        </p>

        <table class="std-table">
            <thead>
                <tr>
                    <th style="width: 25%; text-align: center;">Total Eksemplar</th>
                    <th style="width: 25%; text-align: center;">Variasi Judul Unik</th>
                    <th style="width: 25%; text-align: center;">Total Penyerapan Tercatat</th>
                    <th style="width: 25%; text-align: center;">Sumber Dana</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="text-align: center; font-weight: bold; font-size: 9.5px;">{{ number_format($totalUnits) }} Unit</td>
                    <td style="text-align: center; font-weight: bold; font-size: 9.5px;">{{ number_format($uniqueTitles) }} Judul</td>
                    <td style="text-align: center; font-weight: bold; font-size: 9.5px;">Rp {{ number_format($totalSpent, 0, ',', '.') }}</td>
                    <td style="text-align: center; font-weight: bold; font-size: 9.5px;">{{ count($byFunding) }} Sumber</td>
                </tr>
            </tbody>
        </table>

        <div class="sec-title">II. Rekapitulasi Penyerapan per Tahun &amp; Sumber Dana</div>
        <table class="std-table">
            <thead>
                <tr>
                    <th style="width: 26px; text-align: center;">No</th>
                    <th style="width: 56px; text-align: center;">Tahun</th>
                    <th>Sumber Dana / Anggaran</th>
                    <th style="width: 66px; text-align: center;">Judul Unik</th>
                    <th style="width: 72px; text-align: center;">Total Unit</th>
                    <th style="width: 52px; text-align: center;">Proporsi</th>
                    <th style="width: 105px; text-align: right;">Nilai Penyerapan (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($byYearFunding as $row)
                    <tr>
                        <td style="text-align: center;">{{ $loop->iteration }}</td>
                        <td style="text-align: center; font-weight: bold;">{{ $row['year'] }}</td>
                        <td style="font-weight: bold;">{{ $row['funding_source'] }}</td>
                        <td style="text-align: center;">{{ number_format($row['unique_titles']) }}</td>
                        <td style="text-align: center;">{{ number_format($row['units']) }}</td>
                        <td style="text-align: center;">
                            {{ $totalUnits > 0 ? round(($row['units'] / $totalUnits) * 100, 1) : 0 }}%
                        </td>
                        <td style="text-align: right;">Rp {{ number_format($row['total_cost'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; color: #6B7280;">Tidak ada data penyerapan buku.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="sec-title">III. Ringkasan per Sumber Dana &amp; Lokasi Ruangan</div>
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 54%; vertical-align: top; padding-right: 8px;">
                    <table class="std-table">
                        <thead>
                            <tr>
                                <th>Sumber Dana</th>
                                <th style="width: 64px; text-align: center;">Unit</th>
                                <th style="width: 92px; text-align: right;">Nilai (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($byFunding as $f)
                                <tr>
                                    <td style="font-weight: bold;">{{ $f['funding_source'] }}</td>
                                    <td style="text-align: center;">{{ number_format($f['units']) }}</td>
                                    <td style="text-align: right;">{{ number_format($f['total_cost'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </td>
                <td style="width: 46%; vertical-align: top; padding-left: 8px;">
                    <table class="std-table">
                        <thead>
                            <tr>
                                <th>Lokasi Ruangan</th>
                                <th style="width: 68px; text-align: center;">Unit</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($byRoom as $rm)
                                <tr>
                                    <td style="font-weight: bold;">{{ $rm['room'] }}</td>
                                    <td style="text-align: center;">{{ number_format($rm['units']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>

        <p style="font-size: 8px; color: #4B5563; margin-top: 6px;">
            <em>Catatan: Rincian penyerapan per judul buku terlampir pada halaman Lampiran Rekapitulasi Belanja Buku (A4 Landscape).</em>
        </p>
    </div>

</body>
</html>
