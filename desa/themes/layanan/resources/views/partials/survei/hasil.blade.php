@extends('theme::layouts.full-content')

@section('content')
    <div class="bpjs-skm-hasil">
        @include('theme::commons.notifikasi')
        <section>
            <h2>Tahun 2024</h2>
            <img src="{{ $poster[2024] }}" alt="Hasil survei kepuasan masyarakat tahun 2024">
        </section>
        <section>
            <h2>Tahun 2025</h2>
            <img src="{{ $poster[2025] }}" alt="Hasil survei kepuasan masyarakat tahun 2025">
        </section>
        <section class="bpjs-skm-langsung">
            <div class="bpjs-skm-tahun">
                <h2>Isian di situs ini</h2>
                <div>
                    @foreach ($daftarTahun as $itemTahun)
                        <a href="{{ site_url('hasil-survei-kepuasan-masyarakat?tahun=' . $itemTahun) }}" class="{{ (int) $itemTahun === (int) $tahun ? 'is-aktif' : '' }}">{{ $itemTahun }}</a>
                    @endforeach
                </div>
            </div>
            @if ($ringkas['jumlah'] === 0)
                <p>Belum ada jawaban survei untuk tahun {{ $tahun }}. <a href="{{ site_url('form-survei-kepuasan-masyarakat') }}">Isi survei</a></p>
            @else
                <div class="bpjs-skm-ringkas">
                    <article>
                        <span>Nilai SKM</span>
                        <strong>{{ number_format($ringkas['nilai'], 2, ',', '.') }}</strong>
                    </article>
                    <article>
                        <span>Mutu pelayanan</span>
                        <strong>{{ $ringkas['mutu'] }}</strong>
                    </article>
                    <article>
                        <span>Responden</span>
                        <strong>{{ number_format($ringkas['jumlah'], 0, ',', '.') }}</strong>
                    </article>
                </div>
                <div class="bpjs-skm-tabel">
                    @foreach ($ringkas['unsur'] as $nomor => $item)
                        <div>
                            <b>{{ $nomor + 1 }}. {{ $item['tanya'] }}</b>
                            <span>{{ $item['label'] }} · nilai {{ number_format($item['nilai'], 2, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
