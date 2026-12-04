@php
    $layanan = [
        ['Layanan Mandiri', 'layanan-mandiri', 'fa-id-card'],
        ['Statistik', 'data-statistik/jenis-kelamin', 'fa-bar-chart'],
        ['Pengaduan', 'pengaduan', 'fa-comments'],
        ['Berita', 'berita', 'fa-newspaper-o'],
        ['UMKM', 'lapak', 'fa-shopping-basket'],
        ['Transparansi', 'transparansi', 'fa-pie-chart'],
    ];
@endphp
<div class="bpjs-shortcuts">
    <div class="bpjs-wrap bpjs-shortcuts-row">
        @foreach ($layanan as [$nama, $url, $ikon])
            <a href="{{ site_url($url) }}">
                <i class="fa {{ $ikon }}"></i>
                <span>{{ $nama }}</span>
            </a>
        @endforeach
    </div>
</div>
