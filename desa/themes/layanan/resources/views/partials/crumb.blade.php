@php
    $judulCrumb = '';
    if (isset($single_artikel) && is_array($single_artikel) && ! empty($single_artikel['judul'])) {
        $judulCrumb = $single_artikel['judul'];
    } elseif (! empty($judul_kategori ?? null)) {
        $judulCrumb = is_array($judul_kategori) ? (string) collect($judul_kategori)->first() : (string) $judul_kategori;
    } elseif (request()->segment(1)) {
        $judulCrumb = ucwords(str_replace(['-', '_'], ' ', (string) request()->segment(1)));
    }
@endphp
@if ($judulCrumb !== '')
    <nav class="bpjs-crumb" aria-label="Jejak halaman">
        <a href="{{ site_url() }}">Beranda</a>
        <span aria-hidden="true">/</span>
        <strong>{{ $judulCrumb }}</strong>
    </nav>
@endif
