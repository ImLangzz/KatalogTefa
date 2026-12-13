@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @if (auth()->user()->isAdmin())
        <section class="dashboard-shell" data-authenticated-dashboard>
            <div class="dashboard-banner admin-banner">
                <div class="banner-icon">✳</div>
                <div><span class="eyebrow">PANEL PENGAWASAN & KEAMANAN TEFA</span><h1>Dashboard admin</h1><p>Kelola lisensi pedagang, moderasi laporan, dan pantau aktivitas katalog.</p></div>
                <div class="admin-active"><span class="status-pulse"></span> Admin aktif<strong>{{ auth()->user()->name }}</strong></div>
            </div>
            <div class="metrics-grid">
                <div class="metric-card metric-warm"><span>Antrean lisensi</span><strong>{{ $metrics['pendingLicenses'] }}</strong><small>menunggu verifikasi</small></div>
                <div class="metric-card"><span>Laporan menunggu</span><strong>{{ $metrics['pendingReports'] }}</strong><small>perlu ditindaklanjuti</small></div>
                <div class="metric-card"><span>Pedagang berlisensi</span><strong>{{ $metrics['licensedSellers'] }}</strong><small>penjual resmi aktif</small></div>
                <div class="metric-card"><span>Pengunjung</span><strong>{{ $metrics['visitors'] }}</strong><small>akun pengunjung</small></div>
                <div class="metric-card"><span>Katalog aktif</span><strong>{{ $metrics['products'] }}</strong><small>produk dipublikasikan</small></div>
            </div>
            <nav class="dashboard-tabs" role="tablist" aria-label="Menu dashboard admin">
                <button class="tab-link active" type="button" role="tab" aria-selected="true" data-admin-tab="katalog-admin">Katalog</button>
                <button class="tab-link" type="button" role="tab" aria-selected="false" data-admin-tab="lisensi-admin">Lisensi pedagang <span>{{ $metrics['pendingLicenses'] }}</span></button>
                <button class="tab-link" type="button" role="tab" aria-selected="false" data-admin-tab="laporan-admin">Laporan <span>{{ $metrics['pendingReports'] }}</span></button>
                <button class="tab-link" type="button" role="tab" aria-selected="false" data-admin-tab="pemulihan-admin">Pemulihan katalog <span>{{ $metrics['pendingRestorationRequests'] }}</span></button>
                <button class="tab-link" type="button" role="tab" aria-selected="false" data-admin-tab="akun-admin">Pedagang & pengunjung</button>
                <button class="tab-link" type="button" role="tab" aria-selected="false" data-admin-tab="aktivitas-admin">Riwayat aktivitas</button>
            </nav>

            <section id="lisensi-admin" class="panel-card admin-section" data-admin-panel hidden>
                <div class="section-heading compact"><div><span class="eyebrow">VERIFIKASI PEDAGANG</span><h2>Lisensi Pedagang</h2><p>Setujui pengajuan untuk menerbitkan lisensi resmi, atau tolak dengan alasan yang jelas.</p></div><span class="result-count">{{ $licenses->count() }} pengajuan</span></div>
                <div class="filter-row">
                    <div class="filter-pills" data-filter-group="license"><button class="filter-pill selected" data-filter-value="all">Semua</button><button class="filter-pill" data-filter-value="pending">Menunggu</button><button class="filter-pill" data-filter-value="approved">Aktif</button><button class="filter-pill" data-filter-value="rejected">Ditolak</button><button class="filter-pill" data-filter-value="revoked">Dicabut</button></div>
                    <input class="filter-search" type="search" placeholder="Cari pemohon atau usaha..." data-search-target="license">
                </div>
                <div class="admin-list">
                    @forelse ($licenses as $application)
                        <article class="admin-item" data-filter-type="license" data-filter-status="{{ $application->status }}" data-search-text="{{ strtolower($application->business_name.' '.$application->user->name.' '.$application->user->email.' '.$application->license_number) }}">
                            <div class="item-top"><div><span class="status-badge {{ $application->status }}">{{ $application->status === 'pending' ? 'Menunggu verifikasi' : ($application->status === 'approved' ? 'Pedagang berlisensi' : ($application->status === 'rejected' ? 'Ditolak' : 'Dicabut')) }}</span><span class="category-chip">{{ $application->categories }}</span></div><span class="small-muted">{{ $application->created_at->format('d M Y, H:i') }}</span></div>
                            <h3>{{ $application->business_name }}</h3>
                            <p class="item-meta">Pemohon: {{ $application->user->name }} ({{ $application->user->email }}) @if ($application->phone) · Kontak {{ $application->phone }} @endif</p>
                            @if ($application->address)<p class="item-meta">Alamat: {{ $application->address }}</p>@endif
                            <div class="description-box"><strong>Keterangan pengajuan</strong><p>{{ $application->description }}</p></div>
                            @if ($application->admin_note)<p class="item-note">Catatan admin: {{ $application->admin_note }}</p>@endif
                            @if ($application->license_number)<p class="license-number">No. lisensi <strong>{{ $application->license_number }}</strong></p>@endif
                            @if ($application->status === 'pending')
                                <div class="admin-actions">
                                    <form method="POST" action="{{ route('admin.licenses.approve', $application) }}" class="inline-action">@csrf<input name="admin_note" maxlength="1000" placeholder="Catatan persetujuan (opsional)"><button class="button button-small" type="submit">✓ Setujui & terbitkan</button></form>
                                    <form method="POST" action="{{ route('admin.licenses.reject', $application) }}" class="inline-action">@csrf<input name="admin_note" maxlength="1000" required placeholder="Alasan penolakan..."><button class="button button-danger button-small" type="submit">Tolak</button></form>
                                </div>
                            @elseif ($application->status === 'approved')
                                <form method="POST" action="{{ route('admin.licenses.revoke', $application) }}" class="revoke-form" data-confirm="Cabut lisensi ini? Semua produk penjual akan disembunyikan.">@csrf<button class="button button-danger button-small" type="submit">Cabut lisensi</button></form>
                            @endif
                        </article>
                    @empty
                        <div class="empty-state compact-empty"><span class="empty-icon">✓</span><h3>Belum ada pengajuan lisensi</h3><p>Pengajuan pedagang baru akan muncul di sini.</p></div>
                    @endforelse
                </div>
            </section>

            <section id="laporan-admin" class="panel-card admin-section" data-admin-panel hidden>
                <div class="section-heading compact"><div><span class="eyebrow">MODERASI & KEAMANAN</span><h2>Laporan pengguna</h2><p>Laporan terbaru yang belum ditinjau muncul terlebih dahulu.</p></div><span class="result-count">{{ $reports->count() }} laporan</span></div>
                <div class="filter-row">
                    <div class="filter-pills" data-filter-group="report"><button class="filter-pill selected" data-filter-value="all">Semua</button><button class="filter-pill" data-filter-value="pending">Perlu ditinjau</button><button class="filter-pill" data-filter-value="reviewed">Ditinjau</button><button class="filter-pill" data-filter-value="dismissed">Ditolak</button></div>
                    <input class="filter-search" type="search" placeholder="Cari produk atau pelapor..." data-search-target="report">
                </div>
                <div class="admin-list">
                    @forelse ($reports as $report)
                        <article class="admin-item" data-filter-type="report" data-filter-status="{{ $report->status }}" data-search-text="{{ strtolower(($report->product?->name ?? 'produk dihapus').' '.$report->reporter->name.' '.$report->reason) }}">
                            <div class="item-top"><span class="status-badge {{ $report->status }}">{{ $report->status === 'pending' ? 'Perlu ditinjau' : ($report->status === 'reviewed' ? 'Ditinjau' : 'Ditolak') }}</span><span class="small-muted">{{ $report->created_at->format('d M Y, H:i') }}</span></div>
                            <h3>{{ $report->product?->name ?? 'Produk sudah tidak tersedia' }}</h3>
                            <p class="item-meta">Pelapor: {{ $report->reporter->name }} · {{ $report->reason }}</p>
                            @if ($report->details)<p class="item-note">{{ $report->details }}</p>@endif
                            @if ($report->status === 'pending')
                                <div class="report-actions">
                                    @if ($report->product)<form method="POST" action="{{ route('admin.reports.remove-product', $report) }}" data-confirm="Hapus produk ini dari katalog publik? Produk dan riwayat laporan tetap tersimpan.">@csrf<button class="button button-danger button-small" type="submit">Hapus dari katalog</button></form>@endif
                                    <form method="POST" action="{{ route('admin.reports.review', $report) }}">@csrf<button class="button button-outline button-small" type="submit">Tandai ditinjau</button></form>
                                    <form method="POST" action="{{ route('admin.reports.dismiss', $report) }}">@csrf<button class="button button-quiet button-small" type="submit">Tolak laporan</button></form>
                                </div>
                            @endif
                        </article>
                    @empty
                        <div class="empty-state compact-empty"><span class="empty-icon">✓</span><h3>Semua aman untuk saat ini</h3><p>Belum ada laporan dari pengguna. Laporan baru akan muncul di sini.</p></div>
                    @endforelse
                </div>
            </section>

            <section id="pemulihan-admin" class="panel-card admin-section" data-admin-panel hidden>
                <div class="section-heading compact"><div><span class="eyebrow">PENINJAUAN KATALOG</span><h2>Pengajuan pemulihan katalog</h2><p>Baca syarat admin dan surat pedagang, lalu putuskan apakah produk dapat ditayangkan kembali.</p></div><span class="result-count">{{ $restorationRequests->where('status', 'pending')->count() }} menunggu</span></div>
                <div class="filter-row">
                    <div class="filter-pills" data-filter-group="restoration"><button class="filter-pill selected" data-filter-value="all">Semua</button><button class="filter-pill" data-filter-value="pending">Menunggu</button><button class="filter-pill" data-filter-value="approved">Disetujui</button><button class="filter-pill" data-filter-value="rejected">Ditolak</button></div>
                    <input class="filter-search" type="search" placeholder="Cari produk atau pedagang..." data-search-target="restoration">
                </div>
                <div class="admin-list">
                    @forelse ($restorationRequests as $restorationRequest)
                        <article class="admin-item" data-filter-type="restoration" data-filter-status="{{ $restorationRequest->status }}" data-search-text="{{ strtolower($restorationRequest->product->name.' '.$restorationRequest->product->user->name.' '.$restorationRequest->request_letter) }}">
                            <div class="item-top"><span class="status-badge {{ $restorationRequest->status }}">{{ $restorationRequest->status === 'pending' ? 'Menunggu keputusan' : ($restorationRequest->status === 'approved' ? 'Disetujui' : 'Ditolak') }}</span><span class="small-muted">Diajukan {{ $restorationRequest->created_at->format('d M Y, H:i') }}</span></div>
                            <h3>{{ $restorationRequest->product->name }}</h3>
                            <p class="item-meta">Pedagang: {{ $restorationRequest->product->user->name }} · {{ $restorationRequest->product->store_name ?: 'Toko TEFA' }}</p>
                            <div class="description-box"><strong>Syarat pemulihan dari admin</strong><p>{{ $restorationRequest->restoration_terms }}</p></div>
                            <div class="description-box"><strong>Surat pengajuan pedagang</strong><p>{{ $restorationRequest->request_letter }}</p></div>
                            @if ($restorationRequest->admin_note)<p class="item-note">Catatan keputusan: {{ $restorationRequest->admin_note }}</p>@endif
                            @if ($restorationRequest->status === 'pending')
                                <div class="admin-actions">
                                    <form method="POST" action="{{ route('admin.restoration-requests.approve', $restorationRequest) }}" class="inline-action">@csrf<input name="admin_note" maxlength="1000" placeholder="Catatan persetujuan (opsional)"><button class="button button-small" type="submit">Setujui & tayangkan kembali</button></form>
                                    <form method="POST" action="{{ route('admin.restoration-requests.reject', $restorationRequest) }}" class="form-stack">@csrf<label>Alasan penolakan wajib diisi<textarea name="admin_note" rows="2" required maxlength="1000" placeholder="Tuliskan alasan penolakan..."></textarea></label><button class="button button-danger button-small" type="submit">Tolak pemulihan katalog</button></form>
                                </div>
                            @elseif ($restorationRequest->reviewed_at)
                                <p class="small-muted">Diproses {{ $restorationRequest->reviewed_at->format('d M Y, H:i') }}@if ($restorationRequest->reviewer) oleh {{ $restorationRequest->reviewer->name }}@endif</p>
                            @endif
                        </article>
                    @empty
                        <div class="empty-state compact-empty"><span class="empty-icon">✓</span><h3>Belum ada pengajuan pemulihan</h3><p>Surat pengajuan dari pedagang akan muncul di sini.</p></div>
                    @endforelse
                </div>
            </section>

            <section id="akun-admin" class="panel-card admin-section" data-admin-panel hidden>
                <div class="section-heading compact"><div><span class="eyebrow">PEMBEDA PERAN AKUN</span><h2>Pedagang & Pengunjung</h2><p>Daftar pengguna untuk memantau status lisensi pedagang.</p></div><span class="result-count">{{ $accounts->count() }} akun</span></div>
                <div class="filter-row"><div class="filter-pills" data-filter-group="account"><button class="filter-pill selected" data-filter-value="all">Semua akun</button><button class="filter-pill" data-filter-value="seller">Pedagang</button><button class="filter-pill" data-filter-value="visitor">Pengunjung</button><button class="filter-pill" data-filter-value="admin">Admin</button></div><input class="filter-search" type="search" placeholder="Cari nama atau email..." data-search-target="account"></div>
                <div class="account-list">
                    @foreach ($accounts as $account)
                        <article class="account-row" data-filter-type="account" data-filter-status="{{ $account->role }}" data-search-text="{{ strtolower($account->name.' '.$account->email) }}"><span class="seller-avatar">{{ mb_substr($account->name, 0, 1) }}</span><div class="account-copy"><strong>{{ $account->name }}</strong><span>{{ $account->email }} · {{ $account->products_count }} produk · {{ $account->license_applications_count }} pengajuan lisensi</span></div><span class="role-pill {{ $account->role }}">{{ $account->role === 'admin' ? 'Admin' : ($account->role === 'seller' ? 'Pedagang' : 'Pengunjung') }}</span></article>
                    @endforeach
                </div>
            </section>

            <section id="katalog-admin" class="panel-card admin-section" data-admin-panel>
                <div class="section-heading compact"><div><span class="eyebrow">KATALOG TEFA</span><h2>Produk penjual</h2><p>Pantau produk aktif dan produk yang disembunyikan.</p></div><span class="result-count">{{ $products->count() }} produk</span></div>
                <div class="filter-row">
                    <div class="filter-pills" data-filter-group="product"><button class="filter-pill selected" data-filter-value="all">Semua</button><button class="filter-pill" data-filter-value="published">Tayang</button><button class="filter-pill" data-filter-value="hidden">Disembunyikan</button></div>
                    <input class="filter-search" type="search" placeholder="Cari produk atau penjual..." data-search-target="product">
                </div>
                <div class="account-list">
                    @forelse ($products as $product)
                        <article class="account-row" data-filter-type="product" data-filter-status="{{ $product->status }}" data-search-text="{{ strtolower($product->name.' '.$product->category.' '.$product->user->name) }}">
                            <span class="mini-product-image">@if ($product->images && count($product->images))<img src="{{ asset('storage/'.$product->images[0]) }}" alt="">@else<span>{{ mb_substr($product->category, 0, 1) }}</span>@endif</span>
                            <div class="account-copy"><strong>{{ $product->name }}</strong><span>{{ $product->category }} · {{ $product->user->name }} · {{ $product->status === 'published' ? 'Tayang' : 'Disembunyikan' }}</span></div>
                            @if ($product->status === 'published')
                                <div class="report-actions">
                                    <a class="button button-outline button-small" href="{{ route('catalog.show', $product) }}" target="_blank" rel="noopener noreferrer">Lihat produk</a>
                                    <form method="POST" action="{{ route('admin.products.remove', $product) }}" data-confirm="Hapus produk ini dari katalog publik? Produk dan riwayatnya tetap tersimpan.">
                                        @csrf
                                        <button class="button button-danger button-small" type="submit">Hapus dari katalog</button>
                                    </form>
                                </div>
                            @endif
                        </article>
                        @if ($product->restoration_terms)
                            <div class="notice notice-warm">
                                <strong>Syarat pemulihan: {{ $product->name }}</strong>
                                <p>{{ $product->restoration_terms }}</p>
                                <small>Ditulis {{ $product->restoration_terms_updated_at?->format('d M Y, H:i') ?? '—' }}@if ($product->restorationTermsAuthor) oleh {{ $product->restorationTermsAuthor->name }}@endif</small>
                            </div>
                        @endif
                        @if ($product->status === 'hidden')
                            @if ($product->restorationRequests->first()?->status === 'pending')
                                <div class="notice notice-warm">
                                    <strong>Pengajuan pemulihan menunggu keputusan Anda.</strong>
                                    <p>Tinjau surat penjual untuk menyetujui pemulihan katalog atau menolaknya.</p>
                                    <a class="button button-outline button-small" href="{{ route('dashboard') }}#pemulihan-admin">Tinjau pengajuan pemulihan</a>
                                </div>
                            @else
                                <form method="POST" action="{{ route('admin.products.restoration-terms', $product) }}" class="form-stack">
                                    @csrf
                                    <label>Syarat untuk mengaktifkan kembali {{ $product->name }}
                                        <textarea name="restoration_terms" rows="3" required maxlength="2000" placeholder="Tuliskan perbaikan atau komitmen yang harus disetujui pedagang...">{{ $product->restoration_terms }}</textarea>
                                    </label>
                                    <button class="button button-outline button-small" type="submit">{{ $product->restoration_terms ? 'Perbarui syarat' : 'Kirim syarat pemulihan' }}</button>
                                </form>
                            @endif
                        @endif
                    @empty
                        <div class="empty-state compact-empty"><h3>Belum ada produk</h3><p>Produk yang dipublikasikan penjual berlisensi akan tampil di sini.</p></div>
                    @endforelse
                </div>
            </section>

            <section id="aktivitas-admin" class="panel-card admin-section" data-admin-panel hidden>
                <div class="section-heading compact"><div><span class="eyebrow">PENGAWASAN SISTEM</span><h2>Riwayat aktivitas</h2><p>Catatan perubahan lisensi, moderasi laporan, dan aktivitas katalog.</p></div><span class="result-count">{{ $activities->count() }} catatan</span></div>
                <div class="filter-row">
                    <div class="filter-pills" data-filter-group="activity"><button class="filter-pill selected" data-filter-value="all">Semua</button><button class="filter-pill" data-filter-value="info">Info</button><button class="filter-pill" data-filter-value="warning">Perhatian</button><button class="filter-pill" data-filter-value="important">Penting</button></div>
                    <input class="filter-search" type="search" placeholder="Cari aktivitas..." data-search-target="activity">
                </div>
                <div class="activity-list">
                    @forelse ($activities as $activity)
                        <article class="activity-row" data-filter-type="activity" data-filter-status="{{ $activity->type }}" data-search-text="{{ strtolower($activity->message.' '.($activity->user?->name ?? 'Sistem')) }}"><span class="status-badge {{ $activity->type }}">{{ $activity->type === 'important' ? 'Penting' : ($activity->type === 'warning' ? 'Perhatian' : 'Info') }}</span><div><strong>{{ $activity->message }}</strong><small>{{ $activity->created_at->format('d M Y, H:i') }} · Oleh: {{ $activity->user?->name ?? 'Sistem' }}</small></div></article>
                    @empty
                        <div class="empty-state compact-empty"><p>Belum ada aktivitas tercatat.</p></div>
                    @endforelse
                </div>
            </section>
        </section>
    @else
        <section class="dashboard-shell" data-authenticated-dashboard>
            <div class="dashboard-banner">
                <div><span class="eyebrow">PANEL AKUN TEFA</span><h1>Dashboard {{ auth()->user()->isVerifiedSeller() ? 'Pedagang' : 'Pengunjung' }}</h1><p>{{ auth()->user()->isVerifiedSeller() ? 'Promosikan produk UMKM Anda di Katalog TEFA.' : 'Jelajahi produk UMKM dan karya Teaching Factory.' }}</p></div>
                <div class="user-summary"><span class="seller-avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span><div><span class="role-pill {{ auth()->user()->isVerifiedSeller() ? 'seller' : 'visitor' }}">{{ auth()->user()->isVerifiedSeller() ? 'Pedagang' : 'Pengunjung' }}</span><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->email }}</small></div></div>
            </div>
            <div class="user-dashboard-grid">
                @if (auth()->user()->isVerifiedSeller())
                    <aside class="dashboard-sidebar seller-dashboard-sidebar">
                        <span class="eyebrow">MENU DASHBOARD</span>
                        <a href="#katalog-saya" class="side-link active" data-user-panel-target="katalog-saya"><span>↗</span> Promosikan produk <b>{{ $products->count() }}</b></a>
                        <a href="#katalog" class="side-link" data-user-panel-target="katalog"><span>◈</span> Jelajahi katalog <b>{{ $catalogProducts->total() }}</b></a>
                        <a href="#ringkasan" class="side-link" data-user-panel-target="ringkasan"><span>◇</span> Ringkasan akun</a>
                        <a href="{{ route('licenses.index') }}" class="side-link"><span>▤</span> Lisensi pedagang <b>{{ $application?->status === 'pending' ? 'Menunggu' : ($application?->status === 'approved' ? 'Aktif' : 'Ajukan') }}</b></a>
                        <a href="#laporan-saya" class="side-link" data-user-panel-target="laporan-saya"><span>⚑</span> Riwayat laporan <b>{{ $reports->count() }}</b></a>
                        <div class="sidebar-note"><strong>Keamanan TEFA</strong><p>Hanya pedagang dengan lisensi terverifikasi Admin Security yang dapat memasarkan produk.</p></div>
                    </aside>
                @else
                    <aside class="visitor-menu-panel" aria-label="Menu khusus pengunjung">
                        <div class="visitor-menu-heading">
                            <span class="eyebrow">RUANG PENGUNJUNG</span>
                            <h2>Menu Pengunjung</h2>
                            <p>Pilih layanan yang ingin Anda buka.</p>
                        </div>
                        <nav class="visitor-menu-links" aria-label="Navigasi pengunjung">
                            <a href="#katalog" class="visitor-menu-link active" data-user-panel-target="katalog">
                                <span class="visitor-menu-icon" aria-hidden="true">⌕</span>
                                <span class="visitor-menu-copy"><strong>Jelajahi katalog</strong><small>Temukan produk TEFA</small></span>
                                <b>{{ $catalogProducts->total() }}</b>
                            </a>
                            <a href="#ringkasan" class="visitor-menu-link" data-user-panel-target="ringkasan">
                                <span class="visitor-menu-icon" aria-hidden="true">◇</span>
                                <span class="visitor-menu-copy"><strong>Ringkasan akun</strong><small>Informasi akun Anda</small></span>
                            </a>
                            <a href="{{ route('licenses.index') }}" class="visitor-menu-link">
                                <span class="visitor-menu-icon" aria-hidden="true">▤</span>
                                <span class="visitor-menu-copy"><strong>Ajukan lisensi</strong><small>Mulai promosikan usaha</small></span>
                                <b>{{ $application?->status === 'pending' ? 'Menunggu' : 'Ajukan' }}</b>
                            </a>
                            <a href="#laporan-saya" class="visitor-menu-link" data-user-panel-target="laporan-saya">
                                <span class="visitor-menu-icon" aria-hidden="true">⚑</span>
                                <span class="visitor-menu-copy"><strong>Laporan saya</strong><small>Riwayat laporan katalog</small></span>
                                <b>{{ $reports->count() }}</b>
                            </a>
                        </nav>
                        <div class="visitor-menu-note"><strong>Ingin mulai berjualan?</strong><p>Ajukan lisensi agar usaha Anda dapat tampil setelah diverifikasi admin.</p></div>
                    </aside>
                @endif
                <div class="dashboard-content" data-user-panels data-default-panel="{{ auth()->user()->isVerifiedSeller() ? 'katalog-saya' : 'katalog' }}">
                    <section id="katalog" class="panel-card" data-user-panel @if (auth()->user()->isVerifiedSeller()) hidden @endif>
                        <div class="section-heading compact">
                            <div><span class="eyebrow">KATALOG TEACHING FACTORY</span><h2>Jelajahi produk TEFA</h2><p>Produk dari penjual berlisensi yang sudah diverifikasi admin.</p></div>
                            <span class="result-count">{{ $catalogProducts->total() }} produk</span>
                        </div>
                        <form class="search-form dashboard-search" method="GET" action="{{ route('dashboard') }}">
                            <input type="search" name="q" value="{{ $catalogSearch }}" placeholder="Cari nama, kategori, atau deskripsi produk..." aria-label="Cari produk katalog">
                            <button class="button button-small" type="submit">Cari</button>
                        </form>
                        @if ($catalogProducts->isEmpty())
                            <div class="empty-state compact-empty"><span class="empty-icon">⌕</span><h3>{{ $catalogSearch ? 'Produk belum ditemukan' : 'Katalog sedang disiapkan' }}</h3><p>{{ $catalogSearch ? 'Coba kata kunci lain.' : 'Produk penjual TEFA terverifikasi akan ditampilkan di sini.' }}</p></div>
                        @else
                            <div class="product-grid dashboard-product-grid">
                                @foreach ($catalogProducts as $product)
                                    <a class="product-card" href="{{ route('catalog.show', $product) }}">
                                        <div class="product-image">
                                            @if ($product->images && count($product->images))
                                                <img src="{{ asset('storage/'.$product->images[0]) }}" alt="{{ $product->name }}" loading="lazy">
                                            @else
                                                <div class="image-placeholder placeholder-{{ $loop->index % 5 }}"><span>{{ mb_substr($product->category, 0, 1) }}</span><small>{{ $product->category }}</small></div>
                                            @endif
                                        </div>
                                        <div class="product-info">
                                            <span class="product-category">{{ $product->category }}</span>
                                            <h3>{{ $product->name }}</h3>
                                            <p>{{ Str::limit($product->description, 92) }}</p>
                                            <div class="product-bottom"><strong>{{ $product->price ? 'Rp '.number_format((float) $product->price, 0, ',', '.') : 'Harga tidak dicantumkan' }}{{ $product->price && $product->price_unit ? ' / '.$product->price_unit : '' }}</strong><span class="verified-badge">✓ Terverifikasi</span></div>
                                            <div class="seller-line"><span class="seller-avatar">{{ mb_substr($product->store_name ?: 'Toko TEFA', 0, 1) }}</span>{{ $product->store_name ?: 'Toko TEFA' }}</div>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                            <div class="pagination-wrap">{{ $catalogProducts->links() }}</div>
                        @endif
                    </section>

                    <section id="ringkasan" class="panel-card" data-user-panel hidden>
                        <div class="section-heading compact"><div><span class="eyebrow">RINGKASAN AKUN</span><h2>Halo, {{ auth()->user()->name }}</h2><p>Semua aktivitas akun TEFA Anda dapat diakses melalui menu di samping.</p></div></div>
                        <div class="metrics-grid">
                            <div class="metric-card"><span>Jenis akun</span><strong>{{ auth()->user()->isVerifiedSeller() ? 'Penjual' : 'Pengunjung' }}</strong><small>{{ auth()->user()->isVerifiedSeller() ? 'terverifikasi admin' : 'akun aktif' }}</small></div>
                            @if (auth()->user()->isVerifiedSeller())<div class="metric-card"><span>Katalog saya</span><strong>{{ $products->count() }}</strong><small>produk Anda</small></div>@endif
                            <div class="metric-card"><span>Laporan saya</span><strong>{{ $reports->count() }}</strong><small>laporan dikirim</small></div>
                        </div>
                        <p class="muted">{{ auth()->user()->isVerifiedSeller() ? 'Lisensi pedagang Anda aktif. Kelola produk dan laporan melalui menu dashboard.' : 'Ingin mulai memasarkan produk? Ajukan lisensi pedagang untuk diverifikasi admin.' }}</p>
                    </section>

                    @if (auth()->user()->isVerifiedSeller())
                        <section id="katalog-saya" class="panel-card promotion-panel" data-user-panel="katalog-saya">
                            @if ($products->isEmpty())
                                <div class="promotion-heading"><span class="promotion-heading-icon" aria-hidden="true">↗</span><div><span class="eyebrow">ETALASE UMKM TERVERIFIKASI</span><h2>Promosikan produk Anda</h2><p>Kenalkan toko dan produk Anda kepada pengunjung Katalog TEFA.</p></div></div>
                                <form method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data" class="form-stack product-form">
                                    @csrf
                                    <h3 class="form-section-title">1. Informasi toko dan jualan</h3>
                                    <div class="form-grid">
                                        <label>Nama toko<input name="store_name" value="{{ old('store_name') }}" required maxlength="120" placeholder="Contoh: Toko TEFA Bakery"></label>
                                        <label>Nama produk<input name="name" value="{{ old('name') }}" required maxlength="120" placeholder="Contoh: Roti sourdough rumahan"></label>
                                        <label>Kategori<input name="category" value="{{ old('category') }}" required maxlength="80" list="category-suggestions" placeholder="Pilih atau ketik kategori..."><datalist id="category-suggestions"><option>Makanan & Minuman</option><option>Kerajinan</option><option>Fashion & Tekstil</option><option>Jasa & Desain</option><option>Elektronik & Teknik</option><option>Pertanian</option><option>Lainnya</option></datalist></label>
                                    </div>
                                    <label>Deskripsi jualan<textarea name="description" rows="4" required maxlength="5000" placeholder="Ceritakan produk, keunggulan, bahan, ukuran, dan cara pemesanan...">{{ old('description') }}</textarea></label>
                                    <h3 class="form-section-title">2. Informasi tambahan <span class="optional">(semua opsional)</span></h3>
                                    <div class="form-grid"><label>Harga <span class="optional">(opsional)</span><div class="input-prefix"><span>Rp</span><input name="price" type="number" min="0" step="100" value="{{ old('price') }}" placeholder="Tidak wajib diisi"></div><small>Isi jika ingin menampilkan harga; kosongkan jika tidak ingin menampilkannya.</small></label><label>Satuan harga <span class="optional">(opsional)</span><input name="price_unit" value="{{ old('price_unit') }}" maxlength="40" placeholder="Contoh: pcs, porsi, paket"></label></div>
                                    <h3 class="form-section-title">3. Tempat jualan</h3>
                                    <label>Alamat atau nama tempat jualan<input id="address" name="address" value="{{ old('address') }}" data-location-address required maxlength="255" placeholder="Ketik alamat atau nama tempat jualan"><small>Alamat bisa diketik, atau isi otomatis dengan lokasi perangkat.</small></label>
                                    <div class="location-action-row" data-location-picker><input id="latitude" name="latitude" data-location-latitude type="hidden" value="{{ old('latitude') }}"><input id="longitude" name="longitude" data-location-longitude type="hidden" value="{{ old('longitude') }}"><button type="button" class="button button-outline button-small" data-location-button>Gunakan lokasi terkini</button><span class="small-muted" data-location-status aria-live="polite">Lokasi GPS opsional.</span></div>
                                    <h3 class="form-section-title">4. Foto produk</h3>
                                    <label>Upload foto produk<input class="file-input" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple><small>JPG, PNG, atau WEBP. Maksimal 8 foto per unggahan, 5 MB per foto.</small></label>
                                    <div class="image-preview" data-image-preview></div>
                                    <button class="button button-full" type="submit">Publikasikan katalog <span>→</span></button>
                                </form>
                            @else
                                <div class="promotion-heading"><span class="promotion-heading-icon" aria-hidden="true">✓</span><div><span class="eyebrow">ETALASE UMKM TERVERIFIKASI</span><h2>Produk Anda sudah dipromosikan</h2><p>Kelola informasi katalog yang telah Anda tampilkan di Katalog TEFA.</p></div></div>
                                @foreach ($products as $product)
                                    <article class="seller-product-row">
                                        <span class="mini-product-image">@if ($product->images && count($product->images))<img src="{{ asset('storage/'.$product->images[0]) }}" alt="">@else<span>{{ mb_substr($product->category, 0, 1) }}</span>@endif</span>
                                        <span><strong>{{ $product->store_name ?: 'Toko TEFA' }} · {{ $product->name }}</strong><small>{{ $product->category }} · {{ $product->address }} · {{ $product->status === 'published' ? 'Tayang di katalog' : 'Disembunyikan oleh admin' }}</small></span>
                                        <span class="seller-product-actions">
                                            @if ($product->status === 'published')<a class="row-arrow" href="{{ route('catalog.show', $product) }}">Lihat</a>@endif
                                            @if ($product->restorationRequests->first()?->status === 'pending')
                                                <span class="status-badge pending">Menunggu tinjauan admin</span>
                                            @else
                                                <a class="button button-outline button-small" href="{{ route('products.edit', $product) }}">Edit katalog</a>
                                            @endif
                                        </span>
                                    </article>
                                    @if ($product->status === 'hidden')
                                        @if ($product->restoration_terms)
                                            <div class="notice notice-warm">
                                                <strong>Syarat pemulihan dari admin</strong>
                                                <p>{{ $product->restoration_terms }}</p>
                                            </div>
                                            @php($latestRestorationRequest = $product->restorationRequests->first())
                                            @if ($latestRestorationRequest?->status === 'pending')
                                                <div class="notice notice-warm"><strong>Pengajuan terkirim.</strong> Admin sedang meninjau surat Anda.</div>
                                            @else
                                                @if ($latestRestorationRequest?->status === 'rejected')
                                                    <div class="notice notice-error"><strong>Pengajuan sebelumnya ditolak.</strong> {{ $latestRestorationRequest->admin_note }}</div>
                                                @elseif ($latestRestorationRequest?->status === 'approved')
                                                    <div class="notice notice-success">Pengajuan sebelumnya disetujui pada {{ $latestRestorationRequest->reviewed_at?->format('d M Y, H:i') }}. Jika katalog kembali disembunyikan, Anda dapat mengajukan lagi.</div>
                                                @endif
                                                <form method="POST" action="{{ route('products.restoration-requests.store', $product) }}" class="form-stack">
                                                    @csrf
                                                    <label>Surat pengajuan pemulihan katalog
                                                        <textarea name="request_letter" rows="4" required maxlength="5000" placeholder="Jelaskan perbaikan yang sudah dilakukan dan bagaimana Anda akan memenuhi syarat admin...">{{ old('request_letter') }}</textarea>
                                                        <small>Pengajuan akan diperiksa admin. Produk tetap tersembunyi sampai disetujui.</small>
                                                    </label>
                                                    <button class="button button-full" type="submit">Kirim surat pengajuan pemulihan</button>
                                                </form>
                                            @endif
                                        @else
                                            <div class="notice notice-warm"><strong>Produk menunggu syarat admin.</strong> Admin perlu menuliskan syarat sebelum Anda dapat mengajukan pemulihan.</div>
                                        @endif
                                    @endif
                                @endforeach
                            @endif
                        </section>
                    @endif

                    <section id="laporan-saya" class="panel-card" data-user-panel hidden>
                        <div class="section-heading compact"><div><span class="eyebrow">MODERASI & KEAMANAN</span><h2>Riwayat laporan</h2><p>Laporan katalog yang pernah Anda kirim.</p></div><span class="result-count">{{ $reports->count() }} laporan</span></div>
                        @forelse ($reports as $report)
                            <div class="activity-row"><span class="status-badge {{ $report->status }}">{{ $report->status === 'pending' ? 'Menunggu' : ($report->status === 'reviewed' ? 'Ditinjau' : 'Ditolak') }}</span><div><strong>{{ $report->product?->name ?? 'Produk tidak tersedia' }} · {{ $report->reason }}</strong><small>Dikirim {{ $report->created_at->format('d M Y, H:i') }}</small></div></div>
                        @empty
                            <div class="empty-state compact-empty"><p>Anda belum mengirim laporan katalog.</p></div>
                        @endforelse
                    </section>
                </div>
            </div>
        </section>
    @endif
@endsection
