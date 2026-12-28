<aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">

    <div class="sidebar-brand">
        <a href="{{ route('back_office.dashboard') }}" class="brand-link">
            <img src="{{ asset('back_office/img/AdminLTELogo.png') }}"
                 alt="Logo" class="brand-image opacity-75 shadow">
            <span class="brand-text fw-light">Toko Saya</span>
        </a>
    </div>

    <div class="sidebar-wrapper">
        <nav class="mt-2">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu">

                <li class="nav-item">
                    <a href="{{ route('home') }}"
                       class="nav-link {{ request()->routeIs('home') }}">
                        <i class="nav-icon bi bi-speedometer1"></i>
                        <p>Cek Live Website</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('back_office.dashboard') }}"
                       class="nav-link {{ request()->routeIs('back_office.dashboard') ? 'active' : '' }}">
                        <i class="nav-icon bi bi-speedometer2"></i>
                        <p>Dashboard</p>
                    </a>
                </li>

                {{-- Menu di bawah ini dibuat pada Pertemuan 4 --}}
                <li class="nav-item">
                    <a href="{{route('back_office.kategori.index')}}" class="nav-link">
                        <i class="nav-icon bi bi-tags"></i>
                        <p>Kategori</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{route('back_office.produk.index')}}" class="nav-link">
                        <i class="nav-icon bi bi-box-seam"></i>
                        <p>Produk</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('back_office.pesanan.index') }}"
                       class="nav-link {{ request()->routeIs('back_office.pesanan.*') ? 'active' : '' }}">
                        <i class="nav-icon bi bi-receipt"></i>
                        <p>Pesanan</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('back_office.whatsapp.index') }}"
                       class="nav-link {{ request()->routeIs('back_office.whatsapp.*') ? 'active' : '' }}">
                        <i class="nav-icon bi bi-whatsapp"></i>
                        <p>Riwayat WhatsApp</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('back_office.email.index') }}"
                       class="nav-link {{ request()->routeIs('back_office.email.*') ? 'active' : '' }}">
                        <i class="nav-icon bi bi-envelope"></i>
                        <p>Riwayat Email</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('back_office.pengaturan_toko.edit') }}"
                       class="nav-link {{ request()->routeIs('back_office.pengaturan_toko.*') ? 'active' : '' }}">
                        <i class="nav-icon bi bi-geo-alt"></i>
                        <p>Pengaturan Toko</p>
                    </a>
                </li>


            </ul>
        </nav>
    </div>
</aside>
