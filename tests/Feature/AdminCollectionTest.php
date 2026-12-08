<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCollectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_sign_in_and_publish_a_finished_book(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['password' => 'testing-password']);
        $admin->forceFill(['role' => 'admin'])->save();

        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('Masuk Admin');
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'testing-password'])
            ->assertRedirect('/admin');
        $this->get('/admin')->assertOk()->assertSee('Kelola Koleksi');
        $this->get('/admin/genre/tambah')->assertOk()->assertSee('Tambah Genre');
        $this->post('/admin/genre', ['name' => 'Esai'])->assertRedirect('/admin?tab=genres');
        $genre = Genre::sole();
        $this->get('/admin/buku/tambah')->assertOk()->assertSee('Tambah Buku');

        $record = ['title' => 'Buku Uji', 'author' => 'Penulis Uji', 'genres' => [$genre->id]];
        $this->post('/admin/buku', $record + [
            'cover' => UploadedFile::fake()->createWithContent('cover.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a1uoAAAAASUVORK5CYII=')),
            'published' => '0',
            'rating' => 4.9,
            'review' => 'Catatan uji',
        ])->assertRedirect('/admin');

        $book = Book::sole();
        Storage::disk('local')->assertExists($book->cover_path);
        $this->get('/')->assertOk()->assertDontSee('Buku Uji');
        $this->get('/admin/buku/'.$book->id.'/edit')->assertOk()->assertSee('Buku Uji');
        $this->put('/admin/buku/'.$book->id, $record + [
            'published' => '1',
            'rating' => 4.9,
            'review' => 'Catatan uji',
        ])->assertRedirect('/admin');

        $this->get('/')->assertOk()->assertSee('Buku Uji')->assertSee('Catatan uji')->assertSee('1 buku selesai dibaca');
        $this->get('/sampul/'.$book->id)->assertOk();
        $this->get('/admin?genre=esai&q=Penulis')->assertOk()->assertSee('Buku Uji');
        $this->delete('/admin/buku/'.$book->id)->assertRedirect('/admin');
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
        Storage::disk('local')->assertMissing($book->cover_path);
        $this->get('/')->assertOk()->assertDontSee('Buku Uji');
        $this->post('/admin/logout')->assertRedirect('/admin/login');
    }

    public function test_regular_user_cannot_access_admin(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/admin')->assertForbidden();
        $this->post('/admin/buku', [])->assertForbidden();
    }
    public function test_book_can_be_published_without_a_cover(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $genre = Genre::create(['name' => 'Memoar', 'slug' => 'memoar']);

        $this->actingAs($admin)->post('/admin/buku', [
            'title' => 'Tanpa Sampul',
            'author' => 'Penulis',
            'genres' => [$genre->id],
            'published' => '1',
        ])->assertRedirect('/admin');

        $this->assertNull(Book::sole()->cover_path);
        $this->get('/')->assertOk()->assertSee('Tanpa Sampul')->assertSee('book-cover-text');
    }
}
