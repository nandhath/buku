@extends('admin.layout')
@section('title', $book ? 'Edit Buku' : 'Tambah Buku')
@section('content')
    <a class="admin-back" href="{{ route('admin.index') }}">← Kelola Koleksi</a>
    <section class="admin-glass admin-editor">
        <h1>{{ $book ? 'Edit Buku' : 'Tambah Buku' }}</h1>
        @include('admin.messages')
        <form class="admin-fields" method="post" enctype="multipart/form-data" action="{{ $book ? route('admin.books.update', $book) : route('admin.books.store') }}">
            @csrf
            @if ($book)
                @method('PUT')
            @endif
            <label>Judul
                <input name="title" value="{{ old('title', $book?->title) }}" maxlength="180" required>
            </label>
            <label>Penulis
                <input name="author" value="{{ old('author', $book?->author) }}" maxlength="120" required>
            </label>
            <fieldset>
                <legend>Genre</legend>
                <div class="admin-choices">
                    @forelse ($genres as $genre)
                        <label><input type="checkbox" name="genres[]" value="{{ $genre->id }}" @checked(in_array($genre->id, (array) old('genres', $selectedGenres)))> {{ $genre->name }}</label>
                    @empty
                        <a href="{{ route('admin.genres.create') }}">Buat genre terlebih dahulu</a>
                    @endforelse
                </div>
            </fieldset>
            @if ($book?->coverUrl())
                <img class="admin-thumb" src="{{ $book->coverUrl() }}" alt="Sampul saat ini" width="50" height="72">
            @endif
            <label>Sampul buku (opsional)
                <input type="file" name="cover" accept="image/jpeg,image/png,image/webp">
                <small>JPG, PNG, atau WebP, maksimal 4 MB.</small>
            </label>
            <label>Rating (opsional)
                <input type="number" name="rating" value="{{ old('rating', $book?->rating) }}" min="0" max="5" step="0.1" placeholder="0–5">
            </label>
            <div class="admin-choices">
                <label>
                    <input type="hidden" name="published" value="0">
                    <input type="checkbox" name="published" value="1" @checked(old('published', ! $book || $book->finished_at))>
                    Tampilkan di koleksi
                </label>
            </div>
            <label>Review &amp; catatan pribadi (opsional)
                <textarea name="review" rows="4" maxlength="10000">{{ old('review', $book?->review) }}</textarea>
            </label>
            <label>Kutipan favorit (opsional)
                <textarea name="favorite_quote" rows="3" maxlength="2000">{{ old('favorite_quote', $book?->favorite_quote) }}</textarea>
            </label>
            <button type="submit" class="admin-primary">Simpan buku</button>
        </form>
    </section>
@endsection
