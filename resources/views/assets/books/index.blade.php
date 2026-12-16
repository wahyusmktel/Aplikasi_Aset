<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-slate-800 leading-tight flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                    </span>
                    <span>{{ __('Manajemen Aset Buku & Pustaka') }}</span>
                </h2>
                <p class="text-xs text-slate-500 mt-1">
                    Katalogisasi, penomoran stiker kode YPT, monitoring kondisi fisik, dan distribusi lokasi koleksi buku sekolah
                </p>
            </div>

            {{-- Action Buttons --}}
            <div class="flex flex-wrap items-center gap-2">
                {{-- Dropdown Export Excel (Semua & Per Tahun) --}}
                <div class="relative inline-block text-left" x-data="{ openExcel: false }" @click.outside="openExcel = false" @close.stop="openExcel = false">
                    <button @click="openExcel = !openExcel" 
                            type="button" 
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold border border-emerald-200 transition-all shadow-2xs focus:outline-hidden cursor-pointer">
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Export Excel</span>
                        <svg class="w-3.5 h-3.5 text-emerald-600/70 transition-transform duration-200" :class="{ 'rotate-180': openExcel }" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    {{-- Dropdown Menu --}}
                    <div x-show="openExcel" 
                         x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="transform opacity-0 scale-95 -translate-y-1"
                         x-transition:enter-end="transform opacity-100 scale-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="transform opacity-100 scale-100 translate-y-0"
                         x-transition:leave-end="transform opacity-0 scale-95 -translate-y-1"
                         class="absolute right-0 mt-2 w-72 rounded-2xl bg-white shadow-xl border border-slate-200/90 py-2 z-50 focus:outline-hidden">
                        
                        {{-- Section 1: All Data --}}
                        <div class="px-3.5 py-1 text-[10px] font-black uppercase tracking-wider text-slate-400">
                            Pilihan Export Excel
                        </div>
                        <a href="{{ route('books.exportExcel') }}" 
                           @click="openExcel = false"
                           class="flex items-center justify-between px-3.5 py-2 mx-1.5 rounded-xl text-xs font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 transition-colors group">
                            <div class="flex items-center gap-2.5">
                                <span class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0 group-hover:bg-emerald-600 group-hover:text-white transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                    </svg>
                                </span>
                                <div>
                                    <div class="font-bold text-slate-800 group-hover:text-emerald-700">Semua Tahun (Seluruh Data)</div>
                                    <div class="text-[10px] text-slate-400">Database lengkap koleksi buku</div>
                                </div>
                            </div>
                            <span class="text-[10px] font-black px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 group-hover:bg-emerald-100 group-hover:text-emerald-700">
                                {{ number_format($totalBooks) }}
                            </span>
                        </a>

                        @if(request()->filled('search') || (request()->filled('year') && request('year') !== 'all') || (request()->filled('status') && request('status') !== 'all') || (request()->filled('room_id') && request('room_id') !== 'all'))
                        <a href="{{ route('books.exportExcel', request()->all()) }}" 
                           @click="openExcel = false"
                           class="flex items-center justify-between px-3.5 py-2 mx-1.5 rounded-xl text-xs font-semibold text-blue-700 hover:bg-blue-50 transition-colors group">
                            <div class="flex items-center gap-2.5">
                                <span class="w-7 h-7 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center shrink-0 group-hover:bg-blue-600 group-hover:text-white transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                                    </svg>
                                </span>
                                <div>
                                    <div class="font-bold">Sesuai Filter di Layar</div>
                                    <div class="text-[10px] text-slate-400">Kombinasi filter aktif saat ini</div>
                                </div>
                            </div>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-100 text-blue-700">
                                Aktif
                            </span>
                        </a>
                        @endif

                        {{-- Divider --}}
                        <div class="border-t border-slate-100 my-1.5"></div>

                        {{-- Section 2: Download Per Tahun Pengadaan --}}
                        <div class="px-3.5 py-1 flex items-center justify-between text-[10px] font-black uppercase tracking-wider text-slate-400">
                            <span>Download Per Tahun</span>
                            <span class="text-[9px] font-medium text-slate-400">Seluruh data</span>
                        </div>

                        <div class="max-h-60 overflow-y-auto space-y-0.5 px-1.5 pr-1.5">
                            @forelse($booksByYear as $yearStat)
                                @if(!empty($yearStat->purchase_year))
                                <a href="{{ route('books.exportExcel', ['year' => $yearStat->purchase_year]) }}" 
                                   @click="openExcel = false"
                                   class="flex items-center justify-between px-3 py-1.5 rounded-lg text-xs text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 transition-colors group">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                                        <span class="font-semibold text-slate-800 group-hover:text-emerald-700">Tahun {{ $yearStat->purchase_year }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-md bg-slate-100 text-slate-600 group-hover:bg-emerald-100 group-hover:text-emerald-700">
                                            {{ number_format($yearStat->total) }} buku
                                        </span>
                                        <svg class="w-3.5 h-3.5 text-slate-300 group-hover:text-emerald-600 transition-colors shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                        </svg>
                                    </div>
                                </a>
                                @endif
                            @empty
                                <div class="px-3 py-2 text-xs text-slate-400 text-center">
                                    Tidak ada data tahun
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Download PDF All / Filtered --}}
                <a href="{{ route('books.downloadPDF', request()->all()) }}" 
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold border border-rose-200 transition-all shadow-2xs">
                    <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                    <span>Laporan PDF</span>
                </a>

                {{-- Laporan Penyerapan Belanja Buku --}}
                <button type="button"
                        @click="$dispatch('open-book-spending-modal')"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition-all shadow-xs cursor-pointer">
                    <svg class="w-4 h-4 text-amber-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Penyerapan Belanja Buku</span>
                </button>
            </div>
        </div>
    </x-slot>

    <div x-data="bookPage()" @open-book-spending-modal.window="showSpendingModal = true" class="py-6 space-y-6">

        {{-- ========================================================================= --}}
        {{-- TOP KPI METRIC CARDS                                                      --}}
        {{-- ========================================================================= --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            
            {{-- Metric 1: Total Unit Buku --}}
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:shadow-md transition-all">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Koleksi Buku</span>
                    <span class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                    </span>
                </div>
                <div class="flex items-baseline gap-2">
                    <span class="text-3xl font-black text-slate-900 tabular-nums">{{ number_format($totalBooks) }}</span>
                    <span class="text-xs font-semibold text-slate-500">Unit</span>
                </div>
                <p class="text-[11px] text-slate-400 mt-1.5 flex items-center gap-1">
                    <span class="font-bold text-slate-700">{{ number_format($uniqueTitles) }}</span>
                    <span>Judul buku unik terdata</span>
                </p>
            </div>

            {{-- Metric 2: Koleksi Terkini --}}
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:shadow-md transition-all">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Pengadaan Th. {{ $latestYear }}</span>
                    <span class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </span>
                </div>
                <div class="flex items-baseline gap-2">
                    <span class="text-3xl font-black text-slate-900 tabular-nums">{{ number_format($latestYearCount) }}</span>
                    <span class="text-xs font-semibold text-slate-500">Unit</span>
                </div>
                <p class="text-[11px] text-blue-600 font-semibold mt-1.5 flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                    <span>Koleksi tahun terbaru terdaftar</span>
                </p>
            </div>

            {{-- Metric 3: Kondisi Baik --}}
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:shadow-md transition-all">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Kondisi Prima / Baik</span>
                    <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <div class="flex items-baseline gap-2">
                    @php
                        $goodPct = $totalBooks > 0 ? round(($conditionGoodCount / $totalBooks) * 100, 1) : 0;
                    @endphp
                    <span class="text-3xl font-black text-slate-900 tabular-nums">{{ $goodPct }}%</span>
                    <span class="text-xs font-semibold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full">{{ number_format($conditionGoodCount) }} Unit</span>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-1.5 mt-2.5 overflow-hidden">
                    <div class="bg-emerald-500 h-full rounded-full transition-all duration-500" style="width: {{ $goodPct }}%"></div>
                </div>
            </div>

            {{-- Metric 4: Total Nilai Koleksi --}}
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:shadow-md transition-all">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Nilai Buku</span>
                    <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <div class="flex items-baseline gap-2">
                    <span class="text-2xl font-black text-slate-900 truncate tabular-nums">
                        Rp {{ number_format($totalEstimatedValue, 0, ',', '.') }}
                    </span>
                </div>
                <p class="text-[11px] text-slate-400 mt-1.5 flex items-center gap-1">
                    <span>Terdistribusi di</span>
                    <span class="font-bold text-slate-700">{{ $rooms->count() }} Ruangan</span>
                </p>
            </div>

        </div>

        {{-- ========================================================================= --}}
        {{-- ANALYTICS: Chart & Year Breakdown                                         --}}
        {{-- ========================================================================= --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            
            {{-- Chart Column (Span 8) --}}
            <div class="lg:col-span-8 bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="font-bold text-base text-slate-800">Tren Pengadaan Buku per Tahun</h3>
                        <p class="text-xs text-slate-400">Volume akumulasi pengadaan buku perpustakaan dan modul pelajaran</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 text-xs font-bold border border-rose-200/60">
                        {{ count($chartLabels) }} Periode Tahun
                    </span>
                </div>
                <div class="h-64 relative">
                    <canvas id="booksChart"></canvas>
                </div>
            </div>

            {{-- Breakdown by Year Column (Span 4) --}}
            <div class="lg:col-span-4 bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                <div>
                    <h3 class="font-bold text-base text-slate-800 mb-1">Sebaran Koleksi per Tahun</h3>
                    <p class="text-xs text-slate-400 mb-4">Proporsi kepemilikan buku berdasarkan tahun register</p>
                    
                    <div class="space-y-3 max-h-56 overflow-y-auto no-scrollbar pr-1">
                        @forelse($booksByYear as $item)
                            @php
                                $itemPct = $totalBooks > 0 ? round(($item->total / $totalBooks) * 100, 1) : 0;
                            @endphp
                            <div class="p-2.5 rounded-xl bg-slate-50/70 hover:bg-slate-100/70 border border-slate-100 transition-colors">
                                <div class="flex items-center justify-between text-xs mb-1.5">
                                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                        Tahun {{ $item->purchase_year ?? 'N/A' }}
                                    </span>
                                    <span class="font-mono text-slate-600 font-semibold">{{ number_format($item->total) }} Buku ({{ $itemPct }}%)</span>
                                </div>
                                <div class="w-full bg-slate-200/70 rounded-full h-1 overflow-hidden">
                                    <div class="bg-rose-500 h-full rounded-full" style="width: {{ $itemPct }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 text-center py-4">Belum ada data tahun pengadaan.</p>
                        @endforelse
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 mt-4 text-[11px] text-slate-400 flex items-center justify-between">
                    <span>Total Keseluruhan</span>
                    <span class="font-bold text-slate-800">{{ number_format($totalBooks) }} Unit Buku</span>
                </div>
            </div>

        </div>

        {{-- ========================================================================= --}}
        {{-- TABLE CONTAINER WITH ADVANCED FILTERS & BATCH ACTIONS                    --}}
        {{-- ========================================================================= --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            
            {{-- Filter & Search Toolbar --}}
            <div class="p-5 border-b border-slate-100 bg-slate-50/40">
                <form method="GET" action="{{ route('books.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
                    
                    {{-- Search Input (Span 5) --}}
                    <div class="lg:col-span-5 relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                        <input type="text" 
                               name="search" 
                               value="{{ $search }}" 
                               placeholder="Cari judul buku atau kode aset YPT..." 
                               class="w-full pl-10 pr-3.5 py-2 text-xs rounded-xl border-slate-200 focus:border-rose-500 focus:ring-rose-500 placeholder-slate-400 shadow-2xs">
                    </div>

                    {{-- Filter Tahun (Span 2) --}}
                    <div class="lg:col-span-2">
                        <select name="year" class="w-full py-2 px-3 text-xs rounded-xl border-slate-200 focus:border-rose-500 focus:ring-rose-500 shadow-2xs text-slate-700 font-medium">
                            <option value="all">Semua Tahun</option>
                            @foreach($availableYears as $y)
                                <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Kondisi (Span 2) --}}
                    <div class="lg:col-span-2">
                        <select name="status" class="w-full py-2 px-3 text-xs rounded-xl border-slate-200 focus:border-rose-500 focus:ring-rose-500 shadow-2xs text-slate-700 font-medium">
                            <option value="all">Semua Kondisi</option>
                            <option value="Baik" {{ $status == 'Baik' ? 'selected' : '' }}>Baik</option>
                            <option value="Rusak Ringan" {{ $status == 'Rusak Ringan' ? 'selected' : '' }}>Rusak Ringan</option>
                            <option value="Rusak Berat" {{ $status == 'Rusak Berat' ? 'selected' : '' }}>Rusak Berat</option>
                        </select>
                    </div>

                    {{-- Filter Ruangan (Span 2) --}}
                    <div class="lg:col-span-2">
                        <select name="room_id" class="w-full py-2 px-3 text-xs rounded-xl border-slate-200 focus:border-rose-500 focus:ring-rose-500 shadow-2xs text-slate-700 font-medium">
                            <option value="all">Semua Ruangan</option>
                            @foreach($rooms as $r)
                                <option value="{{ $r->id }}" {{ $roomId == $r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Submit & Reset Buttons (Span 1) --}}
                    <div class="lg:col-span-1 flex items-center gap-1.5">
                        <button type="submit" 
                                class="w-full py-2 px-3 bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs rounded-xl transition-colors shadow-2xs flex items-center justify-center"
                                title="Terapkan Filter">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" /></svg>
                        </button>
                        @if($search || ($year && $year !== 'all') || ($status && $status !== 'all') || ($roomId && $roomId !== 'all'))
                        <a href="{{ route('books.index') }}" 
                           class="py-2 px-2.5 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs rounded-xl transition-colors flex items-center justify-center shrink-0" 
                           title="Reset Filter">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                        </a>
                        @endif
                    </div>

                </form>
            </div>

            {{-- Floating / Sticky Batch Action Bar when items selected --}}
            <div x-show="selectedIds.length > 0" 
                 x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="px-5 py-3 bg-rose-50/90 border-b border-rose-200 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-rose-600 text-white font-bold text-xs">
                        <span x-text="selectedIds.length"></span>
                    </span>
                    <span class="text-xs font-bold text-rose-900">Buku dipilih untuk operasi massal</span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="exportExcel(true)"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-all shadow-2xs">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                        <span>Export Excel Terpilih (<span x-text="selectedIds.length"></span>)</span>
                    </button>

                    <button type="button" @click="downloadPdf(true)"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition-all shadow-2xs">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                        <span>Laporan PDF Terpilih</span>
                    </button>

                    <button type="button" @click="printLabels(true)"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition-all shadow-2xs">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" /></svg>
                        <span>Cetak Label QR</span>
                    </button>

                    <button type="button" @click="clearSelection()"
                            class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-100 text-slate-600 text-xs font-semibold border border-slate-200 transition-colors">
                        Batal
                    </button>
                </div>
            </div>

            {{-- Table Content --}}
            <div class="overflow-x-auto">
                <table class="w-full text-left text-slate-600">
                    <thead class="text-[11px] font-bold text-slate-500 uppercase tracking-wider bg-slate-50 border-b border-slate-200/80">
                        <tr>
                            <th scope="col" class="py-3 px-4 w-10 text-center">
                                <input type="checkbox" 
                                       x-model="selectAll" 
                                       @change="toggleAll()" 
                                       class="rounded border-slate-300 text-rose-600 focus:ring-rose-500 cursor-pointer">
                            </th>
                            <th scope="col" class="py-3 px-4">Kode Aset YPT</th>
                            <th scope="col" class="py-3 px-4">Judul Buku / Pustaka</th>
                            <th scope="col" class="py-3 px-4 text-center">Tahun</th>
                            <th scope="col" class="py-3 px-4">Lokasi Ruang</th>
                            <th scope="col" class="py-3 px-4 text-center">Kondisi</th>
                            <th scope="col" class="py-3 px-4">Penanggung Jawab</th>
                            <th scope="col" class="py-3 px-4 text-center w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse ($books as $book)
                            <tr class="hover:bg-rose-50/20 transition-colors group">
                                {{-- Checkbox --}}
                                <td class="py-3.5 px-4 text-center">
                                    <input type="checkbox" 
                                           :value="{{ $book->id }}" 
                                           x-model="selectedIds"
                                           @change="updateSelectAllState()"
                                           class="book-checkbox rounded border-slate-300 text-rose-600 focus:ring-rose-500 cursor-pointer">
                                </td>

                                {{-- Kode Aset YPT --}}
                                <td class="py-3.5 px-4 font-mono font-medium text-slate-800">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[11px] border border-slate-200">
                                        {{ $book->asset_code_ypt ?? '-' }}
                                    </span>
                                </td>

                                {{-- Judul Buku --}}
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-slate-800 group-hover:text-rose-600 transition-colors">
                                        {{ $book->name }}
                                    </div>
                                    <div class="text-[11px] text-slate-400 mt-0.5 flex items-center gap-2">
                                        <span>Sumber: {{ $book->fundingSource->name ?? 'Belanja Sekolah' }}</span>
                                        @if($book->purchase_cost > 0)
                                        <span class="text-slate-300">&bull;</span>
                                        <span class="font-semibold text-slate-600">Rp {{ number_format($book->purchase_cost, 0, ',', '.') }}</span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Tahun Pembelian --}}
                                <td class="py-3.5 px-4 text-center">
                                    <span class="inline-flex px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700">
                                        {{ $book->purchase_year ?? '-' }}
                                    </span>
                                </td>

                                {{-- Lokasi --}}
                                <td class="py-3.5 px-4">
                                    <div class="font-semibold text-slate-800 flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                        <span>{{ $book->room->name ?? 'Belum Diatur' }}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-400 ml-5">
                                        {{ $book->building->name ?? '-' }}
                                    </div>
                                </td>

                                {{-- Kondisi Fisik --}}
                                <td class="py-3.5 px-4 text-center">
                                    @php
                                        $cond = strtolower($book->status ?? 'baik');
                                    @endphp
                                    @if($cond === 'baik' || empty($book->status))
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1"></span>
                                            Baik
                                        </span>
                                    @elseif(str_contains($cond, 'ringan'))
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mr-1"></span>
                                            Rusak Ringan
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500 mr-1"></span>
                                            {{ $book->status }}
                                        </span>
                                    @endif
                                </td>

                                {{-- PIC --}}
                                <td class="py-3.5 px-4 text-xs text-slate-600">
                                    {{ $book->personInCharge->name ?? '-' }}
                                </td>

                                {{-- Action --}}
                                <td class="py-3.5 px-4 text-center">
                                    <div class="inline-flex items-center gap-1">
                                        <a href="{{ route('assets.show', $book->id) }}" 
                                           class="p-1.5 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                                           title="Lihat Detail Aset">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </a>
                                        <a href="{{ route('assets.printLabels') }}?ids={{ $book->id }}" 
                                           target="_blank"
                                           class="p-1.5 rounded-lg text-slate-500 hover:text-indigo-600 hover:bg-indigo-50 transition-colors"
                                           title="Cetak Label QR">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-12">
                                    <div class="flex flex-col items-center justify-center space-y-2">
                                        <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center text-slate-400">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                            </svg>
                                        </div>
                                        <p class="text-sm font-bold text-slate-700">Tidak ada data buku yang sesuai filter.</p>
                                        <p class="text-xs text-slate-400">Coba ubah kata kunci pencarian atau sesuaikan opsi filter.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Table Footer & Pagination --}}
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/40 flex flex-col sm:flex-row justify-between items-center gap-4">
                <div class="text-xs font-semibold text-slate-500">
                    Menampilkan <span class="font-bold text-slate-800">{{ $books->firstItem() ?? 0 }}</span> - <span class="font-bold text-slate-800">{{ $books->lastItem() ?? 0 }}</span> dari <span class="font-bold text-slate-800">{{ number_format($books->total()) }}</span> Buku
                </div>
                <div>
                    {{ $books->links() }}
                </div>
            </div>

        </div>

        {{-- Modal: Laporan Data Penyerapan Belanja Buku --}}
        <div x-show="showSpendingModal" x-cloak class="fixed inset-0 z-[100] overflow-y-auto">
            <div class="flex items-center justify-center min-h-screen px-4 p-8">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" @click="showSpendingModal = false"></div>

                <div class="relative bg-white rounded-3xl shadow-2xl w-full max-w-3xl overflow-hidden border border-slate-200">
                    <form :action="spendingFormat === 'excel' ? '{{ route('books.spendingReportExcel') }}' : '{{ route('books.spendingReportPdf') }}'"
                          method="GET"
                          :target="spendingFormat === 'pdf' ? '_blank' : '_self'"
                          @submit="setTimeout(() => showSpendingModal = false, 200)"
                          class="p-8 space-y-6 max-h-[90vh] overflow-y-auto">

                        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                            <div>
                                <div class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-slate-100 text-slate-700 mb-1">
                                    Standar ISO &bull; Analisis Keuangan &amp; Realisasi
                                </div>
                                <h2 class="text-2xl font-black text-slate-800">Laporan Data Penyerapan Belanja Buku</h2>
                                <p class="text-xs text-slate-400 mt-0.5">Rekapitulasi penyerapan pengadaan buku per tahun, sumber dana, judul, &amp; pengesahan resmi.</p>
                            </div>
                            <button type="button" @click="showSpendingModal = false" class="p-2 text-slate-400 hover:text-slate-600 rounded-xl cursor-pointer">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                            </button>
                        </div>

                        {{-- Filter Periode & Sumber Dana --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Periode Tahun Pengadaan</label>
                                <select name="year" x-model="spending.year" @change="spending.doc_number = 'SAR-BUKU-' + (spending.year === 'all' ? '{{ date('Y') }}' : spending.year)"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-slate-500 focus:ring-slate-500">
                                    <option value="all">Semua Periode Tahun ({{ number_format($totalBooks) }} buku)</option>
                                    @foreach($booksByYear as $yrStat)
                                        @if(!empty($yrStat->purchase_year))
                                            <option value="{{ $yrStat->purchase_year }}">Periode Januari - Desember {{ $yrStat->purchase_year }} ({{ number_format($yrStat->total) }} buku)</option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Filter Sumber Dana</label>
                                <select name="funding_source_id" x-model="spending.funding_source_id"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-slate-500 focus:ring-slate-500">
                                    <option value="all">Semua Sumber Dana</option>
                                    @foreach($fundingSources as $fs)
                                        <option value="{{ $fs->id }}">{{ $fs->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Nomor Dokumen</label>
                                <input type="text" name="doc_number" x-model="spending.doc_number" required
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-slate-500 focus:ring-slate-500">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Tempat &amp; Tanggal Pengesahan</label>
                                <input type="text" name="sign_location_date" x-model="spending.sign_location_date" required
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-slate-500 focus:ring-slate-500">
                            </div>
                        </div>

                        {{-- Penandatangan (untuk PDF) --}}
                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Kustomisasi Penandatangan (Untuk Format PDF)</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2.5">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-black uppercase tracking-wider text-slate-700">Tanda Tangan Kiri</span>
                                        <span x-show="spending.left_employee_id" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">TTD QR Aktif</span>
                                        <span x-show="!spending.left_employee_id" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-700">TTD Fisik</span>
                                    </div>
                                    <select name="left_employee_id" x-model="spending.left_employee_id" @change="applySpendingSigner('left', $event.target.value)"
                                        class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white">
                                        <option value="">-- Kustom / Default (Arohman, S.Kom., Gr.) --</option>
                                        @foreach($employees as $emp)
                                            <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="left_title" x-model="spending.left_title" placeholder="Jabatan" required
                                        class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white">
                                    <input type="text" name="left_name" x-model="spending.left_name" placeholder="Nama" required
                                        class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white">
                                    <input type="text" name="left_nip" x-model="spending.left_nip" placeholder="NIP (opsional)"
                                        class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white">
                                </div>

                                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2.5">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-black uppercase tracking-wider text-slate-700">Tanda Tangan Kanan</span>
                                        <span x-show="spending.right_employee_id" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">TTD QR Aktif</span>
                                        <span x-show="!spending.right_employee_id" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-700">TTD Fisik</span>
                                    </div>
                                    <select name="right_employee_id" x-model="spending.right_employee_id" @change="applySpendingSigner('right', $event.target.value)"
                                        class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white">
                                        <option value="">-- Kustom / Default (Dedi Eko Cahyono, S.Kom., Gr.) --</option>
                                        @foreach($employees as $emp)
                                            <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="right_title" x-model="spending.right_title" placeholder="Jabatan" required
                                        class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white">
                                    <input type="text" name="right_name" x-model="spending.right_name" placeholder="Nama" required
                                        class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white">
                                    <input type="text" name="right_nip" x-model="spending.right_nip" placeholder="NIP (opsional)"
                                        class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white">
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100">
                            <button type="button" @click="showSpendingModal = false" class="px-5 py-2.5 font-bold text-xs text-slate-500 hover:text-slate-700 cursor-pointer">Batal</button>
                            <div class="flex flex-wrap items-center gap-2.5">
                                <button type="submit" @click="spendingFormat = 'excel'"
                                    class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-xs inline-flex items-center gap-1.5 cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                    Download Excel Penyerapan
                                </button>
                                <button type="submit" @click="spendingFormat = 'pdf'"
                                    class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl shadow-xs inline-flex items-center gap-1.5 cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                    Download PDF Resmi (ISO)
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>

    @php
        $bookEmployeesJson = $employees->map(fn($e) => [
            'id' => (string) $e->id,
            'name' => $e->name,
            'nip' => $e->nip ?: '',
            'position' => $e->position ?: '',
        ])->values();
    @endphp

    @push('scripts')
        <script>
            const bookEmployees = @json($bookEmployeesJson);

            function bookPage() {
                return {
                    selectedIds: [],
                    selectAll: false,
                    showSpendingModal: false,
                    spendingFormat: 'pdf',
                    spending: {
                        year: 'all',
                        funding_source_id: 'all',
                        doc_number: 'SAR-BUKU-{{ date('Y') }}',
                        sign_location_date: @json('Pringsewu, ' . \Carbon\Carbon::now()->locale('id')->isoFormat('D MMMM Y')),
                        left_employee_id: '',
                        left_title: 'Kaur Sarpra',
                        left_name: 'Arohman, S.Kom., Gr.',
                        left_nip: '',
                        right_employee_id: '',
                        right_title: 'Kepala Sekolah',
                        right_name: 'Dedi Eko Cahyono, S.Kom., Gr.',
                        right_nip: '',
                    },
                    applySpendingSigner(side, empId) {
                        this.spending[side + '_employee_id'] = empId || '';
                        if (!empId) {
                            if (side === 'left') {
                                this.spending.left_title = 'Kaur Sarpra';
                                this.spending.left_name = 'Arohman, S.Kom., Gr.';
                                this.spending.left_nip = '';
                            } else {
                                this.spending.right_title = 'Kepala Sekolah';
                                this.spending.right_name = 'Dedi Eko Cahyono, S.Kom., Gr.';
                                this.spending.right_nip = '';
                            }
                            return;
                        }
                        const emp = bookEmployees.find(e => e.id === String(empId));
                        if (emp) {
                            this.spending[side + '_name'] = emp.name;
                            this.spending[side + '_nip'] = emp.nip || '';
                            if (emp.position) {
                                this.spending[side + '_title'] = emp.position;
                            }
                        }
                    },
                    toggleAll() {
                        const checkboxes = document.querySelectorAll('.book-checkbox');
                        if (this.selectAll) {
                            this.selectedIds = Array.from(checkboxes).map(cb => parseInt(cb.value));
                        } else {
                            this.selectedIds = [];
                        }
                    },
                    updateSelectAllState() {
                        const checkboxes = document.querySelectorAll('.book-checkbox');
                        this.selectAll = checkboxes.length > 0 && checkboxes.length === this.selectedIds.length;
                    },
                    exportExcel(selectedOnly = false) {
                        let url = '{{ route('books.exportExcel') }}';
                        const params = new URLSearchParams(window.location.search);
                        if (selectedOnly && this.selectedIds.length > 0) {
                            params.set('ids', this.selectedIds.join(','));
                        } else {
                            params.delete('ids');
                        }
                        window.location.href = `${url}?${params.toString()}`;
                    },
                    downloadPdf(selectedOnly = false) {
                        let url = '{{ route('books.downloadPDF') }}';
                        const params = new URLSearchParams(window.location.search);
                        if (selectedOnly && this.selectedIds.length > 0) {
                            params.set('ids', this.selectedIds.join(','));
                        } else {
                            params.delete('ids');
                        }
                        window.location.href = `${url}?${params.toString()}`;
                    },
                    printLabels(selectedOnly = false) {
                        let url = '{{ route('assets.printLabels') }}';
                        if (selectedOnly && this.selectedIds.length > 0) {
                            url += `?ids=${this.selectedIds.join(',')}`;
                        }
                        window.open(url, '_blank');
                    },
                    clearSelection() {
                        this.selectedIds = [];
                        this.selectAll = false;
                        const checkboxes = document.querySelectorAll('.book-checkbox');
                        checkboxes.forEach(cb => cb.checked = false);
                    }
                };
            }

            document.addEventListener('DOMContentLoaded', function () {
                const canvas = document.getElementById('booksChart');
                if (!canvas) return;

                const ctx = canvas.getContext('2d');
                const labels = @json($chartLabels);
                const data = @json($chartValues);

                const gradient = ctx.createLinearGradient(0, 0, 0, 260);
                gradient.addColorStop(0, 'rgba(225, 29, 72, 0.22)');
                gradient.addColorStop(1, 'rgba(225, 29, 72, 0.01)');

                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Jumlah Buku Diadakan',
                            data: data,
                            borderColor: '#e11d48',
                            backgroundColor: gradient,
                            borderWidth: 2.5,
                            fill: true,
                            tension: 0.35,
                            pointBackgroundColor: '#ffffff',
                            pointBorderColor: '#e11d48',
                            pointBorderWidth: 2.5,
                            pointRadius: 4,
                            pointHoverRadius: 6,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                titleColor: '#ffffff',
                                bodyColor: '#f1f5f9',
                                padding: 10,
                                cornerRadius: 10,
                                callbacks: {
                                    label: function (context) {
                                        return ` ${context.parsed.y} Unit Buku`;
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: { color: '#f1f5f9', drawBorder: false },
                                ticks: { 
                                    color: '#64748b', 
                                    font: { family: 'Outfit, sans-serif', size: 11 },
                                    precision: 0
                                }
                            },
                            x: {
                                grid: { display: false },
                                ticks: { color: '#64748b', font: { family: 'Outfit, sans-serif', size: 11 } }
                            }
                        }
                    }
                });
            });
        </script>
    @endpush
</x-app-layout>
