@extends('admin.layout')
@section('title', 'Masuk Admin')
@section('main-class', 'admin-login')
@section('content')
    <section class="admin-glass login-card">
        <div class="login-mark">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="10" width="12" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4v2"/></svg>
        </div>
        <h1>Masuk Admin</h1>
        <p class="login-description">Kelola buku, genre, dan catatan review yang tampil di koleksi.</p>

        @include('admin.messages')

        <form class="admin-fields" method="post" action="{{ route('admin.authenticate') }}">
            @csrf
            <label>Email
                <input type="email" name="email" value="{{ old('email') }}" placeholder="admin@koleksibaca.id" autocomplete="username" required>
            </label>
            <label>Kata sandi
                <span class="admin-password">
                    <input id="admin-password" type="password" name="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
                    <button type="button" aria-label="Tampilkan kata sandi" aria-pressed="false" aria-controls="admin-password">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                    </button>
                </span>
            </label>
            <button class="admin-primary" type="submit">Masuk ke Mode Admin</button>
        </form>
    </section>
    <script>
        const password = document.querySelector('#admin-password');
        const visibility = document.querySelector('[aria-controls="admin-password"]');

        visibility.addEventListener('click', () => {
            const visible = password.type === 'password';
            password.type = visible ? 'text' : 'password';
            visibility.setAttribute('aria-pressed', String(visible));
            visibility.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    </script>
@endsection
