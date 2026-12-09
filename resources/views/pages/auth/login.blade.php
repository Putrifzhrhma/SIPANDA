@extends('layouts.app')

@section('title', 'Login Administrator — SIPANDA Lampung')
@section('page_title', 'Portal Administrator')

@section('content')
<div class="page-container">
    <div class="mvc-auth-container">
        <div class="panel-card mvc-auth-card">
            <div class="mvc-auth-head">
                <div class="mvc-auth-icon">
                    <i data-lucide="shield-check"></i>
                </div>
                <div>
                    <h2>Masuk Administrator SIPANDA</h2>
                    <p class="muted-text">Gunakan akun admin untuk mengelola data periode, impor CSV/GeoJSON, fasilitas, dan model skoring P4.</p>
                </div>
            </div>

            <form action="{{ route('login.submit') }}" method="POST" class="mvc-form-stack">
                @csrf

                <div class="form-group">
                    <label for="username">Username</label>
                    <input
                        id="username"
                        name="username"
                        type="text"
                        class="form-input"
                        value="{{ old('username') }}"
                        placeholder="Masukkan username (mis. admin)"
                        required
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label for="password">Kata Sandi</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        class="form-input"
                        placeholder="Masukkan kata sandi"
                        required
                    >
                </div>

                <div class="mvc-form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i data-lucide="log-in"></i>
                        <span>Masuk ke Panel Admin</span>
                    </button>
                    <a href="/dashboard" class="btn btn-secondary">Kembali ke Dashboard</a>
                </div>
            </form>

            <div class="mvc-auth-note">
                <strong>Catatan Peran:</strong>
                <ul>
                    <li><code>admin</code> — Akses penuh pengelolaan data &amp; penetapan model metode P4.</li>
                    <li><code>admin_data</code> — Akses impor CSV/GeoJSON, input periode, fasilitas, &amp; sumber data.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
