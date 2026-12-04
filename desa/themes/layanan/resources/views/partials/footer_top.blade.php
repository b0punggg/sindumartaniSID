<footer class="bpjs-footer">
    <div class="bpjs-wrap bpjs-footer-grid">
        <div class="bpjs-footer-identitas">
            <img src="{{ theme_asset('images/logo-sindumartani.png') }}" alt="">
            <div>
                <h3>{{ ucwords(setting('sebutan_desa')) }} {{ $desa['nama_desa'] }}</h3>
                <p>{{ $desa['alamat_kantor'] }}</p>
                @if (!empty($desa['telepon']))
                    <p>Telepon {{ $desa['telepon'] }}</p>
                @endif
                @if (!empty($desa['email_desa']))
                    <p>{{ $desa['email_desa'] }}</p>
                @endif
            </div>
        </div>
        <div>
            <h3>Layanan</h3>
            <a href="{{ site_url('layanan-mandiri') }}">Layanan Mandiri</a>
            <a href="{{ site_url('pengaduan') }}">Pengaduan</a>
            <a href="{{ site_url('peta') }}">Peta</a>
            <a href="{{ site_url('informasi-publik') }}">Informasi Publik</a>
        </div>
        <div>
            <h3>Kalurahan</h3>
            <a href="{{ site_url('pemerintah') }}">Pemerintah</a>
            <a href="{{ site_url('data-wilayah') }}">Wilayah</a>
            <a href="{{ site_url('data-statistik') }}">Statistik</a>
            <a href="{{ site_url('arsip') }}">Arsip artikel</a>
        </div>
        <div>
            <h3>Jam layanan</h3>
            <p>Senin–Jumat</p>
            <p>08.00–14.30 WIB</p>
            <p>Istirahat 12.00–13.00</p>
        </div>
    </div>
</footer>
