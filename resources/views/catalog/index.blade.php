@extends('layouts.app')

@section('title', 'Katalog produk Teaching Factory')

@section('content')
    <section class="hero">
        <div class="hero-inner">
            <div class="hero-copy">
                <span class="eyebrow">KATALOG TEACHING FACTORY</span>
                <h1>Produk karya nyata,<br><span>dibuat dengan keahlian.</span></h1>
                <p>Temukan produk unggulan dari pedagang TEFA berlisensi resmi. Jelajahi informasi produk dan lokasi toko.</p>
                <form class="search-form" method="GET" action="{{ route('catalog.index') }}">
                    <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama atau keterangan produk..." aria-label="Cari produk">
                    <button class="button" type="submit">Cari <span aria-hidden="true">→</span></button>
                </form>
                <div class="hero-note"><span class="check-dot">✓</span> Pedagang terverifikasi · Karya lokal · Langsung dari pembuat</div>
            </div>
            <aside class="hero-card">
                <div class="hero-card-top"><span class="shield-icon">✓</span><span class="eyebrow">BELANJA LEBIH YAKIN</span></div>
                <h2>Jelajahi Katalog TEFA</h2>
                <p>Setiap penjual yang tampil telah melalui proses verifikasi lisensi oleh admin.</p>
                @auth
                    <a class="button button-outline" href="{{ route('dashboard') }}">Buka dashboard</a>
                @else
                    <a class="button button-outline" href="{{ route('register') }}">Gabung sebagai penjual</a>
                @endauth
                <div class="hero-stat"><strong>{{ $products->total() }}</strong><span>produk tersedia</span><strong>{{ $categories->count() }}</strong><span>kategori</span></div>
            </aside>
        </div>
        <div class="hero-shape shape-one"></div><div class="hero-shape shape-two"></div>
    </section>

    <section class="catalog-section section-shell">
        <div class="section-heading">
            <div><span class="eyebrow">DARI KARYA, UNTUK SEMUA</span><h2>{{ $search !== '' ? 'Hasil pencarian' : 'Produk pilihan' }}</h2><p>{{ $search !== '' ? 'Menampilkan hasil untuk “'.$search.'”.' : 'Kreasi terbaik dari Teaching Factory pilihan.' }}</p></div>
            <span class="result-count">{{ $products->total() }} produk</span>
        </div>
        @if ($categories->isNotEmpty())
            <div class="category-row"><a class="category-chip {{ $search === '' ? 'selected' : '' }}" href="{{ route('catalog.index') }}">Semua produk</a>@foreach ($categories as $category)<a class="category-chip" href="{{ route('catalog.index', ['q' => $category]) }}">{{ $category }}</a>@endforeach</div>
        @endif

        @if ($products->isEmpty())
            <div class="empty-state"><span class="empty-icon">⌕</span><h3>{{ $search ? 'Produk belum ditemukan' : 'Katalog sedang disiapkan' }}</h3><p>{{ $search ? 'Coba kata kunci lain, atau jelajahi kategori yang tersedia.' : 'Belum ada produk yang dipublikasikan. Pedagang TEFA berlisensi dapat mulai berjualan dari dashboard.' }}</p>@if ($search)<a href="{{ route('catalog.index') }}" class="button button-outline">Lihat semua produk</a>@endif</div>
        @else
            <div class="product-grid">
                @foreach ($products as $product)
                    <a class="product-card" href="{{ route('catalog.show', $product) }}">
                        <div class="product-image">
                            @if ($product->images && count($product->images))
                                <img src="{{ asset('storage/'.$product->images[0]) }}" alt="{{ $product->name }}" loading="lazy">
                            @else
                                <div class="image-placeholder placeholder-{{ $loop->index % 5 }}"><span>{{ mb_substr($product->category, 0, 1) }}</span><small>{{ $product->category }}</small></div>
                            @endif
                        </div>
                        <div class="product-info"><span class="product-category">{{ $product->category }}</span><h3>{{ $product->name }}</h3><p>{{ Str::limit($product->description, 92) }}</p>
                            <div class="product-bottom"><strong>{{ $product->price ? 'Rp '.number_format((float) $product->price, 0, ',', '.') : 'Harga tidak dicantumkan' }}{{ $product->price && $product->price_unit ? ' / '.$product->price_unit : '' }}</strong><span class="verified-badge">✓ Terverifikasi</span></div>
                            <div class="seller-line"><span class="seller-avatar">{{ mb_substr($product->store_name ?: 'Toko TEFA', 0, 1) }}</span>{{ $product->store_name ?: 'Toko TEFA' }}</div>
                        </div>
                    </a>
                @endforeach
            </div>
            <div class="pagination-wrap">{{ $products->links() }}</div>
        @endif
    </section>

    <section class="seller-cta"><div><span class="eyebrow">PUNYA PRODUK TEFA?</span><h2>Jadikan karya Anda lebih dikenal.</h2><p>Ajukan lisensi pedagang untuk mulai menampilkan produk di Katalog TEFA.</p></div><a class="button button-light" href="{{ auth()->guest() ? route('register') : (auth()->user()->isVerifiedSeller() || auth()->user()->isAdmin() ? route('dashboard') : route('licenses.index')) }}">Mulai berjualan <span>→</span></a></section>
@endsection
