@extends('theme::layouts.full-content')

@section('content')
    <section class="bpjs-pamong">
        <p class="bpjs-pamong-tanggal">Kehadiran {{ $tanggal }}</p>
        @if ($aparatur->isEmpty())
            <p class="bpjs-media-kosong">Belum ada data aparatur pemerintah.</p>
        @else
            <div class="bpjs-pamong-grid">
                @foreach ($aparatur as $orang)
                    <article class="bpjs-aparatur-kartu {{ $orang['kepala'] ? 'is-tetap' : '' }}">
                        <img src="{{ $orang['foto'] }}" alt="Foto {{ $orang['nama'] }}">
                        <strong>{{ $orang['nama'] }}</strong>
                        <em>{{ $orang['jabatan'] }}</em>
                        @if ($orang['status'] !== '')
                            <span class="bpjs-aparatur-status {{ $orang['kelas'] }}">{{ $orang['status'] }}</span>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
