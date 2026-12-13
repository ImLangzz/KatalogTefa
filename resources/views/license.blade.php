@extends('layouts.app')

@section('title', 'Lisensi pedagang')

@section('content')
    <section class="dashboard-shell">
        <div class="dashboard-banner">
            <div>
                <span class="eyebrow">PENGELOLAAN LISENSI</span>
                <h1>Lisensi Pedagang TEFA</h1>
                <p>Ajukan lisensi atau pantau proses verifikasi usaha Anda di halaman khusus ini.</p>
            </div>
            <a class="button button-outline" href="{{ route('dashboard') }}">← Kembali ke dashboard</a>
        </div>

        <section class="panel-card license-page-card">
            <div class="section-heading compact">
                <div>
                    <span class="eyebrow">VERIFIKASI PEDAGANG</span>
                    <h2>Status dan pengajuan lisensi</h2>
                    <p>Lisensi yang disetujui admin diperlukan untuk memasarkan produk.</p>
                </div>
            </div>

            <div class="license-steps">
                <div class="step done"><span>1</span><strong>Akun Pengunjung</strong></div>
                <div class="step {{ $application ? 'current' : '' }}"><span>2</span><strong>Ajukan Permohonan</strong></div>
                <div class="step {{ $application?->status === 'approved' ? 'done' : '' }}"><span>3</span><strong>Verifikasi Admin</strong></div>
                <div class="step {{ auth()->user()->hasActiveLicense() ? 'done' : '' }}"><span>4</span><strong>Pedagang Terlisensi</strong></div>
            </div>

            @if ($application?->status === 'pending')
                <div class="notice notice-warm"><strong>Pengajuan sedang ditinjau.</strong> Admin akan memeriksa informasi usaha Anda. Status terbaru dapat dilihat di halaman ini.</div>
                <div class="application-summary"><strong>{{ $application->business_name }}</strong><span>{{ $application->categories }} · Diajukan {{ $application->created_at->format('d M Y') }}</span></div>
            @elseif ($application?->status === 'approved')
                <div class="notice notice-success"><strong>Lisensi aktif · {{ $application->license_number }}</strong><br>Produk Anda dapat dipublikasikan di Katalog TEFA.</div>
            @elseif ($application?->status === 'rejected')
                <div class="notice notice-error"><strong>Pengajuan perlu diperbaiki.</strong> {{ $application->admin_note }}</div>
            @elseif ($application?->status === 'revoked')
                <div class="notice notice-error"><strong>Lisensi sebelumnya dicabut.</strong> Anda dapat mengirim permohonan baru untuk ditinjau kembali.</div>
            @else
                <div class="notice notice-warm"><strong>Belum ada pengajuan lisensi.</strong> Lengkapi formulir berikut untuk memulai proses verifikasi.</div>
            @endif

            @unless (auth()->user()->hasActiveLicense() || $application?->status === 'pending')
                <form method="POST" action="{{ route('licenses.store') }}" class="form-stack license-form">
                    @csrf
                    <div class="form-grid">
                        <label>Nama usaha / toko<input name="business_name" value="{{ old('business_name', $application?->business_name) }}" required maxlength="120" placeholder="Contoh: TEFA Bakery RPL"></label>
                        <label>Fokus kategori produk<input name="categories" value="{{ old('categories', $application?->categories) }}" required maxlength="160" placeholder="Contoh: Makanan, Jasa Desain, Kerajinan"></label>
                        <label>Nomor kontak / WhatsApp <span class="optional">(opsional)</span><input name="phone" value="{{ old('phone', $application?->phone) }}" maxlength="32" placeholder="081234567890"></label>
                        <div class="location-field">
                            <label for="license-address">Lokasi / alamat usaha <span class="optional">(opsional)</span></label>
                            <input id="license-address" name="address" value="{{ old('address', $application?->address) }}" data-location-address maxlength="255" placeholder="Contoh: Bengkel TEFA Lt. 1">
                            <div class="location-action-row" data-location-picker>
                                <button class="button button-outline button-small" type="button" data-location-button>Gunakan lokasi terkini</button>
                                <span class="small-muted" data-location-status aria-live="polite">Isi alamat manual atau gunakan lokasi perangkat.</span>
                            </div>
                        </div>
                    </div>
                    <label>Alasan & deskripsi pengajuan lisensi<textarea name="description" rows="4" required maxlength="2000" placeholder="Jelaskan produk yang ingin dipasarkan dan komitmen menjaga kualitas serta keamanan katalog...">{{ old('description', $application?->description) }}</textarea></label>
                    <button class="button button-full" type="submit">Kirim permohonan lisensi <span>→</span></button>
                </form>
            @endunless
        </section>
    </section>
@endsection
