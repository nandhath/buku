<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Genre;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class AdminController extends Controller
{
    public function loginForm(Request $request)
    {
        if ($request->user()?->role === 'admin') {
            return redirect()->route('admin.index');
        }

        return view('admin.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:160'],
            'password' => ['required', 'string', 'max:128'],
        ]);

        $limiter = new \Illuminate\Cache\RateLimiter(Cache::store('file'));
        $key = 'admin-login:'.$request->ip();

        if ($limiter->tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Terlalu banyak percobaan. Coba lagi dalam satu menit.']);
        }

        if (! Auth::attempt($data + ['role' => 'admin'])) {
            $limiter->hit($key, 60);
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi admin tidak cocok.']);
        }

        $limiter->clear($key);
        $request->session()->regenerate();

        return redirect()->route('admin.index');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    public function index(Request $request)
    {
        $search = $request->string('q')->trim()->substr(0, 180)->toString();
        $genre = $request->string('genre')->toString();
        $books = Book::with('genres')
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->where('title', 'like', '%'.$search.'%')->orWhere('author', 'like', '%'.$search.'%')))
            ->when($genre !== '', fn ($query) => $query->whereHas('genres', fn ($genres) => $genres->where('slug', $genre)))
            ->latest('id')
            ->get();

        return view('admin.index', [
            'books' => $books,
            'genres' => Genre::withCount('books')->orderBy('id')->get(),
            'totalBooks' => Book::count(),
            'totalReviews' => Book::whereNotNull('finished_at')->whereNotNull('review')->count(),
            'tab' => $request->query('tab') === 'genres' ? 'genres' : 'books',
            'search' => $search,
            'selectedGenre' => $genre,
        ]);
    }

    public function bookForm(?Book $book = null)
    {
        return view('admin.book', [
            'book' => $book,
            'genres' => Genre::orderBy('name')->get(),
            'selectedGenres' => $book ? $book->genres()->pluck('genres.id')->all() : [],
        ]);
    }

    public function saveBook(Request $request, ?Book $book = null)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'author' => ['required', 'string', 'max:120'],
            'genres' => ['required', 'array', 'min:1'],
            'genres.*' => ['required', 'integer', 'distinct', 'exists:genres,id'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'rating' => ['nullable', 'numeric', 'between:0,5', 'decimal:0,1'],
            'published' => ['required', 'boolean'],
            'review' => ['nullable', 'string', 'max:10000'],
            'favorite_quote' => ['nullable', 'string', 'max:2000'],
        ]);

        $newCover = $request->file('cover')?->store('book-covers', 'local');

        if ($newCover === false) {
            throw ValidationException::withMessages(['cover' => 'Sampul gagal disimpan. Coba unggah lagi.']);
        }

        try {
            $oldCover = DB::transaction(function () use ($book, $data, $newCover, $request) {
                $record = $book ? Book::lockForUpdate()->findOrFail($book->id) : new Book;
                $previousCover = $record->localCoverPath();
                $record->fill(Arr::except($data, ['genres', 'published', 'cover']));

                if ($newCover) {
                    $record->cover_path = $newCover;
                }

                $record->finished_at = $request->boolean('published')
                    ? ($record->finished_at ?? now('Asia/Jakarta')->toDateString())
                    : null;
                $record->save();
                $record->genres()->sync($data['genres']);

                return $newCover ? $previousCover : null;
            });
        } catch (Throwable $error) {
            if ($newCover) {
                Storage::disk('local')->delete($newCover);
            }

            throw $error;
        }

        if ($oldCover) {
            Storage::disk('local')->delete($oldCover);
        }

        return redirect()->route('admin.index')->with('status', 'Buku berhasil disimpan.');
    }

    public function deleteBook(Book $book)
    {
        $cover = DB::transaction(function () use ($book) {
            $record = Book::lockForUpdate()->findOrFail($book->id);
            $record->delete();

            return $record->localCoverPath();
        });

        if ($cover) {
            Storage::disk('local')->delete($cover);
        }

        return redirect()->route('admin.index')->with('status', 'Buku dihapus.');
    }

    public function genreForm(?Genre $genre = null)
    {
        return view('admin.genre', ['genre' => $genre]);
    }

    public function saveGenre(Request $request, ?Genre $genre = null)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', $genre ? Rule::unique('genres')->ignore($genre) : Rule::unique('genres')],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $genre ??= new Genre;

        if (! $genre->exists) {
            $slug = Str::slug($data['name']) ?: 'genre';
            $uniqueSlug = $slug;

            for ($suffix = 2; Genre::where('slug', $uniqueSlug)->exists(); $suffix++) {
                $uniqueSlug = $slug.'-'.$suffix;
            }

            $genre->slug = $uniqueSlug;
        }

        $genre->fill($data)->save();

        return redirect()->route('admin.index', ['tab' => 'genres'])->with('status', 'Genre berhasil disimpan.');
    }
}
