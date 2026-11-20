@extends('layouts.app')

@section('title', 'Produk - '.config('umkm.name'))

@section('content')
<header class="page-header">
    <div class="container">
        <h1>Produk Kami</h1>
        <p class="mb-0 opacity-75">Pilih kopi dan perlengkapan favorit Anda.</p>
    </div>
</header>

<div class="container py-5">
    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-6">
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari produk...">
            </div>
        </div>
        <div class="col-md-3">
            <select name="category" class="form-select">
                <option value="">Semua kategori</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->slug }}" @selected(request('category') === $c->slug)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-brand flex-fill rounded-pill">Cari</button>
            <a href="{{ route('products.index') }}" class="btn btn-outline-secondary rounded-pill">Reset</a>
        </div>
    </form>

    <div class="mb-3">
        <a href="{{ route('products.index') }}" @class(['chip', 'active' => ! request('category')])>Semua</a>
        @foreach ($categories as $c)
            <a href="{{ route('products.index', ['category' => $c->slug]) }}" @class(['chip', 'active' => request('category') === $c->slug])>{{ $c->name }}</a>
        @endforeach
    </div>

    <p class="text-muted small">Menampilkan {{ $products->total() }} produk</p>

    <div class="row g-4">
        @forelse ($products as $product)
            <div class="col-12 col-sm-6 col-lg-4">@include('public._card')</div>
        @empty
            <div class="col-12"><div class="alert alert-light border text-center py-5"><i class="bi bi-emoji-frown fs-2 d-block"></i>Produk tidak ditemukan.</div></div>
        @endforelse
    </div>

    <div class="mt-4 d-flex justify-content-center">{{ $products->links() }}</div>
</div>
@endsection
