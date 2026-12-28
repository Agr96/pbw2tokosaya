@extends('user_front.layouts.app')

@section('konten')
    <section class="container mx-auto px-4 py-10">
        <h1 class="text-3xl font-bold mb-6">Kontak Kami</h1>

        <div class="kontak-grid">
            <div>
                <div class="bg-white rounded-lg shadow p-6">
                    <h2 class="text-xl font-semibold mb-3">{{ $toko->nama_toko }}</h2>
                    <p class="mb-2">{{ $toko->alamat }}</p>
                    @if ($toko->telepon) <p class="mb-2">Telepon: {{ $toko->telepon }}</p> @endif
                    @if ($toko->email) <p class="mb-4">Email: {{ $toko->email }}</p> @endif

                    <a href="{{ $toko->urlBukaPeta() }}" target="_blank" rel="noopener"
                       class="tombol-peta tombol-utama">Buka di Google Maps</a>
                    <a href="{{ $toko->urlPetunjukArah() }}" target="_blank" rel="noopener"
                       class="tombol-peta">Petunjuk Arah</a>
                </div>
            </div>

            <div>
                @if ($toko->urlSematan())
                    <div class="wadah-peta">
                        <iframe src="{{ $toko->urlSematan() }}"
                                title="Peta lokasi {{ $toko->nama_toko }}"
                                loading="lazy" allowfullscreen
                                referrerpolicy="strict-origin-when-cross-origin"></iframe>
                    </div>
                @else
                    <div class="peta-cadangan">
                        <p class="font-semibold mb-1">Peta belum tersedia</p>
                        <p class="mb-0">Gunakan tombol <strong>Buka di Google Maps</strong> untuk melihat lokasi toko.</p>
                    </div>
    @endif        </div>
        </div>
    </section>

    <style>
        .kontak-grid { display: grid; gap: 1.5rem; }
        @media (min-width: 1024px) { .kontak-grid { grid-template-columns: 1fr 2fr; align-items: start; } }
        .wadah-peta { position: relative; width: 100%; aspect-ratio: 16 / 9; border-radius: .5rem; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,.15); }
        .wadah-peta iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
        .peta-cadangan { border: 2px dashed #cbd5e1; border-radius: .5rem; padding: 2rem; text-align: center; color: #475569; background: #f8fafc; }
        .tombol-peta { display: block; text-align: center; padding: .6rem 1rem; border-radius: .4rem; border: 1px solid #1F3864; color: #1F3864; margin-top: .5rem; font-weight: 600; }
        .tombol-utama { background: #1F3864; color: #fff; }
        @media (max-width: 640px) { .wadah-peta { aspect-ratio: 4 / 3; } }
    </style>
@endsection

