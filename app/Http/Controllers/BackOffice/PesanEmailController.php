<?php

namespace App\Http\Controllers\BackOffice;

use App\Http\Controllers\Controller;
use App\Mail\PembayaranLunas;
use App\Mail\PesananDiterima;
use App\Models\PesanEmail;
use App\Services\Email;

class PesanEmailController extends Controller
{
    public function index()
    {
        $daftarEmail = PesanEmail::with('pesanan:id,kode_pesanan')
            ->latest()
            ->paginate(20);

        $terkirimHariIni = PesanEmail::where('berhasil', true)
            ->where('created_at', '>=', now()->subDay())
            ->count();

        return view('back_office.email.index', compact('daftarEmail', 'terkirimHariIni'));
    }

    public function kirimUlang(PesanEmail $email)
    {
        if ($email->berhasil) {
            return back()->with('gagal', 'Email ini sudah terkirim. Tidak perlu dikirim ulang.');
        }

        $pesanan = $email->pesanan;

        $surat = match ($email->jenis) {
            'pesanan_dibuat'   => $pesanan ? new PesananDiterima($pesanan->load('detail')) : null,
            'pembayaran_lunas' => $pesanan ? new PembayaranLunas($pesanan->load('detail')) : null,
            default            => null,
        };

        if (! $surat) {
            return back()->with('gagal', 'Email jenis ini tidak bisa dikirim ulang.');
        }

        $baru = Email::kirim($pesanan->email, $surat, $email->jenis, $pesanan);

        return $baru->berhasil
            ? back()->with('sukses', 'Email berhasil dikirim ulang.')
            : back()->with('gagal', 'Masih gagal: ' . $baru->alasan);
    }
}
