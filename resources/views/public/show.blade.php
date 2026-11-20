@extends('layouts.app')

@section('title', $product->name.' - '.config('umkm.name'))

@section('content')
<header class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
                <li class="breadcrumb-item"><a class="text-white-50" href="{{ route('home') }}">Beranda</a></li>
                <li class="breadcrumb-item"><a class="text-white-50" href="{{ route('products.index') }}">Produk</a></li>
                <li class="breadcrumb-item active text-white">{{ $product->name }}</li>
            </ol>
        </nav>
        <h1 class="h2">{{ $product->name }}</h1>
    </div>
</header>

<div class="container py-5">
    <div class="row g-5">
        <div class="col-md-6">
            <div class="rounded-4 overflow-hidden shadow" style="aspect-ratio:1/1;background:var(--brand-soft)">
                @if ($product->image_url)
                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-100 h-100" style="object-fit:cover">
                @else
                    <div class="img-placeholder" style="font-size:6rem;height:100%"><i class="bi bi-cup-hot-fill"></i></div>
                @endif
            </div>
        </div>
        <div class="col-md-6">
            <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="chip">{{ $product->category->name }}</a>
            <h2 class="brand-font fw-bold">{{ $product->name }}</h2>
            <div class="display-6 price mb-3">Rp {{ number_format($product->price, 0, ',', '.') }}</div>
            <p class="text-muted">{{ $product->description }}</p>

            <ul class="list-unstyled small my-4">
                <li class="mb-1"><i class="bi bi-check-circle-fill text-success"></i> Kualitas terjaga dan higienis</li>
                <li class="mb-1"><i class="bi bi-check-circle-fill text-success"></i> Pemesanan mudah lewat WhatsApp</li>
                <li><i class="bi bi-check-circle-fill text-success"></i> Produk UMKM lokal</li>
            </ul>

            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-brand btn-lg rounded-pill px-4"
                   href="https://wa.me/{{ config('umkm.phone') }}?text={{ urlencode('Halo, saya ingin memesan '.$product->name) }}"
                   target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> Pesan via WhatsApp</a>
                <a href="{{ route('products.index') }}" class="btn btn-outline-secondary btn-lg rounded-pill px-4">Kembali</a>
            </div>
        </div>
    </div>

    <h3 class="section-title mt-5">Testimoni</h3>
    <div class="row g-3">
        @forelse ($product->testimonials as $t)
            <div class="col-md-6">
                <div class="testi">
                    <div class="text-warning mb-1">
                        @for ($i = 1; $i <= 5; $i++)<i class="bi {{ $i <= $t->rating ? 'bi-star-fill' : 'bi-star' }}"></i>@endfor
                    </div>
                    <p class="mb-2">“{{ $t->message }}”</p>
                    <div class="d-flex align-items-center gap-2"><div class="avatar">{{ strtoupper(substr($t->name, 0, 1)) }}</div><strong>{{ $t->name }}</strong></div>
                </div>
            </div>
        @empty
            <p class="text-muted">Belum ada testimoni untuk produk ini.</p>
        @endforelse
    </div>

    @if ($related->count())
        <h3 class="section-title mt-5">Produk Terkait</h3>
        <div class="row g-4">
            @foreach ($related as $product)
                <div class="col-12 col-sm-6 col-lg-4">@include('public._card')</div>
            @endforeach
        </div>
    @endif
</div>
@endsection
