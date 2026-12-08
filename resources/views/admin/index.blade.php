@extends('admin.layout')
@section('title', 'Kelola Koleksi')
@section('content')
    <header class="admin-heading">
        <div>
            <span class="admin-chip">● Mode Admin</span>
            <h1>Kelola Koleksi</h1>
        </div>
        <a class="admin-primary" href="{{ route('admin.books.create') }}">＋ Tambah buku</a>
    </header>

    <dl class="admin-stats admin-glass">
        <div><dt>Total buku</dt><dd>{{ $totalBooks }}</dd></div>
        <div><dt>Genre aktif</dt><dd>{{ $genres->count() }}</dd></div>
        <div><dt>Review terbit</dt><dd>{{ $totalReviews }}</dd></div>
    </dl>

    <nav class="admin-tabs admin-glass" aria-label="Kelola koleksi">
        <a href="{{ route('admin.index') }}" @if ($tab === 'books') aria-current="page" @endif>Daftar Buku</a>
        <a href="{{ route('admin.index', ['tab' => 'genres']) }}" @if ($tab === 'genres') aria-current="page" @endif>Kelola Genre</a>
    </nav>

    @include('admin.messages')

    @if ($tab === 'books')
        <form class="admin-search" action="{{ route('admin.index') }}">
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari judul atau penulis..." aria-label="Cari judul atau penulis">
            @if ($selectedGenre !== '')
                <input type="hidden" name="genre" value="{{ $selectedGenre }}">
            @endif
            <button class="admin-secondary" type="submit">Cari</button>
        </form>

        <nav class="admin-filters" aria-label="Filter genre">
            <a href="{{ route('admin.index', ['q' => $search]) }}" @if ($selectedGenre === '') aria-current="true" @endif>Semua</a>
            @foreach ($genres as $genre)
                <a href="{{ route('admin.index', ['genre' => $genre->slug, 'q' => $search]) }}" @if ($selectedGenre === $genre->slug) aria-current="true" @endif>{{ $genre->name }}</a>
            @endforeach
        </nav>

        <div class="admin-list">
            @forelse ($books as $book)
                <article class="admin-row admin-glass">
                    @if ($cover = $book->coverUrl())
                        <img class="admin-thumb" src="{{ $cover }}" alt="" width="50" height="72" loading="lazy">
                    @else
                        <span class="admin-thumb admin-thumb-empty" aria-hidden="true">{{ \Illuminate\Support\Str::substr($book->title, 0, 1) }}</span>
                    @endif

                    <div class="admin-row-copy">
                        <div class="admin-book-meta">
                            @foreach ($book->genres as $genre)
                                <span class="admin-chip">{{ $genre->name }}</span>
                            @endforeach
                            @if ($book->rating !== null)
                                <span>{{ number_format($book->rating, 1) }}</span>
                            @endif
                        </div>
                        <h2>{{ $book->title }}</h2>
                        <p>{{ $book->author }} · {{ $book->finished_at ? 'Tampil di Koleksi' : 'Draft' }}</p>
                    </div>

                    <div class="admin-row-actions">
                        <a class="admin-icon" href="{{ route('admin.books.edit', $book) }}" aria-label="Edit {{ $book->title }}">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m4 20 4-.8L20 7l-3-3L5 16zM14.5 6.5l3 3"/></svg>
                        </a>
                        <details class="admin-delete">
                            <summary class="admin-icon" aria-label="Hapus {{ $book->title }}">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16m-2 0-1 13H7L6 7m3 0V4h6v3m-5 4v5m4-5v5"/></svg>
                            </summary>
                            <form method="post" action="{{ route('admin.books.destroy', $book) }}">
                                @csrf
                                @method('DELETE')
                                <button class="admin-danger" type="submit">Hapus buku ini</button>
                            </form>
                        </details>
                    </div>
                </article>
            @empty
                <div class="admin-empty admin-glass">
                    @if ($search !== '' || $selectedGenre !== '')
                        <p>Tidak ada buku yang cocok dengan pencarian atau filter.</p>
                    @else
                        <p>Belum ada buku di database.</p>
                        <a href="{{ route('admin.books.create') }}">Tambahkan buku pertama</a>
                    @endif
                </div>
            @endforelse
        </div>
    @else
        <div class="admin-genre-heading">
            <h2>Daftar genre</h2>
            <a class="admin-primary" href="{{ route('admin.genres.create') }}">＋ Tambah genre</a>
        </div>
        <div class="admin-list">
            @forelse ($genres as $genre)
                <article class="admin-row admin-glass">
                    <div class="admin-row-copy">
                        <h2>{{ $genre->name }}</h2>
                        <p>{{ $genre->books_count }} buku</p>
                        @if ($genre->description)
                            <p>{{ $genre->description }}</p>
                        @endif
                    </div>
                    <a class="admin-secondary" href="{{ route('admin.genres.edit', $genre) }}">Edit</a>
                </article>
            @empty
                <p class="admin-empty admin-glass">Belum ada genre.</p>
            @endforelse
        </div>
    @endif

    <footer class="admin-footer">
        <a href="{{ route('collection') }}">Lihat koleksi publik</a>
        <form method="post" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit">Keluar</button>
        </form>
    </footer>
@endsection
