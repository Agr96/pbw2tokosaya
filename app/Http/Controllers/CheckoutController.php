<?php

namespace App\Http\Controllers;

use App\Models\Kecamatan;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Services\Keranjang;
use App\Services\Midtrans;
use App\Services\RajaOngkir;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use App\Services\Notifikasi;

class CheckoutController extends Controller
{
    public function index()
    {
        $daftarItem = Keranjang::daftarItem();

        if ($daftarItem->isEmpty()) {
            return redirect()->route('keranjang.index')
                ->with('gagal', 'Keranjang Anda masih kosong.');
        }

        $totalHarga = Keranjang::totalHarga();
        $totalBerat = Keranjang::totalBerat();

        // ---- baru di Pertemuan 11 ----
        try {
            $daftarProvinsi = RajaOngkir::provinsi();
        } catch (RuntimeException $e) {
            $daftarProvinsi = collect();
            session()->now('gagal', __('web.ongkir_gagal'));
        }

        return view('user_front.checkout.index',
            compact('daftarItem', 'totalHarga', 'totalBerat', 'daftarProvinsi'));
    }

    public function proses(Request $request)
    {
        $daftarItem = Keranjang::daftarItem();

        if ($daftarItem->isEmpty()) {
            return redirect()
                ->route('keranjang.index')
                ->with('gagal', 'Keranjang Anda masih kosong.');
        }

        // ---------- 1. Validasi isian ----------
        $data = $request->validate([
            'nama_pemesan' => ['required', 'string', 'min:3', 'max:100'],
            'email'        => ['required', 'email', 'max:100'],
            'telepon'      => ['required', 'string', 'min:9', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'alamat'       => ['required', 'string', 'min:10', 'max:500'],
            // ---- diganti di Pertemuan 11: kota bukan lagi ketikan bebas ----
            'provinsi_id'  => ['required', 'integer', 'exists:provinsis,id'],
            'kota_id'      => ['required', 'integer', 'exists:kotas,id'],
            'kecamatan_id' => ['required', 'integer', 'exists:kecamatans,id'],
            'layanan'      => ['required', 'string', 'max:60'],
            'kode_pos'     => ['nullable', 'string', 'max:10'],
            'catatan'      => ['nullable', 'string', 'max:500'],
        ], [
            'nama_pemesan.required' => 'Nama penerima wajib diisi.',
            'nama_pemesan.min'      => 'Nama penerima minimal 3 karakter.',
            'email.required'        => 'Email wajib diisi.',
            'email.email'           => 'Format email tidak benar.',
            'telepon.required'      => 'Nomor telepon wajib diisi.',
            'telepon.regex'         => 'Nomor telepon hanya boleh berisi angka.',
            'telepon.min'           => 'Nomor telepon minimal 9 digit.',
            'alamat.required'       => 'Alamat lengkap wajib diisi.',
            'alamat.min'            => 'Alamat lengkap minimal 10 karakter.',
            'provinsi_id.required'  => 'Provinsi wajib dipilih.',
            'kota_id.required'      => 'Kota wajib dipilih.',
            'kecamatan_id.required' => 'Kecamatan wajib dipilih.',
            'layanan.required'      => 'Layanan pengiriman wajib dipilih.',
        ]);

        // ---------- 1a. Wilayah harus saling cocok ----------
        $kecamatan = Kecamatan::with('kota.provinsi')->find($data['kecamatan_id']);

        if ((int) $kecamatan->kota_id !== (int) $data['kota_id']
            || (int) $kecamatan->kota->provinsi_id !== (int) $data['provinsi_id']) {
            return back()->withErrors(['kecamatan_id' => __('web.wilayah_tidak_cocok')])->withInput();
        }

        // ---------- 1b. Ongkir dihitung ulang di server ----------
        $berat = Keranjang::totalBerat();

        try {
            $layanan = RajaOngkir::hitung($kecamatan->id, $berat)->firstWhere('kode', $data['layanan']);
        } catch (RuntimeException $e) {
            return back()->with('gagal', __('web.ongkir_gagal'))->withInput();
        }

        if (! $layanan) {
            return back()->withErrors(['layanan' => __('web.layanan_tidak_berlaku')])->withInput();
        }

        $ongkir = $layanan['biaya'];

        // ---------- 1c. Data yang disimpan ke pesanans ----------
        $data = array_merge(Arr::except($data, ['provinsi_id', 'kota_id', 'layanan']), [
            'provinsi'       => $kecamatan->kota->provinsi->nama,
            'kota'           => $kecamatan->kota->nama,
            'kecamatan'      => $kecamatan->nama,
            'kecamatan_id'   => $kecamatan->id,
            'kode_pos'       => $data['kode_pos'] ?: $kecamatan->kode_pos,
            'kurir'          => $layanan['kurir'],
            'layanan_kurir'  => $layanan['layanan'],
            'estimasi_kirim' => $layanan['estimasi'],
            'berat_total'    => $berat,
            'kabari_whatsapp' => $request->boolean('kabari_whatsapp'),   // ← Pertemuan 12

        ]);

        // ---------- 2. Simpan pesanan dalam satu transaksi database ----------
        try {
            $pesanan = DB::transaction(function () use ($data, $daftarItem, $ongkir) {
                $subtotal = 0;
                $baris = [];

                foreach ($daftarItem as $item) {
                    $produk = Produk::lockForUpdate()
                        ->find($item->produk->id);

                    if (! $produk || $produk->status !== 'aktif') {
                        throw new RuntimeException(
                            'Produk ' . $item->produk->nama_produk
                            . ' sudah tidak tersedia.'
                        );
                    }

                    if ($produk->stok < $item->jumlah) {
                        throw new RuntimeException(
                            'Stok ' . $produk->nama_produk
                            . ' tinggal ' . $produk->stok . ' buah.'
                        );
                    }

                    $subtotalBaris = $produk->harga * $item->jumlah;
                    $subtotal += $subtotalBaris;

                    // Simpan snapshot nama dan harga saat transaksi
                    $baris[] = [
                        'produk_id'   => $produk->id,
                        'nama_produk' => $produk->nama_produk,
                        'harga'       => $produk->harga,
                        'jumlah'      => $item->jumlah,
                        'subtotal'    => $subtotalBaris,

                    ];

                    // Kurangi stok produk
                    $produk->decrement('stok', $item->jumlah);
                }

                $pesanan = Pesanan::create(array_merge($data, [
                    'kode_pesanan' => $this->buatKode(),
                    'subtotal'     => $subtotal,
                    'ongkir'       => $ongkir,                  // ← Pertemuan 11
                    'total'        => $subtotal + $ongkir,      // ← Pertemuan 11
                    'status'       => 'baru',

                ]));

                $pesanan->detail()->createMany($baris);

                return $pesanan;
            });
        } catch (RuntimeException $e) {
            return back()
                ->with('gagal', $e->getMessage())
                ->withInput();
        }

        // ---------- 3. Bersihkan keranjang ----------
        Keranjang::kosongkan();

        // ---------- 4. Tandai agar pemesan boleh melihat pesanannya ----------
        session(['pesanan_terakhir' => $pesanan->kode_pesanan]);

        Notifikasi::pesananDibuat($pesanan);   // ← Pertemuan 12

        // ---------- 5. Minta halaman pembayaran ----------
        // Sengaja di luar DB::transaction — lihat penjelasan I.2
        try {
            $alamatBayar = Midtrans::mintaHalamanBayar($pesanan);
        } catch (RuntimeException $e) {
            // Pesanan sudah aman tersimpan. Yang gagal hanya pembayarannya,
            // dan itu bisa diulang dari halaman berikut
            return redirect()
                ->route('checkout.belum_bayar', $pesanan->kode_pesanan)
                ->with('gagal', $this->pesanGagalBayar($e));
        }

        return redirect()->away($alamatBayar);
    }
    /**
     * Membuat nomor pesanan, contoh: INV-20261029-A7K3.
     */
    private function buatKode(): string
    {
        do {
            $kode = 'INV-' . now()->format('Ymd') . '-'
                . strtoupper(Str::random(4));
        } while (
            Pesanan::where('kode_pesanan', $kode)->exists()
        );

        return $kode;
    }

    /**
     * Pesan untuk pembeli saat halaman pembayaran gagal dibuat.
     * Rincian teknis hanya ikut tampil selama APP_DEBUG=true.
     */
    private function pesanGagalBayar(RuntimeException $e): string
    {
        $pesan = __('web.gagal_membuka_pembayaran');

        return config('app.debug') ? "{$pesan} ({$e->getMessage()})" : $pesan;
    }

    /** Halaman pesanan yang belum terbayar, dengan tombol coba lagi */
    public function belumBayar(Pesanan $pesanan)
    {
        abort_unless(
            session('pesanan_terakhir') === $pesanan->kode_pesanan,
            403,
            'Anda tidak berhak melihat rincian pesanan ini.'
        );

        $pesanan->load('detail');

        return view('user_front.checkout.belum_bayar', compact('pesanan'));
    }

    /** Membuka (lagi) halaman pembayaran untuk pesanan yang sama */
    public function bayar(Pesanan $pesanan)
    {
        abort_unless(
            session('pesanan_terakhir') === $pesanan->kode_pesanan,
            403,
            'Anda tidak berhak membayar pesanan ini.'
        );

        // Yang sudah lunas tidak perlu dibayar lagi
        if ($pesanan->sudahLunas()) {
            return redirect()->route('checkout.selesai', $pesanan->kode_pesanan);
        }

        // Gagal, kedaluwarsa, atau dibatalkan admin — lihat G.4
        if (! $pesanan->bisaDibayar()) {
            return redirect()
                ->route('checkout.selesai', $pesanan->kode_pesanan)
                ->with('gagal', __('web.pesanan_tidak_bisa_dibayar'));
        }

        try {
            return redirect()->away(Midtrans::mintaHalamanBayar($pesanan));
        } catch (RuntimeException $e) {
            return back()->with('gagal', $this->pesanGagalBayar($e));
        }
    }

    public function periksaBayar(Pesanan $pesanan)
    {
        abort_unless(session('pesanan_terakhir') === $pesanan->kode_pesanan, 403);

        Midtrans::periksaStatus($pesanan);

        return redirect()->route('checkout.selesai', $pesanan->kode_pesanan);
    }

    public function selesai(Pesanan $pesanan)
    {
        abort_unless(
            session('pesanan_terakhir') === $pesanan->kode_pesanan,
            403,
            'Anda tidak berhak melihat rincian pesanan ini.'
        );

        $pesanan->load('detail');

        return view('user_front.checkout.selesai', compact('pesanan'));
    }
}
