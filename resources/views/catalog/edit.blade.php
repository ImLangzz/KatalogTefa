@extends('layouts.app')

@section('title', 'Edit katalog')

@section('content')
    <section class="dashboard-shell">
        <div class="dashboard-banner">
            <div>
                <span class="eyebrow">KELOLA KATALOG</span>
                <h1>Edit katalog produk</h1>
                <p>Perbaiki informasi produk Anda. Perubahan langsung tersimpan dan akan tampil jika katalog sedang aktif.</p>
            </div>
            <a class="button button-outline" href="{{ route('dashboard') }}#katalog-saya">← Kembali ke katalog saya</a>
        </div>

        <section class="panel-card">
            <div class="section-heading compact">
                <div>
                    <span class="eyebrow">INFORMASI PRODUK</span>
                    <h2>{{ $product->name }}</h2>
                    <p>Periksa kembali penulisan sebelum menyimpan perubahan.</p>
                </div>
            </div>

            @if ($product->status === 'hidden')
                <div class="notice notice-warm"><strong>Katalog sedang disembunyikan.</strong> Anda dapat memperbaiki informasinya, tetapi produk tetap tidak tampil sampai admin menyetujui pemulihan.</div>
            @endif

            <form method="POST" action="{{ route('products.update', $product) }}" enctype="multipart/form-data" class="form-stack product-form">
                @csrf
                @method('PUT')
                <div class="form-grid">
                    <label>Nama toko
                        <input name="store_name" value="{{ old('store_name', $product->store_name) }}" required maxlength="120">
                    </label>
                    <label>Nama produk
                        <input name="name" value="{{ old('name', $product->name) }}" required maxlength="120">
                    </label>
                    <label>Kategori
                        <input name="category" value="{{ old('category', $product->category) }}" required maxlength="80" list="edit-category-suggestions">
                        <datalist id="edit-category-suggestions"><option>Makanan & Minuman</option><option>Kerajinan</option><option>Fashion & Tekstil</option><option>Jasa & Desain</option><option>Elektronik & Teknik</option><option>Pertanian</option><option>Lainnya</option></datalist>
                    </label>
                </div>

                <label>Deskripsi produk
                    <textarea name="description" rows="5" required maxlength="5000">{{ old('description', $product->description) }}</textarea>
                </label>

                <div class="form-grid">
                    <label>Harga <span class="optional">(opsional)</span>
                        <div class="input-prefix"><span>Rp</span><input name="price" type="number" min="0" step="100" value="{{ old('price', $product->price) }}" placeholder="Tidak wajib diisi"></div>
                    </label>
                    <label>Satuan harga <span class="optional">(opsional)</span>
                        <input name="price_unit" value="{{ old('price_unit', $product->price_unit) }}" maxlength="40" placeholder="Contoh: pcs, porsi, paket">
                    </label>
                </div>

                <label>Alamat atau tempat jualan
                    <input name="address" value="{{ old('address', $product->address) }}" data-location-address required maxlength="255">
                </label>
                <div class="location-action-row" data-location-picker>
                    <input name="latitude" data-location-latitude type="hidden" value="{{ old('latitude', $product->latitude) }}">
                    <input name="longitude" data-location-longitude type="hidden" value="{{ old('longitude', $product->longitude) }}">
                    <button class="button button-outline button-small" type="button" data-location-button>Gunakan lokasi terkini</button>
                    <span class="small-muted" data-location-status aria-live="polite">Lokasi GPS opsional.</span>
                </div>

                @if ($product->images)
                    <div>
                        <strong>Foto saat ini</strong>
                        <div class="image-preview">
                            @foreach ($product->images as $image)
                                <img src="{{ asset('storage/'.$image) }}" alt="Foto {{ $product->name }}">
                            @endforeach
                        </div>
                    </div>
                @endif
                <label>Foto baru <span class="optional">(opsional)</span>
                    <input class="file-input" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple>
                    <small>Kosongkan untuk mempertahankan foto saat ini. Jika memilih foto baru, foto saat ini akan diganti. Maksimal 8 foto, 5 MB per foto.</small>
                </label>
                <div class="image-preview" data-image-preview></div>

                <button class="button button-full" type="submit">Simpan perubahan katalog</button>
            </form>
        </section>
    </section>
@endsection
