<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Genre;
use Closure;
use Illuminate\Support\Facades\Storage;

class CollectionController extends Controller
{
    public function index()
    {
        return view('welcome', $this->viewData());
    }

    public function viewData(?Closure $coverUrl = null): array
    {
        $coverUrl ??= fn (Book $book) => $book->coverUrl();

        $genres = Genre::whereHas('books', fn ($query) => $query->whereNotNull('finished_at'))
            ->with(['books' => fn ($query) => $query->whereNotNull('finished_at')->latest('finished_at')->orderByDesc('books.id')])
            ->orderBy('id')
            ->get()
            ->map(fn (Genre $genre) => [
                'name' => $genre->name,
                'slug' => $genre->slug,
                'description' => $genre->description,
                'count' => $genre->books->count(),
                'books' => $genre->books->map(fn (Book $book) => [
                    'title' => $book->title,
                    'author' => $book->author,
                    'cover_url' => $coverUrl($book),
                    'rating' => $book->rating,
                    'review' => $book->review,
                    'quote' => $book->favorite_quote,
                ])->all(),
            ]);

        return [
            'genres' => $genres,
            'finishedCount' => Book::whereNotNull('finished_at')->count(),
        ];
    }

    public function cover(Book $book)
    {
        abort_unless($book->finished_at || request()->user()?->role === 'admin', 404);
        $path = $book->localCoverPath();
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}
