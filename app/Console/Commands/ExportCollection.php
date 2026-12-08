<?php

namespace App\Console\Commands;

use App\Http\Controllers\CollectionController;
use App\Models\Book;
use Illuminate\Console\Command;
use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ExportCollection extends Command
{
    protected $signature = 'collection:export';

    protected $description = 'Ekspor koleksi publik sebagai folder siap unggah ke Netlify';

    public function handle(CollectionController $collection, Vite $vite): int
    {
        $build = public_path('build');

        if (! File::isFile($build.'/manifest.json')) {
            $this->error('Aset belum dibangun. Jalankan npm run build terlebih dahulu.');

            return self::FAILURE;
        }

        $name = 'koleksi-'.now('Asia/Jakarta')->format('Ymd-His').'-'.Str::lower(Str::random(5));
        $destination = storage_path('app/netlify-exports/'.$name);
        File::ensureDirectoryExists($destination.'/covers');

        if (! File::copyDirectory($build.'/assets', $destination.'/build/assets')) {
            throw new RuntimeException('Aset Vite gagal disalin.');
        }

        $copied = [];
        $missing = [];
        $exportCover = function (Book $book) use ($destination, &$copied, &$missing): ?string {
            $source = $book->localCoverPath();

            if (! $source) {
                return $book->coverUrl();
            }

            if (array_key_exists($book->id, $copied)) {
                return $copied[$book->id];
            }

            $disk = Storage::disk('local');

            if (! $disk->exists($source)) {
                $missing[] = $book->id;

                return $copied[$book->id] = null;
            }

            $extension = strtolower(pathinfo($source, PATHINFO_EXTENSION));
            $relative = 'covers/'.$book->id.'.'.$extension;

            if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)
                || ! File::copy($disk->path($source), $destination.'/'.$relative)) {
                throw new RuntimeException('Sampul buku #'.$book->id.' gagal disalin.');
            }

            return $copied[$book->id] = './'.$relative;
        };

        $data = $collection->viewData($exportCover);
        $originalVite = clone $vite;

        try {
            $vite->useHotFile($destination.'/.vite-hot-unavailable')
                ->createAssetPathsUsing(fn ($path) => './'.ltrim($path, '/'));
            $html = view('welcome', $data)->render();
        } finally {
            app()->instance(Vite::class, $originalVite);
        }

        if (File::put($destination.'/index.html', $html) === false) {
            throw new RuntimeException('index.html gagal ditulis.');
        }

        $netlifyConfig = <<<'TOML'
            [build]
            command = "test -f index.html"
            publish = "."
            TOML;

        if (File::put($destination.'/netlify.toml', $netlifyConfig.PHP_EOL) === false) {
            throw new RuntimeException('netlify.toml gagal ditulis.');
        }

        if ($missing !== []) {
            $this->warn(count($missing).' sampul tidak ditemukan. Buku tersebut memakai tampilan sampul sederhana.');
        }

        $this->info($data['finishedCount'].' buku publik berhasil diekspor.');
        $this->line($destination);

        return self::SUCCESS;
    }
}
