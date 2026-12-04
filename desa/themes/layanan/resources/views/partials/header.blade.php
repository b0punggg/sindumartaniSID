<div class="bpjs-topbar">
    <div class="bpjs-wrap bpjs-topbar-inner">
        <a class="bpjs-brand" href="{{ site_url() }}">
            <img src="{{ theme_asset('images/logo-sindumartani.png') }}" alt="Logo {{ ucwords(setting('sebutan_desa')) }} {{ $desa['nama_desa'] }}">
            <span>
                <strong>{{ ucwords(setting('sebutan_desa')) }}</strong>
                <em>{{ $desa['nama_desa'] }}</em>
            </span>
        </a>
        <button type="button" class="bpjs-nav-toggle" onclick="document.getElementById('bpjs-menu').classList.toggle('is-open')" aria-label="Menu">
            <i class="fa fa-bars"></i>
        </button>
        <div class="bpjs-topbar-aksi">
            <form class="bpjs-icon-search" method="get" action="{{ site_url() }}">
                <input type="search" name="cari" maxlength="50" value="{{ html_escape($cari ?? '') }}" placeholder="Cari" aria-label="Cari layanan atau artikel">
                <button type="submit" aria-label="Cari"><i class="fa fa-search"></i></button>
            </form>
            @if (setting('tampilkan_kehadiran') == '1')
                <a class="bpjs-ikon-hadir" href="{{ site_url('kehadiran') }}" title="Presensi" aria-label="Presensi perangkat">
                    <i class="fa fa-calendar-check-o"></i>
                </a>
            @endif
            <a class="bpjs-ikon-hadir" href="{{ site_url('layanan-mandiri') }}" title="Layanan Mandiri" aria-label="Layanan Mandiri">
                <i class="fa fa-id-card"></i>
            </a>
            <a class="bpjs-ikon-hadir" href="{{ site_url('pengaduan') }}" title="Pengaduan" aria-label="Pengaduan">
                <i class="fa fa-comments"></i>
            </a>
        </div>
    </div>
    @include('theme::partials.menu_head')
</div>
