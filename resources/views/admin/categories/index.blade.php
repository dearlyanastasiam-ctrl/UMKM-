@extends('layouts.admin')

@section('title', 'Kategori')

@section('content')
<h3 class="brand-font text-brand mb-3">Data Kategori</h3>

<div class="row g-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm"><div class="card-body">
            <h5>Tambah Kategori</h5>
            <form method="POST" action="{{ route('admin.categories.store') }}" novalidate>
                @csrf
                <div class="mb-3">
                    <label class="form-label">Nama</label>
                    <input type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">Deskripsi</label>
                    <input type="text" name="description" value="{{ old('description') }}" class="form-control @error('description') is-invalid @enderror">
                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <button class="btn btn-brand w-100">Simpan</button>
            </form>
        </div></div>
    </div>

    <div class="col-md-8">
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th>Nama</th><th>Produk</th><th class="text-end">Aksi</th></tr></thead>
                    <tbody>
                    @forelse ($categories as $c)
                        <tr>
                            <td>{{ $c->name }}<div class="small text-muted">{{ $c->description }}</div></td>
                            <td>{{ $c->products_count }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.categories.edit', $c) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                                <form method="POST" action="{{ route('admin.categories.destroy', $c) }}" class="d-inline" onsubmit="return confirm('Hapus kategori ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-4">Belum ada kategori.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
