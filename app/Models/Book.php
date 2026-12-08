<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['title', 'author', 'cover_path', 'rating', 'finished_at', 'review', 'favorite_quote'])]
class Book extends Model
{
    protected function casts(): array
    {
        return ['finished_at' => 'date'];
    }

    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class);
    }
    public function coverUrl(): ?string
    {
        if (preg_match('/^open-library\/(\d+)$/D', $this->cover_path ?? '', $match)) {
            return "https://covers.openlibrary.org/b/id/{$match[1]}-M.jpg?default=false";
        }

        return $this->localCoverPath() ? route('books.cover', $this) : null;
    }

    public function localCoverPath(): ?string
    {
        return str_starts_with($this->cover_path ?? '', 'book-covers/') ? $this->cover_path : null;
    }
}
