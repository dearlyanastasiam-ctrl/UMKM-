@extends('layouts.app')

@section('content')
@php $heroPhoto = file_exists(public_path('images/hero.jpg')); @endphp

<section class="hero py-5">
    <div class="container py-lg-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="hero-badge mb-3"><i class="bi bi-cup-hot-fill"></i> UMKM kopi lokal sejak {{ config('umkm.founded') }}</span>
                <h1 class="mt-3">{{ config('umkm.name') }}</h1>
                <p class="lead opacity-75 mt-3">{{ config('umkm.tagline') }}</p>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a href="{{ route('products.index') }}" class="btn btn-accent btn-lg rounded-pill px-4"><i class="bi bi-bag-heart"></i> Lihat Produk</a>
                    <a href="#tentang" class="btn btn-outline-light btn-lg rounded-pill px-4">Tentang Kami</a>
                </div>
                <div class="row g-3 mt-4 pt-2">
                    <div class="col-4"><div class="hero-stat"><strong>{{ $stats['products'] }}</strong><small class="opacity-75">Produk</small></div></div>
                    <div class="col-4"><div class="hero-stat"><strong>{{ $stats['categories'] }}</strong><small class="opacity-75">Kategori</small></div></div>
                    <div class="col-4"><div class="hero-stat"><strong>{{ $stats['testimonials'] }}</strong><small class="opacity-75">Testimoni</small></div></div>
                </div>
            </div>
            <div class="col-lg-5 text-center">
                @if ($heroPhoto)
                    <img src="{{ asset('images/hero.jpg') }}" alt="{{ config('umkm.name') }}" class="hero-photo">
                @else
                    <img src="{{ asset('images/logo.svg') }}" alt="Logo {{ config('umkm.name') }}" class="hero-logo">
                @endif
            </div>
        </div>
    </div>
</section>

<section id="tentang" class="section">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-6">
                <h2 class="section-title">Tentang Usaha Kami</h2>
                <p class="text-muted">{{ config('umkm.description') }}</p>
                <div class="p-3 rounded-4 section-soft">
                    <strong class="text-brand"><i class="bi bi-bullseye"></i> Visi</strong>
                    <p class="mb-0 mt-1">{{ config('umkm.vision') }}</p>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="row g-3">
                    <div class="col-6"><div class="feature"><div class="icon-circle"><i class="bi bi-tree"></i></div><h6>Biji Pilihan</h6><p class="small text-muted mb-0">Langsung dari petani kopi lokal.</p></div></div>
                    <div class="col-6"><div class="feature"><div class="icon-circle"><i class="bi bi-fire"></i></div><h6>Sangrai Segar</h6><p class="small text-muted mb-0">Disangrai sesuai pesanan.</p></div></div>
                    <div class="col-6"><div class="feature"><div class="icon-circle"><i class="bi bi-shield-check"></i></div><h6>Higienis</h6><p class="small text-muted mb-0">Dikemas rapi dan terjaga mutunya.</p></div></div>
                    <div class="col-6"><div class="feature"><div class="icon-circle"><i class="bi bi-whatsapp"></i></div><h6>Pesan Mudah</h6><p class="small text-muted mb-0">Cukup lewat WhatsApp.</p></div></div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section section-soft">
    <div class="container">
        <h2 class="section-title">Kategori Produk</h2>
        @php $icons = ['bi-bag-heart', 'bi-cup-hot', 'bi-box-seam', 'bi-star']; @endphp
        <div class="row g-4">
            @foreach ($categories as $category)
                <div class="col-md-4">
                    <a href="{{ route('products.index', ['category' => $category->slug]) }}" class="category-card">
                        <div class="icon-circle"><i class="bi {{ $icons[$loop->index % count($icons)] }}"></i></div>
                        <h5 class="brand-font text-brand">{{ $category->name }}</h5>
                        <p class="text-muted small">{{ $category->description }}</p>
                        <span class="badge bg-brand rounded-pill">{{ $category->products_count }} produk</span>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-2">
            <h2 class="section-title">Produk Terbaru</h2>
            <a href="{{ route('products.index') }}" class="btn btn-outline-brand rounded-pill mb-4">Semua Produk <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-4">
            @forelse ($featured as $product)
                <div class="col-12 col-sm-6 col-lg-4">@include('public._card')</div>
            @empty
                <p class="text-muted">Belum ada produk.</p>
            @endforelse
        </div>
    </div>
</section>

@if ($testimonials->count())
<section class="section section-soft">
    <div class="container">
        <h2 class="section-title">Kata Pelanggan</h2>
        <div class="row g-4">
            @foreach ($testimonials as $t)
                <div class="col-md-4">
                    <div class="testi">
                        <div class="text-warning mb-2">
                            @for ($i = 1; $i <= 5; $i++)<i class="bi {{ $i <= $t->rating ? 'bi-star-fill' : 'bi-star' }}"></i>@endfor
                        </div>
                        <p>“{{ $t->message }}”</p>
                        <div class="d-flex align-items-center gap-2">
                            <div class="avatar">{{ strtoupper(substr($t->name, 0, 1)) }}</div>
                            <div><strong class="d-block lh-1">{{ $t->name }}</strong><small class="text-muted">{{ $t->product->name }}</small></div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="section">
    <div class="container">
        <div class="cta d-md-flex align-items-center justify-content-between gap-3 text-center text-md-start">
            <div>
                <h3 class="mb-1">Tertarik mencoba kopi kami?</h3>
                <p class="mb-3 mb-md-0 opacity-75">Pesan langsung lewat WhatsApp, kami layani dengan ramah.</p>
            </div>
            <a href="https://wa.me/{{ config('umkm.phone') }}?text={{ urlencode('Halo, saya ingin memesan produk '.config('umkm.short')) }}" target="_blank" rel="noopener" class="btn btn-light btn-lg rounded-pill px-4"><i class="bi bi-whatsapp"></i> Chat Sekarang</a>
        </div>
    </div>
</section>
@endsection
