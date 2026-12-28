(function () {
    const wadah = document.getElementById('petaPengaturan');
    if (!wadah) return;

    const isianLintang = document.getElementById('lintang');
    const isianBujur   = document.getElementById('bujur');
    const isianZoom    = document.getElementById('zoom');

    let peta = null;
    let penanda = null;

    // ---------- Fungsi bantu ----------

    /** Posisi dari Google bisa berupa objek LatLng (fungsi) atau objek biasa (angka) */
    function bacaPosisi(p) {
        return {
            lat: typeof p.lat === 'function' ? p.lat() : p.lat,
            lng: typeof p.lng === 'function' ? p.lng() : p.lng,
        };
    }

    function tulisIsian(posisi) {
        isianLintang.value = posisi.lat.toFixed(7);
        isianBujur.value   = posisi.lng.toFixed(7);
    }

    function posisiDariIsian() {
        const lat = parseFloat(isianLintang.value);
        const lng = parseFloat(isianBujur.value);
        return Number.isFinite(lat) && Number.isFinite(lng) ? { lat, lng } : null;
    }

    function tampilkanGagal() {
        wadah.innerHTML = '';
        const kotak = document.createElement('div');
        kotak.className = 'p-4 text-center text-secondary';
        kotak.style.height = '100%';
        kotak.innerHTML = '<i class="bi bi-map fs-1 d-block mb-2"></i>';
        const judul = document.createElement('p');
        judul.className = 'fw-semibold mb-1';
        judul.textContent = 'Peta tidak dapat dimuat.';
        const ket = document.createElement('p');
        ket.className = 'mb-0 small';        ket.textContent = 'Periksa kunci API dan koneksi internet. Lintang dan bujur tetap bisa diisi manual di sebelah kiri.';
        kotak.append(judul, ket);
        wadah.append(kotak);
    }

    // ---------- Dipanggil Google setelah script siap ----------
    window.siapkanPeta = async function () {
        const { Map } = await google.maps.importLibrary('maps');
        const { AdvancedMarkerElement } = await google.maps.importLibrary('marker');

        const awal = posisiDariIsian() ?? { lat: -8.6566, lng: 115.2163 };

        peta = new Map(wadah, {
            center: awal,
            zoom: parseInt(isianZoom.value, 10) || 16,
            mapId: wadah.dataset.mapId,
            gestureHandling: 'cooperative',
            streetViewControl: false,
            mapTypeControl: false,
        });

        penanda = new AdvancedMarkerElement({
            map: peta,
            position: awal,
            gmpDraggable: true,
            title: 'Seret untuk memindahkan lokasi toko',
        });

        // 1. Penanda selesai diseret → isian ikut berubah
        penanda.addListener('dragend', function () {
            tulisIsian(bacaPosisi(penanda.position));
        });

        // 2. Peta diklik → penanda pindah ke titik itu
        peta.addListener('click', function (e) {
            penanda.position = e.latLng;
            tulisIsian(bacaPosisi(e.latLng));
        });

        // 3. Zoom diubah → isian zoom ikut berubah
        peta.addListener('zoom_changed', function () {
            isianZoom.value = peta.getZoom();
        });

        // 4. Isian diketik manual → penanda dan peta mengikuti
        [isianLintang, isianBujur].forEach(function (el) {
            el.addEventListener('change', function () {
                const posisi = posisiDariIsian();
                if (!posisi) return;
                penanda.position = posisi;
                peta.panTo(posisi);
            });
        });
    };

    // ---------- Penanganan gagal ----------
    window.addEventListener('peta-gagal', tampilkanGagal);

    // Tidak ada kunci, atau Google tidak menjawab dalam 10 detik
    setTimeout(function () {
        if (!peta) tampilkanGagal();
    }, 10000);
})();

