@extends('theme::layouts.full-content')

@section('content')
    <div class="bpjs-budaya">
        <div class="bpjs-budaya-saring">
            <a href="{{ site_url('kebudayaan') }}" class="{{ $aktif === '' ? 'is-aktif' : '' }}">Semua</a>
            @foreach ($kategori as $kode => $nama)
                <a href="{{ site_url('kebudayaan?kategori=' . $kode) }}" class="{{ $aktif === $kode ? 'is-aktif' : '' }}">{{ $nama }}</a>
            @endforeach
        </div>
        @if ($daftar->isEmpty())
            <p class="bpjs-media-kosong">{{ $aktif === '' ? 'Belum ada data kebudayaan.' : 'Belum ada data kebudayaan pada kategori ini.' }}</p>
        @else
            <div class="bpjs-media-grid">
                @foreach ($daftar as $item)
                    <a class="bpjs-media-foto-kartu" href="{{ site_url('kebudayaan/' . $item['slug']) }}">
                        @if ($item['gambar'])
                            <img src="{{ $item['gambar'] }}" alt="{{ $item['nama'] }}">
                        @else
                            <div class="bpjs-media-tanpa" aria-hidden="true"><i class="fa fa-paint-brush"></i></div>
                        @endif
                        <span>
                            <strong>{{ $item['nama'] }}</strong>
                            <em>{{ $kategori[$item['kategori']] ?? '' }}</em>
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
@endsection
