<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FotoService
{
    private function diDatabase(): bool
    {
        return config('cupi.foto_disk') === 'database';
    }

    private function kunci(string $jalur): string
    {
        return 'foto:'.$jalur;
    }

    public function simpan(UploadedFile $file): string
    {
        if (! $this->diDatabase()) {
            return $file->store('foto-sesi', config('cupi.foto_disk'));
        }

        $jalur = 'foto-sesi/'.Str::random(40).'.'.$file->extension();
        $isi = [
            'mime' => $file->getMimeType(),
            'data' => base64_encode($file->get()),
        ];

        Cache::store('database')->put($this->kunci($jalur), $isi, now()->addDays(config('cupi.hari_simpan_foto')));

        return $jalur;
    }

    public function baca(string $jalur): ?array
    {
        if ($this->diDatabase()) {
            return Cache::store('database')->get($this->kunci($jalur));
        }

        $disk = Storage::disk(config('cupi.foto_disk'));

        if (! $disk->exists($jalur)) {
            return null;
        }

        return [
            'mime' => $disk->mimeType($jalur),
            'data' => base64_encode($disk->get($jalur)),
        ];
    }

    public function hapus(string $jalur): void
    {
        if ($this->diDatabase()) {
            Cache::store('database')->forget($this->kunci($jalur));

            return;
        }

        Storage::disk(config('cupi.foto_disk'))->delete($jalur);
    }
}
