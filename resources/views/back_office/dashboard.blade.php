@extends('back_office.layouts.app')

@section('judul', 'Dashboard')
@section('judul-halaman', 'Dashboard')

@section('konten')

    {{-- Pesan sambutan setelah login berhasil --}}
    @if (session('sukses'))
        <div class="alert alert-success">
            {{ session('sukses') }}
        </div>
    @endif

    <div class="row">

        <div class="col-lg-3 col-6">
            <div class="small-box text-bg-primary">
                <div class="inner">
                    <h3>{{ $ringkasan['produk'] }}</h3>
                    <p>Produk</p>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box text-bg-success">
                <div class="inner">
                    <h3>{{ $ringkasan['kategori'] }}</h3>
                    <p>Kategori</p>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box text-bg-warning">
                <div class="inner">
                    <h3>{{ $ringkasan['pesanan_baru'] }}</h3>
                    <p>Pesanan Baru</p>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box text-bg-danger">
                <div class="inner">
                    <h3>{{ $ringkasan['admin_aktif'] }}</h3>
                    <p>Admin Aktif</p>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box text-bg-danger">
                <div class="inner">
                    <h3>{{ $ringkasan['perlu_dikirim'] }}</h3>
                    <p>Perlu Dikirim</p>
                </div>
                <i class="small-box-icon bi bi-truck"></i>
                <a href="{{ route('back_office.pesanan.index') }}" class="small-box-footer link-light link-underline-opacity-0">
                    Lihat pesanan <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>


    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Informasi Akun</h3>
        </div>
        <div class="card-body">
            <table class="table table-bordered mb-0">
                <tr>
                    <th style="width:200px">Nama</th>
                    <td>{{ auth()->user()->name }}</td>
                </tr>
                <tr>
                    <th>Email</th>
                    <td>{{ auth()->user()->email }}</td>
                </tr>
                <tr>
                    <th>Peran</th>
                    <td>{{ ucfirst(auth()->user()->role) }}</td>
                </tr>
            </table>
        </div>
    </div>




    <div class="card mt-3">
        <div class="card-header d-flex align-items-center">
            <h3 class="card-title mb-0">Kalender Agenda</h3>
            <span class="ms-auto small text-secondary">Pilih tanggal untuk menambah · seret untuk memindah</span>
        </div>
        <div class="card-body">
            <div id="pesanKalender" class="alert d-none py-2" role="status"></div>

            <div id="kalender"
                 data-url-data="{{ route('back_office.agenda.data') }}"
                 data-url-simpan="{{ route('back_office.agenda.store') }}"
                 data-url-agenda="{{ route('back_office.agenda.update', 'ID_AGENDA') }}"></div>

            <div class="d-flex flex-wrap gap-3 mt-3 small">
                @foreach (\App\Models\Agenda::LABEL as $jenis => $label)
                    <span><span class="d-inline-block rounded me-1" style="width:12px;height:12px;background:{{ \App\Models\Agenda::WARNA[$jenis] }}"></span>{{ $label }}</span>
                @endforeach
                <span><span class="d-inline-block rounded me-1" style="width:12px;height:12px;background:#C62828"></span>Pesanan perlu dikirim</span>
                <span><span class="d-inline-block rounded me-1" style="width:12px;height:12px;background:#7F1D1D"></span>Perlu dikirim, lebih dari 2 hari</span>
            </div>
        </div>
    </div>

    @include('back_office.dashboard._modal-agenda')

    @push('css')
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@7.2.0/skeleton.css">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@7.2.0/themes/classic/theme.css">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@7.2.0/themes/classic/palette.css">
    @endpush

    @push('js')
        <script src="https://cdn.jsdelivr.net/npm/fullcalendar@7.2.0/all/global.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/fullcalendar@7.2.0/themes/classic/global.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/fullcalendar@7.2.0/locales/id/global.js"></script>
        <script src="{{ asset('back_office/js/kalender.js') }}"></script>
    @endpush

@endsection
