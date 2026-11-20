@extends('layouts.admin')

@section('title', 'Produk')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="brand-font text-brand mb-0">Data Produk</h3>
    <a href="{{ route('admin.products.create') }}" class="btn btn-brand">+ Tambah Produk</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr><th>Foto</th><th>Nama</th><th>Kategori</th><th>Harga</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
            @forelse ($products as $p)
                <tr>
                    <td>
                        @if ($p->image_url)
                            <img src="{{ $p->image_url }}" class="thumb" alt="{{ $p->name }}">
                        @else
                            <div class="thumb-ph"><i class="bi bi-cup-hot-fill"></i></div>
                        @endif
                    </td>
                    <td>{{ $p->name }}</td>
                    <td>{{ $p->category->name }}</td>
                    <td>Rp {{ number_format($p->price, 0, ',', '.') }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('products.show', $p) }}" target="_blank" class="btn btn-sm btn-outline-secondary">Lihat</a>
                        <a href="{{ route('admin.products.edit', $p) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                        <form method="POST" action="{{ route('admin.products.destroy', $p) }}" class="d-inline" onsubmit="return confirm('Hapus produk ini?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada produk.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $products->links() }}</div>
@endsection
