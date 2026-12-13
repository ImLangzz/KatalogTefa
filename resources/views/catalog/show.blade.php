@extends('layouts.app')

@section('title', $product->name)

@section('content')
    <section class="detail-shell">
        @php
            $backToDashboard = auth()->check();
        @endphp
        <a class="back-link" href="{{ $backToDashboard ? route('dashboard') : route('catalog.index') }}">
            <span aria-hidden="true">←</span> {{ $backToDashboard ? 'Kembali ke dashboard' : 'Kembali ke katalog' }}
        </a>
        <div class="detail-card">
            <div class="detail-gallery">
                @if ($product->images && count($product->images))
                    <img class="detail-main-image" src="{{ asset('storage/'.$product->images[0]) }}" alt="{{ $product->name }}">
                    @if (count($product->images) > 1)
                        <div class="detail-thumbnails">
                            @foreach (array_slice($product->images, 1) as $image)
                                <img src="{{ asset('storage/'.$image) }}" alt="{{ $product->name }}">
                            @endforeach
                        </div>
                    @endif
                @else
                    <div class="detail-placeholder"><span>{{ mb_substr($product->category, 0, 1) }}</span><strong>{{ $product->category }}</strong></div>
                @endif
            </div>
            <div class="detail-content">
                <div class="detail-heading">
                    <span class="product-category">{{ $product->category }}</span>
                    <h1>{{ $product->name }}</h1>
                    <span class="verified-badge">✓ Pedagang terverifikasi</span>
                </div>
                <p class="detail-price">{{ $product->price !== null ? 'Rp '.number_format((float) $product->price, 0, ',', '.') : 'Harga tidak dicantumkan' }}{{ $product->price !== null && $product->price_unit ? ' / '.$product->price_unit : '' }}</p>
                <div class="detail-description">
                    <h2>Informasi produk</h2>
                    <p>{{ $product->description }}</p>
                </div>
                <div class="store-card">
                    <span class="seller-avatar">{{ mb_substr($product->store_name ?: 'Toko TEFA', 0, 1) }}</span>
                    <div><small>Dipromosikan oleh</small><strong>{{ $product->store_name ?: 'Toko TEFA' }}</strong></div>
                </div>
                @if ($product->address)
                    @php
                        $mapQuery = $product->latitude !== null && $product->longitude !== null
                            ? $product->latitude.','.$product->longitude
                            : $product->address;
                    @endphp
                    <div class="location-card">
                        <div class="location-card-heading">
                            <span class="location-icon" aria-hidden="true">⌖</span>
                            <div><strong>Lokasi toko</strong><small>Alamat yang dicantumkan oleh pedagang</small></div>
                        </div>
                        <p>{{ $product->address }}</p>
                        <a class="button button-outline location-button" href="https://www.google.com/maps/search/?api=1&amp;query={{ urlencode($mapQuery) }}" target="_blank" rel="noopener noreferrer">
                            Buka lokasi di Google Maps <span aria-hidden="true">↗</span>
                        </a>
                    </div>
                @endif
                @auth
                    @if (auth()->id() !== $product->user_id && ! auth()->user()->isAdmin())
                        <details class="report-details">
                            <summary>Laporkan informasi produk</summary>
                            <form method="POST" action="{{ route('products.report', $product) }}" class="form-stack">
                                @csrf
                                <label>Alasan laporan<select name="reason" required><option value="">Pilih alasan...</option><option>Informasi tidak akurat</option><option>Produk terlarang</option><option>Produk ilegal atau berbahaya</option><option>Kontak mencurigakan</option><option>Lainnya</option></select></label>
                                <label>Detail tambahan<textarea name="details" rows="3" maxlength="1000" placeholder="Ceritakan masalahnya..."></textarea></label>
                                <button class="button button-danger button-small" type="submit">Kirim laporan</button>
                            </form>
                        </details>
                    @endif
                @else
                    <p class="small-muted report-signin"><a href="{{ route('login') }}">Masuk</a> untuk melaporkan informasi produk.</p>
                @endauth
            </div>
        </div>
    </section>
@endsection
