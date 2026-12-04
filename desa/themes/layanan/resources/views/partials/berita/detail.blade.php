@extends('theme::template')

@section('layout')
    <section class="bpjs-berita">
        <div class="bpjs-wrap">
            <article class="bpjs-berita-baca">
                <p class="bpjs-berita-kembali"><a href="{{ site_url('berita') }}">Berita</a></p>
                <h1>{{ $berita['judul'] }}</h1>
                <time>Dipost pada tanggal {{ $berita['tanggal'] }}</time>
                @if ($berita['gambar'])
                    <img class="bpjs-berita-sampul" src="{{ $berita['gambar'] }}" alt="">
                @endif
                <div class="bpjs-berita-isi">
                    {!! $berita['isi'] !!}
                </div>
            </article>
        </div>
    </section>
@endsection
