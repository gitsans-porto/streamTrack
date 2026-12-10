@extends('layouts.app')

@section('title', 'StreamTrack: Pelacak Penghasilan Streaming')

@section('content')
    @php
        $summary = $metrics['summary'];
        $platformsData = $metrics['platforms'];
        $recentDays = $metrics['recent_days'];
        $hasData = $metrics['has_data'];
        $formatRp = static fn (int $amount): string => 'Rp ' . number_format($amount, 0, ',', '.');
    @endphp

    @if (session('status'))
        <div class="alert theme-success alert-dismissible mb-4" role="status">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="flex-shrink-0 mt-1" aria-hidden="true">
                <circle cx="12" cy="12" r="10"></circle>
                <path d="m9 12 2 2 4-4"></path>
            </svg>
            <div class="flex-grow-1">
                <strong class="d-block">Berhasil</strong>
                <span>{{ session('status') }}</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup notifikasi"></button>
        </div>
    @endif

    @if (session('error') || $errors->any())
        <div class="alert theme-danger mb-4" role="alert">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="flex-shrink-0 mt-1" aria-hidden="true">
                <circle cx="12" cy="12" r="10"></circle>
                <path d="M12 8v4M12 16h.01"></path>
            </svg>
            <div class="flex-grow-1">
                <strong class="d-block">Impor tidak dapat diproses</strong>
                @if (session('error'))
                    <p class="mb-0">{{ session('error') }}</p>
                @endif
                @if ($errors->any())
                    <ul class="mb-0 ps-3 mt-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    @endif

    <section id="ringkasan" class="st-section" aria-labelledby="page-title">
        <div class="d-flex flex-column lg:flex-row lg:align-items-end justify-content-between gap-3 mb-4">
            <div>
                <h1 id="page-title" class="st-display fs-2 mb-2">
                    Rekap Penghasilan Streaming
                </h1>
                <p class="mb-0 st-muted">
                    Tracking penghasilan streaming dengan mudah dari satu platform.
                </p>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <form action="{{ route('reports.sample') }}" method="POST" data-loading-form>
                    @csrf
                    <button
                        type="submit"
                        class="btn btn-outline theme-secondary st-btn-subtle-lift"
                        data-loading-text="Memuat data contoh..."
                    >
                        Muat Data Contoh
                    </button>
                </form>

                @if ($hasData)
                    <button
                        type="button"
                        class="btn btn-subtle theme-danger st-btn-subtle-lift"
                        data-open-dialog="resetConfirmDialog"
                    >
                        Reset Data
                    </button>
                @endif
            </div>
        </div>

        <div class="row g-3 md:g-4 align-items-stretch">
            <div class="col-12 lg:col-5">
                <div class="st-hero-metric-card h-100 d-flex flex-column justify-content-between gap-4">
                    <div>
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <span class="st-label">Total Keseluruhan Tercatat (Bersih)</span>
                            <span class="badge badge-subtle theme-secondary st-tabular">
                                {{ number_format($summary['overall']['count'], 0, ',', '.') }} transaksi
                            </span>
                        </div>
                        <div class="st-hero-figure mt-2">
                            {{ $formatRp($summary['overall']['amount']) }}
                        </div>
                        <p class="small st-muted mb-0 mt-2">
                            @if ($hasData && $summary['overall']['earliest'] && $summary['overall']['latest'])
                                Rentang tercatat: {{ $summary['overall']['earliest'] }} hingga {{ $summary['overall']['latest'] }} WIB
                            @else
                                Belum ada transaksi yang tercatat di database.
                            @endif
                        </p>
                    </div>

                    <div class="pt-3 border-top d-flex flex-wrap justify-content-between gap-3 small">
                        <div>
                            <span class="d-block st-muted">Nominal Kotor</span>
                            <strong class="st-tabular">{{ $formatRp($summary['overall']['gross_amount']) }}</strong>
                        </div>
                        <div>
                            <span class="d-block st-muted">Total Potongan Platform</span>
                            <strong class="st-tabular">{{ $formatRp($summary['overall']['fee_amount']) }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 lg:col-7">
                <div class="row g-3 md:g-4 h-100">
                    <div class="col-12 sm:col-6 md:col-4 lg:col-12 xl:col-4">
                        <div class="st-card st-card-interactive p-4 h-100 d-flex flex-column justify-content-between gap-3">
                            <div>
                                <span class="st-label d-block">Penghasilan Hari Ini</span>
                                <span class="small st-muted">{{ $summary['today']['label'] }}</span>
                            </div>
                            <div>
                                <div class="st-metric-figure">{{ $formatRp($summary['today']['amount']) }}</div>
                                <span class="small st-muted st-tabular d-block mt-1">
                                    {{ number_format($summary['today']['count'], 0, ',', '.') }} transaksi hari ini
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 sm:col-6 md:col-4 lg:col-6 xl:col-4">
                        <div class="st-card st-card-interactive p-4 h-100 d-flex flex-column justify-content-between gap-3">
                            <div>
                                <span class="st-label d-block">Penghasilan Minggu Ini</span>
                                <span class="small st-muted">{{ $summary['week']['label'] }}</span>
                            </div>
                            <div>
                                <div class="st-metric-figure">{{ $formatRp($summary['week']['amount']) }}</div>
                                <span class="small st-muted st-tabular d-block mt-1">
                                    {{ number_format($summary['week']['count'], 0, ',', '.') }} transaksi minggu ini
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 md:col-4 lg:col-6 xl:col-4">
                        <div class="st-card st-card-interactive p-4 h-100 d-flex flex-column justify-content-between gap-3">
                            <div>
                                <span class="st-label d-block">Penghasilan Bulan Ini</span>
                                <span class="small st-muted">{{ $summary['month']['label'] }}</span>
                            </div>
                            <div>
                                <div class="st-metric-figure">{{ $formatRp($summary['month']['amount']) }}</div>
                                <span class="small st-muted st-tabular d-block mt-1">
                                    {{ number_format($summary['month']['count'], 0, ',', '.') }} transaksi bulan ini
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="import-laporan" class="st-section" aria-labelledby="import-heading">
        <div class="row g-4 align-items-stretch">
            <div class="col-12 lg:col-5">
                <div class="st-card p-4 h-100">
                    <h2 id="import-heading" class="st-heading fs-4 mb-1">
                        Import Laporan Platform
                    </h2>
                    <p class="small st-muted mb-4">
                        Unggah laporan transaksi Saweria / SociaBuzz.
                    </p>

                    <form
                        action="{{ route('reports.import') }}"
                        method="POST"
                        enctype="multipart/form-data"
                        data-import-form
                        novalidate
                    >
                        @csrf

                        <fieldset class="mb-3">
                            <legend class="st-label mb-2">Sumber Platform</legend>
                            <div class="row g-2">
                                @foreach ($platforms as $platformOption)
                                    @php
                                        $checked = old('platform', 'saweria') === $platformOption->value;
                                    @endphp
                                    <div class="col-6">
                                        <label
                                            for="platform-{{ $platformOption->value }}"
                                            class="d-flex align-items-center gap-2 p-3 border rounded-2 w-100"
                                            style="min-height: 2.75rem;"
                                        >
                                            <input
                                                class="form-check-input mt-0"
                                                type="radio"
                                                name="platform"
                                                id="platform-{{ $platformOption->value }}"
                                                value="{{ $platformOption->value }}"
                                                @checked($checked)
                                            >
                                            <span class="fw-medium">{{ $platformOption->label() }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>

                        <div class="mb-3">
                            <label for="report_file" class="form-label st-label mb-2">
                                File Laporan (.csv, .xls, .xlsx)
                            </label>
                            <div class="st-upload-box" data-upload-box>
                                <input
                                    type="file"
                                    class="form-control @error('report_file') is-invalid @enderror"
                                    id="report_file"
                                    name="report_file"
                                    accept=".csv,.txt,.xls,.xlsx"
                                    required
                                >
                                <p class="small st-muted mb-0 mt-2" data-file-info>
                                    Belum ada file dipilih (maksimal 5 MB).
                                </p>
                            </div>
                            <p class="small st-muted mt-2 mb-0" data-platform-hint>
                                Saweria mendukung file ekspor .csv.
                            </p>
                        </div>

                        <div class="alert theme-primary d-none mb-3" role="status" data-loading-banner>
                            <span class="spinner-border spinner-border-sm flex-shrink-0" aria-hidden="true"></span>
                            <span>Sedang membaca dan menyimpan transaksi ke database...</span>
                        </div>

                        <button
                            type="submit"
                            class="btn btn-solid theme-primary w-100 st-btn-primary-action"
                            data-submit-btn
                        >
                            <span class="spinner-border spinner-border-sm d-none" aria-hidden="true" data-btn-spinner></span>
                            <span data-btn-text>Import Laporan</span>
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-12 lg:col-7">
                <div class="st-card p-4 h-100 d-flex flex-column justify-content-between gap-4">
                    <div>
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <h2 class="st-heading fs-4 mb-0">
                                    Penghasilan Harian, 7 Hari Streaming Terakhir
                                </h2>
                            </div>
                        </div>

                        @if (! $hasData)
                            <div class="p-4 border rounded-2 text-center my-2">
                                <p class="fw-medium mb-1">Belum ada data untuk diringkas</p>
                                <p class="small st-muted mb-3">
                                    Impor file laporan dari formulir di samping atau muat data contoh bawaan agar perbandingan Saweria dan SociaBuzz muncul di sini.
                                </p>
                                <form action="{{ route('reports.sample') }}" method="POST" class="d-inline-block" data-loading-form>
                                    @csrf
                                    <button
                                        type="submit"
                                        class="btn btn-outline theme-secondary btn-sm st-btn-subtle-lift"
                                        data-loading-text="Memuat data contoh..."
                                    >
                                        Muat Data Contoh
                                    </button>
                                </form>
                            </div>
                        @else
                            <div class="row g-3 mb-4">
                                @foreach ($platformsData as $key => $platformItem)
                                    <div class="col-12 sm:col-6">
                                        <div class="p-3 border rounded-2 h-100">
                                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                                <span class="{{ $key === 'saweria' ? 'st-badge-saweria' : 'st-badge-sociabuzz' }}">
                                                    {{ $platformItem['label'] }}
                                                </span>
                                                <span class="small st-muted st-tabular">
                                                    {{ number_format($platformItem['share'], 1, ',', '.') }}% dari total
                                                </span>
                                            </div>
                                            <div class="st-heading fs-5 st-tabular">
                                                {{ $formatRp($platformItem['amount']) }}
                                            </div>
                                            <p class="small st-muted mb-0 mt-1 st-tabular">
                                                {{ number_format($platformItem['count'], 0, ',', '.') }} transaksi
                                                @if ($platformItem['fee_amount'] > 0)
                                                    (potongan {{ $formatRp($platformItem['fee_amount']) }})
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="d-flex flex-column gap-3" aria-label="Rekap 7 hari terakhir yang memiliki transaksi">
                                @foreach ($recentDays as $day)
                                    <div>
                                        <div class="d-flex align-items-baseline justify-content-between gap-2 mb-1">
                                            <span class="small fw-medium st-tabular">
                                                {{ $day['label'] }}
                                                <span class="st-muted fw-normal">({{ $day['count'] }} transaksi)</span>
                                            </span>
                                            <span class="small fw-semibold st-tabular">
                                                {{ $formatRp($day['amount']) }}
                                            </span>
                                        </div>
                                        <div class="st-bar-track" aria-hidden="true">
                                            <div class="st-bar-fill" style="width: {{ max(3, $day['ratio']) }}%;"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="riwayat-transaksi" class="st-section" aria-labelledby="history-heading">
        <div class="st-card overflow-hidden">
            <div class="p-4">
                <div class="d-flex flex-column lg:flex-row lg:align-items-end justify-content-between gap-3">
                    <div>
                        <h2 id="history-heading" class="st-heading fs-4 mb-1">
                            Riwayat Transaksi Terimpor
                        </h2>
                        <p class="small st-muted mb-0">
                            Diurutkan dari tanggal donasi terbaru. Menampilkan nominal bersih yang diterima streamer.
                        </p>
                    </div>

                    <form action="{{ route('dashboard') }}#riwayat-transaksi" method="GET" class="d-flex flex-column sm:flex-row align-items-stretch sm:align-items-end gap-2">
                        <div>
                            <label for="filter-platform" class="form-label st-label mb-1">Platform</label>
                            <select name="platform" id="filter-platform" class="form-select">
                                <option value="">Semua Platform</option>
                                @foreach ($platforms as $platformOption)
                                    <option value="{{ $platformOption->value }}" @selected($selectedPlatform === $platformOption->value)>
                                        {{ $platformOption->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="search-input" class="form-label st-label mb-1">Cari Donatur atau Pesan</label>
                            <input
                                type="search"
                                id="search-input"
                                name="q"
                                class="form-control"
                                value="{{ $search }}"
                                placeholder="Nama donatur atau kata di pesan..."
                            >
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-outline theme-secondary st-btn-subtle-lift">
                                Terapkan Filter
                            </button>
                            @if ($selectedPlatform !== '' || $search !== '')
                                <a href="{{ route('dashboard') }}#riwayat-transaksi" class="btn btn-text theme-secondary">
                                    Reset Filter
                                </a>
                            @endif
                        </div>
                    </form>
                </div>
            </div>

            @if ($transactions->isEmpty())
                <div class="p-5 border-top text-center">
                    @if (! $hasData)
                        <p class="fw-medium mb-1">Belum ada riwayat transaksi</p>
                        <p class="small st-muted mb-3">
                            Unggah file CSV Saweria atau XLS SociaBuzz pada bagian Import Laporan, atau muat data contoh untuk menguji tampilan riwayat.
                        </p>
                        <form action="{{ route('reports.sample') }}" method="POST" class="d-inline-block" data-loading-form>
                            @csrf
                            <button
                                type="submit"
                                class="btn btn-outline theme-secondary st-btn-subtle-lift"
                                data-loading-text="Memuat data contoh..."
                            >
                                Muat Data Contoh
                            </button>
                        </form>
                    @else
                        <p class="fw-medium mb-1">Tidak ada transaksi yang cocok</p>
                        <p class="small st-muted mb-3">
                            Ubah kata kunci pencarian atau pilih "Semua Platform" untuk menampilkan seluruh transaksi.
                        </p>
                        <a href="{{ route('dashboard') }}#riwayat-transaksi" class="btn btn-outline theme-secondary">
                            Reset Filter
                        </a>
                    @endif
                </div>
            @else
                <div class="st-table-wrap d-none md:d-block">
                    <div class="table-responsive">
                        <table class="table st-table align-middle">
                            <thead>
                                <tr>
                                    <th scope="col">Tanggal</th>
                                    <th scope="col">Platform</th>
                                    <th scope="col">Donatur</th>
                                    <th scope="col">Pesan</th>
                                    <th scope="col" class="text-end">Nominal Bersih (Rp)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($transactions as $tx)
                                    @php
                                        $platformVal = $tx->platform instanceof \App\Platform ? $tx->platform->value : (string) $tx->platform;
                                        $platformLabel = $tx->platform instanceof \App\Platform ? $tx->platform->label() : ucfirst($platformVal);
                                    @endphp
                                    <tr>
                                        <td class="text-nowrap st-tabular st-muted">
                                            {{ $tx->transaction_date->timezone(config('app.timezone'))->locale('id')->translatedFormat('d M Y, H:i') }}
                                        </td>
                                        <td>
                                            <span class="{{ $platformVal === 'saweria' ? 'st-badge-saweria' : 'st-badge-sociabuzz' }}">
                                                {{ $platformLabel }}
                                            </span>
                                        </td>
                                        <td class="fw-medium">
                                            {{ $tx->donor_name ?: 'Anonim' }}
                                        </td>
                                        <td>
                                            @if ($tx->note)
                                                <span class="d-inline-block text-truncate" style="max-width: 340px;" title="{{ $tx->note }}">
                                                    {{ $tx->note }}
                                                </span>
                                            @else
                                                <span class="st-muted">Tanpa pesan</span>
                                            @endif
                                        </td>
                                        <td class="text-end st-tabular">
                                            <span class="fw-semibold">{{ $formatRp($tx->amount) }}</span>
                                            @if ($tx->fee_amount > 0)
                                                <span class="d-block small st-muted">
                                                    Kotor {{ $formatRp($tx->gross_amount) }} (potongan {{ $formatRp($tx->fee_amount) }})
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="st-table-wrap md:d-none">
                    @foreach ($transactions as $tx)
                        @php
                            $platformVal = $tx->platform instanceof \App\Platform ? $tx->platform->value : (string) $tx->platform;
                            $platformLabel = $tx->platform instanceof \App\Platform ? $tx->platform->label() : ucfirst($platformVal);
                        @endphp
                        <article class="st-tx-mobile-item">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <span class="{{ $platformVal === 'saweria' ? 'st-badge-saweria' : 'st-badge-sociabuzz' }}">
                                    {{ $platformLabel }}
                                </span>
                                <span class="fw-semibold st-tabular">
                                    {{ $formatRp($tx->amount) }}
                                </span>
                            </div>
                            <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2">
                                <span class="fw-medium">{{ $tx->donor_name ?: 'Anonim' }}</span>
                                <span class="small st-muted st-tabular">
                                    {{ $tx->transaction_date->timezone(config('app.timezone'))->locale('id')->translatedFormat('d M Y, H:i') }}
                                </span>
                            </div>
                            @if ($tx->note)
                                <p class="small st-muted mb-0 mt-2">{{ $tx->note }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>

                @if ($transactions->hasPages())
                    <div class="p-3 md:p-4 border-top d-flex flex-column sm:flex-row align-items-center justify-content-between gap-3">
                        <p class="small st-muted mb-0 st-tabular">
                            Menampilkan {{ number_format($transactions->firstItem(), 0, ',', '.') }} sampai {{ number_format($transactions->lastItem(), 0, ',', '.') }} dari {{ number_format($transactions->total(), 0, ',', '.') }} transaksi
                        </p>
                        <nav aria-label="Navigasi halaman transaksi">
                            {{ $transactions->links() }}
                        </nav>
                    </div>
                @endif
            @endif
        </div>
    </section>

    @if ($hasData)
        <dialog id="resetConfirmDialog" class="dialog st-dialog" aria-labelledby="resetDialogTitle">
            <div class="dialog-header">
                <h2 id="resetDialogTitle" class="dialog-title fs-5 st-heading mb-0">
                    Hapus seluruh data transaksi?
                </h2>
                <button type="button" class="btn-close" data-close-dialog aria-label="Tutup dialog"></button>
            </div>
            <div class="dialog-body">
                <p class="mb-0 st-muted">
                    Tindakan ini akan menghapus seluruh {{ number_format($summary['overall']['count'], 0, ',', '.') }} transaksi yang tersimpan di database. Anda dapat mengimpor ulang file laporan atau memuat data contoh kapan saja.
                </p>
            </div>
            <div class="dialog-footer">
                <button type="button" class="btn btn-outline theme-secondary" data-close-dialog>
                    Batal
                </button>
                <form action="{{ route('reports.reset') }}" method="POST" data-loading-form>
                    @csrf
                    @method('DELETE')
                    <button
                        type="submit"
                        class="btn btn-solid theme-danger"
                        data-loading-text="Menghapus data..."
                    >
                        Ya, Hapus Semua Data
                    </button>
                </form>
            </div>
        </dialog>
    @endif
@endsection
