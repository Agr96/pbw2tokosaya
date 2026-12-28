<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class PengaturanToko extends Model
{
    protected $table = 'pengaturan_tokos';

    protected $fillable = ['nama_toko', 'alamat', 'telepon', 'email', 'lintang', 'bujur', 'zoom'];

    protected $casts = [
        'lintang' => 'float',
        'bujur'   => 'float',
        'zoom'    => 'integer',
    ];

    /** Versi sementara Tahap 2 — diganti di Tahap 4 */
    public static function utama(): self
    {
        $data = Cache::rememberForever('pengaturan_toko', function () {
            $toko = static::firstOrCreate(['id' => 1], [
                'nama_toko' => config('app.name'),
                'alamat'    => 'Alamat toko belum diatur',
                'lintang'   => config('maps.awal.lintang'),
                'bujur'     => config('maps.awal.bujur'),
                'zoom'      => config('maps.awal.zoom'),
            ]);

            return $toko->getAttributes();
        });

        // Rekonstruksi model dari atribut mentah agar casts (float/int) tetap berjalan
        return (new static())->newFromBuilder($data);
    }

    protected static function booted(): void
    {
        // Setiap kali pengaturan disimpan, salinan di cache dibuang
        static::saved(fn () => Cache::forget('pengaturan_toko'));
    }

    /** Koordinat dalam bentuk "lintang,bujur" — selalu dengan titik desimal */
    public function koordinat(): string
    {
        return sprintf('%.7F,%.7F', $this->lintang, $this->bujur);
    }

    /** Tautan Maps URLs: tidak butuh kunci API */
    public function urlBukaPeta(): string
    {
        return 'https://www.google.com/maps/search/?api=1&query=' . urlencode($this->koordinat());
    }

    public function urlPetunjukArah(): string
    {
        return 'https://www.google.com/maps/dir/?api=1&destination=' . urlencode($this->koordinat());
    }

    /** Alamat iframe Maps Embed API, atau null bila tidak bisa dipakai */
    public function urlSematan(): ?string
    {
        if (! config('maps.kunci') || ! config('maps.embed')) {
            return null;
        }

        return 'https://www.google.com/maps/embed/v1/place?' . http_build_query([
                'key'      => config('maps.kunci'),
                'q'        => $this->koordinat(),
                'zoom'     => $this->zoom,
                'language' => 'id',
                'region'   => 'ID',
            ]);
    }
}
