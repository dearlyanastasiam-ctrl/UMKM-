@extends('layouts.app')

@section('title', 'Login Admin - '.config('umkm.name'))

@section('content')
<div class="py-5" style="background:linear-gradient(135deg,#f3e5d0,#fffaf4);min-height:70vh">
    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="card border-0 shadow-lg rounded-4">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-4">
                            <img src="{{ asset('images/logo.svg') }}" alt="Logo" style="height:76px">
                            <h4 class="brand-font text-brand mt-2 mb-0">Login Admin</h4>
                            <small class="text-muted">{{ config('umkm.short') }}</small>
                        </div>
                        <form method="POST" action="{{ route('login') }}" novalidate>
                            @csrf
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" autofocus>
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Kata sandi</label>
                                <input type="password" name="password" class="form-control @error('password') is-invalid @enderror">
                                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                                <label class="form-check-label" for="remember">Ingat saya</label>
                            </div>
                            <button class="btn btn-brand w-100 rounded-pill py-2">Masuk</button>
                        </form>

                        <div class="alert alert-light border small mt-3 mb-0">
                            <strong>Akun demo:</strong><br>
                            Email: admin@mekarkopi.test<br>
                            Kata sandi: password
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection