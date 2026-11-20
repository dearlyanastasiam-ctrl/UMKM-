@extends('layouts.admin')

@section('title', $product ? 'Ubah Produk' : 'Tambah Produk')

@section('content')
<h3 class="brand-font text-brand mb-3">{{ $product ? 'Ubah Produk' : 'Tambah Produk' }}</h3>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data" novalidate
              action="{{ $product ? route('admin.products.update', $product) : route('admin.products.store') }}">
            @csrf
            @if ($product) @method('PUT') @endif

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Kategori</label>
                    <select name="category_id" class="form-select @error('category_id') is-invalid @enderror">
                        <option value="">-- Pilih kategori --</option>
                        @foreach ($categories as $c)
                            <option value="{{ $c->id }}" @selected(old('category_id', $product->category_id ?? '') == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label">Harga (Rp)</label>
                    <input type="number" name="price" value="{{ old('price', $product->price ?? '') }}" class="form-control @error('price') is-invalid @enderror">
                    @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-12">
                    <label class="form-label">Nama produk</label>
                    <input type="text" name="name" value="{{ old('name', $product->name ?? '') }}" class="form-control @error('name') is-invalid @enderror">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-12">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="description" rows="4" class="form-control @error('description') is-invalid @enderror">{{ old('description', $product->description ?? '') }}</textarea>
                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-12">
                    <label class="form-label">Foto produk (jpg, png, webp; maks. 2 MB)</label>
                    @if ($product && $product->image_url)
                        <div class="mb-2"><img src="{{ $product->image_url }}" alt="Foto saat ini" style="height:100px" class="rounded border"></div>
                    @endif
                    <img id="preview" class="d-none rounded border mb-2" style="height:100px" alt="Pratinjau foto baru">
                    <input type="file" name="image" accept="image/*" class="form-control @error('image') is-invalid @enderror">
                    @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if ($product)<div class="form-text">Kosongkan jika tidak ingin mengganti foto.</div>@endif
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-brand">Simpan</button>
                <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelector('input[name=image]').addEventListener('change', function (e) {
        const file = e.target.files[0];
        if (!file) return;
        const img = document.getElementById('preview');
        img.src = URL.createObjectURL(file);
        img.classList.remove('d-none');
    });
</script>
@endpush
