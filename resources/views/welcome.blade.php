<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#e9ede7">
        <title>Koleksi — Ruang Baca</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <div class="page-shell">
            <main id="koleksi" class="collection-main">
                <section class="intro" aria-labelledby="page-title">
                    <h1 id="page-title">Koleksi</h1>
                    <p class="reading-note">{{ $finishedCount }} buku selesai dibaca</p>
                </section>

                <section class="collection-tools" aria-label="Cari dan filter koleksi">
                    <label class="search-box">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="10.8" cy="10.8" r="6.8"></circle>
                            <path d="m16 16 4.5 4.5"></path>
                        </svg>
                        <input id="collection-search" type="search" aria-label="Cari buku atau genre" placeholder="Cari koleksi..." autocomplete="off">
                    </label>
                    <button class="filter-toggle" id="filter-toggle" type="button" aria-expanded="false" aria-controls="filter-panel">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M4 7h9m4 0h3M4 17h3m4 0h9M13 4v6M7 14v6"></path>
                        </svg>
                        <span class="sr-only">Filter genre</span>
                    </button>
                    <div class="filter-panel" id="filter-panel" hidden>
                        <label for="genre-filter">Tampilkan genre</label>
                        <select id="genre-filter">
                            <option value="all">Semua koleksi</option>
                            @foreach ($genres as $genre)
                                <option value="{{ $genre['slug'] }}">{{ $genre['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </section>

                <div class="collection-caption">
                    <span id="results-label"><span id="results-category">Semua koleksi</span> <span class="caption-dot">·</span> <span id="visible-count">{{ $genres->count() }} genre</span></span>
                    <span class="expand-hint">Ketuk untuk perbesar</span>
                </div>

                <section class="genre-list" aria-label="Daftar koleksi berdasarkan genre">
                    @foreach ($genres as $genre)
                        <article
                            class="genre-card genre-card-{{ $genre['slug'] }}"
                            data-genre="{{ $genre['slug'] }}"
                            data-search="{{ \Illuminate\Support\Str::lower($genre['name'].' '.$genre['description'].' '.implode(' ', array_column($genre['books'], 'title'))) }}"
                        >
                            <span class="genre-count">
                                <svg viewBox="0 0 20 20" aria-hidden="true">
                                    <path d="M3.3 4.5c2.6-.6 4.8-.2 6.7 1.2v10.2c-1.9-1.4-4.1-1.8-6.7-1.2V4.5Zm13.4 0c-2.6-.6-4.8-.2-6.7 1.2v10.2c1.9-1.4 4.1-1.8 6.7-1.2V4.5Z"></path>
                                </svg>
                                {{ $genre['count'] }}
                            </span>
                            <div class="genre-copy">
                                <h2>{{ $genre['name'] }}</h2>
                                <p>{{ $genre['description'] }}</p>
                            </div>
                            <div class="book-rack-tools">
                                <span>Geser kanan/kiri · Ketuk buku</span>
                                <div class="book-rack-arrows">
                                    <button type="button" data-scroll="-1" aria-label="Geser buku ke kiri" aria-controls="books-{{ $genre['slug'] }}">‹</button>
                                    <button type="button" data-scroll="1" aria-label="Geser buku ke kanan" aria-controls="books-{{ $genre['slug'] }}">›</button>
                                </div>
                            </div>
                            <div class="book-stage" id="books-{{ $genre['slug'] }}" inert>
                                @foreach ($genre['books'] as $book)
                                    @php
                                        $middle = ($loop->count - 1) / 2;
                                        $position = $middle > 0 ? ($loop->index - $middle) / $middle : 0;
                                        $spread = min(116, $middle * 52);
                                        $layer = 1 + (int) ($middle - abs($loop->index - $middle));
                                    @endphp
                                    <button
                                        class="book-slot"
                                        style="--fan-position: {{ $position }}; --fan-spread: {{ $spread }}px; --fan-layer: {{ $layer }};"
                                        type="button"
                                        aria-haspopup="dialog"
                                        data-author="{{ $book['author'] }}"
                                        data-rating="{{ $book['rating'] ?? '' }}"
                                        data-review="{{ $book['review'] ?? '' }}"
                                        data-quote="{{ $book['quote'] ?? '' }}"
                                    >
                                        @if ($book['cover_url'])
                                            <span class="book-cover book-cover-image" aria-hidden="true">
                                                <img src="{{ $book['cover_url'] }}" alt="" loading="lazy">
                                            </span>
                                        @else
                                            <span class="book-cover book-cover-text" aria-hidden="true">
                                                <span class="book-title">{{ $book['title'] }}</span>
                                                <span class="book-author">{{ $book['author'] }}</span>
                                            </span>
                                        @endif
                                        <span class="book-caption">{{ $book['title'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                            <button class="card-toggle" type="button" aria-expanded="false" aria-controls="books-{{ $genre['slug'] }}" aria-label="Buka koleksi {{ $genre['name'] }}, {{ $genre['count'] }} buku">
                                <span class="card-open-indicator" aria-hidden="true">
                                    <svg viewBox="0 0 20 20"><path d="m5 8 5 5 5-5"></path></svg>
                                </span>
                            </button>
                        </article>
                    @endforeach
                    <p class="empty-state" id="empty-state" @if ($genres->isNotEmpty()) hidden @endif>{{ $genres->isEmpty() ? 'Belum ada buku yang selesai dibaca.' : 'Tidak ada buku atau genre yang cocok. Coba kata kunci lain.' }}</p>
                </section>
            </main>
        </div>

        <dialog class="book-dialog" id="book-dialog" aria-labelledby="dialog-book-title">
            <div class="book-dialog-panel">
                <div class="book-dialog-top">
                    <span class="book-dialog-genre" id="dialog-book-genre">
                        <svg viewBox="0 0 20 20" aria-hidden="true">
                            <path d="M3 4.5c2.5-.6 5-.2 7 1.3 2-1.5 4.5-1.9 7-1.3v10c-2.5-.6-5-.2-7 1.3-2-1.5-4.5-1.9-7-1.3zM10 5.8v10"></path>
                        </svg>
                        <span></span>
                    </span>
                    <form method="dialog">
                        <button class="book-dialog-close" aria-label="Tutup detail buku" autofocus>
                            <svg viewBox="0 0 20 20" aria-hidden="true"><path d="m5 5 10 10M15 5 5 15"></path></svg>
                        </button>
                    </form>
                </div>

                <div class="book-dialog-book">
                    <div class="book-dialog-cover" id="dialog-book-cover"></div>
                    <div>
                        <h2 id="dialog-book-title"></h2>
                        <p id="dialog-book-author"></p>
                        <div class="book-dialog-meta">
                            <span id="dialog-book-rating" class="book-dialog-rating" hidden></span>
                        </div>
                    </div>
                </div>

                <section class="book-dialog-notes" aria-labelledby="dialog-notes-title">
                    <h3 id="dialog-notes-title">Review &amp; Catatan Pribadi</h3>
                    <p id="dialog-book-review"></p>
                </section>

                <section class="book-dialog-quote" id="dialog-quote-section" aria-labelledby="dialog-quote-title" hidden>
                    <h3 id="dialog-quote-title">Kutipan Favorit</h3>
                    <blockquote id="dialog-book-quote"></blockquote>
                </section>

                <form method="dialog">
                    <button class="book-dialog-done">Tutup review</button>
                </form>
            </div>
        </dialog>
    </body>
</html>
