@extends('admin.layout')
@section('title', $genre ? 'Edit Genre' : 'Tambah Genre')
@section('content')
    <a class="admin-back" href="{{ route('admin.index', ['tab' => 'genres']) }}">← Kelola Genre</a>
    <section class="admin-glass admin-editor">
        <h1>{{ $genre ? 'Edit Genre' : 'Tambah Genre' }}</h1>
        @include('admin.messages')
        <form class="admin-fields" method="post" action="{{ $genre ? route('admin.genres.update', $genre) : route('admin.genres.store') }}">
            @csrf
            @if ($genre)
                @method('PUT')
            @endif
            <label>Nama genre
                <input name="name" value="{{ old('name', $genre?->name) }}" maxlength="100" required>
            </label>
            <label>Deskripsi (opsional)
                <textarea name="description" rows="4" maxlength="500">{{ old('description', $genre?->description) }}</textarea>
            </label>
            <button type="submit" class="admin-primary">Simpan genre</button>
        </form>
    </section>
@endsection
