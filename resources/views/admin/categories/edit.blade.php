@extends('layouts.admin')

@section('title', 'Ubah Kategori')

@section('content')
<h3 class="brand-font text-brand mb-3">Ubah Kategori</h3>
<div class="card border-0 shadow-sm" style="max-width:560px"><div class="card-body">
    <form method="POST" action="{{ route('admin.categories.update', $category) }}" novalidate>
        @csrf @method('PUT')
        <div class="mb-3">
            <label class="form-label">Nama</label>
            <input type="text" name="name" value="{{ old('name', $category->name) }}" class="form-control @error('name') is-invalid @enderror">
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label">Deskripsi</label>
            <input type="text" name="description" value="{{ old('description', $category->description) }}" class="form-control @error('description') is-invalid @enderror">
            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-brand">Simpan</button>
            <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div></div>
@endsection
