@extends('layouts.app')

@section('title', 'Kelola Pengguna & Usaha UMKM')
@section('page-title', 'Kelola Pengguna & UMKM')
@section('page-subtitle', 'Tambah akun admin atau pemilik usaha UMKM untuk berbagai jenis usaha')

@section('content')
<div class="umkm-card p-4 mb-4">
    <h2 class="h6 fw-bold mb-3" id="userFormTitle">Tambah Akun Pengguna</h2>
    <form method="POST" action="{{ route('users.store') }}" id="userForm" class="row g-3 align-items-end">
        @csrf
        <input type="hidden" name="_method" id="userMethod" value="POST">

        <div class="col-md-4">
            <label class="form-label small fw-semibold">Nama Lengkap</label>
            <input type="text" name="name" id="uName" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Email</label>
            <input type="email" name="email" id="uEmail" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Nama Usaha UMKM</label>
            <input type="text" name="business_name" id="uBusiness" class="form-control" placeholder="Misal: Warung Mie Ayam Sari">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Peran</label>
            <select name="role" id="uRole" class="form-select">
                <option value="owner">Pemilik UMKM</option>
                <option value="admin">Admin</option>
            </select>
        </div>
        <div class="col-md-5">
            <label class="form-label small fw-semibold">Kata Sandi <span id="pwHint" class="text-muted fw-normal"></span></label>
            <input type="password" name="password" id="uPassword" class="form-control" minlength="8">
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-umkm flex-grow-1" id="userSubmitBtn">Tambah Akun</button>
            <button type="button" class="btn btn-outline-secondary d-none" id="userCancelBtn">Batal</button>
        </div>
    </form>
</div>

<div class="umkm-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th class="ps-4">Nama</th>
                    <th>Email</th>
                    <th>Nama Usaha UMKM</th>
                    <th>Peran</th>
                    <th class="text-end">Transaksi</th>
                    <th class="text-end pe-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $u)
                    <tr>
                        <td class="ps-4 fw-semibold">{{ $u->name }}</td>
                        <td>{{ $u->email }}</td>
                        <td>{{ $u->business_name ?: '–' }}</td>
                        <td>
                            <span class="badge {{ $u->role === 'admin' ? 'bg-success text-white' : 'bg-green-soft' }}">
                                {{ $u->role === 'admin' ? 'Admin' : 'Pemilik UMKM' }}
                            </span>
                        </td>
                        <td class="text-end">{{ $u->transactions_count }}</td>
                        <td class="text-end pe-4 text-nowrap">
                            <button type="button" class="btn btn-outline-success btn-sm py-0 px-2 edit-user-btn"
                                    data-name="{{ $u->name }}"
                                    data-email="{{ $u->email }}"
                                    data-business="{{ $u->business_name ?? '' }}"
                                    data-role="{{ $u->role }}"
                                    data-url="{{ route('users.update', $u) }}">
                                Ubah
                            </button>
                            @if ($u->id !== auth()->id())
                                <form method="POST" action="{{ route('users.destroy', $u) }}" class="d-inline" data-confirm="Hapus akun {{ $u->name }}? Semua data transaksinya ikut terhapus.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('userForm');
    const methodInput = document.getElementById('userMethod');
    const title = document.getElementById('userFormTitle');
    const submitBtn = document.getElementById('userSubmitBtn');
    const cancelBtn = document.getElementById('userCancelBtn');
    const pwHint = document.getElementById('pwHint');
    const pwInput = document.getElementById('uPassword');
    const storeUrl = @json(route('users.store'));

    document.querySelectorAll('.edit-user-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            form.action = btn.dataset.url;
            methodInput.value = 'PUT';
            title.textContent = 'Ubah Akun: ' + btn.dataset.name;
            document.getElementById('uName').value = btn.dataset.name;
            document.getElementById('uEmail').value = btn.dataset.email;
            document.getElementById('uBusiness').value = btn.dataset.business;
            document.getElementById('uRole').value = btn.dataset.role;
            pwInput.value = '';
            pwInput.required = false;
            pwHint.textContent = '(kosongkan jika tidak diubah)';
            submitBtn.textContent = 'Perbarui Akun';
            cancelBtn.classList.remove('d-none');
        });
    });

    cancelBtn.addEventListener('click', function () {
        form.action = storeUrl;
        methodInput.value = 'POST';
        title.textContent = 'Tambah Akun Pengguna';
        form.reset();
        pwInput.required = true;
        pwHint.textContent = '';
        submitBtn.textContent = 'Tambah Akun';
        cancelBtn.classList.add('d-none');
    });
});
</script>
@endpush
