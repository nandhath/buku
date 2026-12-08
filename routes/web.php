<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CollectionController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/', [CollectionController::class, 'index'])->name('collection');
Route::get('/sampul/{book}', [CollectionController::class, 'cover'])->name('books.cover');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminController::class, 'loginForm'])->name('login');
    Route::post('/login', [AdminController::class, 'login'])->name('authenticate');

    Route::middleware(EnsureAdmin::class)->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::post('/logout', [AdminController::class, 'logout'])->name('logout');
        Route::get('/buku/tambah', [AdminController::class, 'bookForm'])->name('books.create');
        Route::post('/buku', [AdminController::class, 'saveBook'])->name('books.store');
        Route::get('/buku/{book}/edit', [AdminController::class, 'bookForm'])->name('books.edit');
        Route::put('/buku/{book}', [AdminController::class, 'saveBook'])->name('books.update');
        Route::delete('/buku/{book}', [AdminController::class, 'deleteBook'])->name('books.destroy');
        Route::get('/genre/tambah', [AdminController::class, 'genreForm'])->name('genres.create');
        Route::post('/genre', [AdminController::class, 'saveGenre'])->name('genres.store');
        Route::get('/genre/{genre}/edit', [AdminController::class, 'genreForm'])->name('genres.edit');
        Route::put('/genre/{genre}', [AdminController::class, 'saveGenre'])->name('genres.update');
    });
});
