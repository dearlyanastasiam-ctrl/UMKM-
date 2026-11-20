@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
<h3 class="brand-font text-brand mb-1">Halo, {{ auth()->user()->name }} 👋</h3>
<p class="text-muted">Ringkasan data {{ config('umkm.name') }}.</p>

<div class="row g-3 mb-4">
    @foreach ([
        ['Produk', $stats['products'], 'bi-box-seam'],
        ['Kategori', $stats['categories'], 'bi-tags'],
        ['Testimoni', $stats['testimonials'], 'bi-chat-heart'],
        ['Produk berfoto', $stats['with_photo'].' / '.$stats['products'], 'bi-image'],
    ] as [$label, $value, $icon])
        <div class="col-6 col-lg-3">
            <div class="card stat-card"><div class="card-body d-flex align-items-center gap-3">
                <div class="icon-circle mb-0"><i class="bi {{ $icon }}"></i></div>
                <div><div class="fs-4 fw-semibold lh-1">{{ $value }}</div><small class="text-muted">{{ $label }}</small></div>
            </div></div>
        </div>
    @endforeach
</div>

<div class="d-flex flex-wrap gap-2 mb-4">
    <a href="{{ route('admin.products.create') }}" class="btn btn-brand rounded-pill px-4"><i class="bi bi-plus-lg"></i> Tambah Produk</a>
    <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-brand rounded-pill px-4"><i class="bi bi-tags"></i> Kelola Kategori</a>
</div>

<div class="card">
    <div class="card-header bg-white fw-semibold">Produk Terbaru</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <tbody>
            @forelse ($latest as $p)
                <tr>
                    <td style="width:72px">
                        @if ($p->image_url)<img src="{{ $p->image_url }}" class="thumb" alt="{{ $p->name }}">@else<div class="thumb-ph"><i class="bi bi-cup-hot-fill"></i></div>@endif
                    </td>
                    <td>{{ $p->name }}<div class="small text-muted">{{ $p->category->name }}</div></td>
                    <td class="text-end">Rp {{ number_format($p->price, 0, ',', '.') }}</td>
                    <td class="text-end"><a href="{{ route('admin.products.edit', $p) }}" class="btn btn-sm btn-outline-primary">Ubah</a></td>
                </tr>
            @empty
                <tr><td class="text-center text-muted py-4">Belum ada produk.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
