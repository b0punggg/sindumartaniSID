@extends('theme::layouts.full-content')

@section('content')
    @php
        $warnaBelanja = ['#0b4f9c', '#1a6fd4', '#1e9b4a', '#e07a00', '#5b6b7c'];
    @endphp
    <div class="bpjs-transparansi">
        <div class="bpjs-transparansi-utama">
        <div class="bpjs-transparansi-tahun">
            <h2>Tahun Anggaran {{ $tahun }}</h2>
            <div>
                @foreach ($daftarTahun as $itemTahun)
                    <a href="{{ site_url('transparansi?tahun=' . $itemTahun) }}" class="{{ (int) $itemTahun === (int) $tahun ? 'is-aktif' : '' }}">{{ $itemTahun }}</a>
                @endforeach
            </div>
        </div>

        <div class="bpjs-transparansi-ringkas">
            <article>
                <span>Total Pendapatan</span>
                <strong>{{ $pendapatan }}</strong>
                <em>Anggaran APBKal {{ $tahun }}</em>
            </article>
            <article class="is-belanja">
                <span>Total Belanja</span>
                <strong>{{ $belanja }}</strong>
                <em>{{ $catatanBelanja }}</em>
            </article>
            <article class="is-pembiayaan">
                <span>Pembiayaan</span>
                <strong>{{ $pembiayaan }}</strong>
                <em>Penerimaan dikurangi pengeluaran</em>
            </article>
        </div>
        @if ($kosong)
            <p class="bpjs-transparansi-kosong">Anggaran APBKal belum diinput. Angka akan terisi setelah data keuangan dicatat di admin.</p>
        @endif

        <section class="bpjs-transparansi-panel">
            <h3><i class="fa fa-download"></i> Pendapatan Kalurahan</h3>
            @foreach ($rincianPendapatan as $baris)
                <div class="bpjs-trans-baris">
                    <div>
                        <b>{{ $baris['nama'] }}</b>
                        <span>{{ $baris['rupiah'] }}</span>
                    </div>
                    <div class="bpjs-trans-jalur">
                        <i style="width: {{ min(100, $baris['persen']) }}%; background: #1e9b4a;"></i>
                        @if ($baris['persen'] > 0)
                            <em style="left: {{ min(88, $baris['persen']) }}%;">{{ $baris['persenTampil'] }}%</em>
                        @endif
                    </div>
                </div>
            @endforeach
        </section>

        <section class="bpjs-transparansi-panel">
            <h3><i class="fa fa-upload"></i> Belanja Kalurahan per Bidang</h3>
            @foreach ($rincianBelanja as $indeks => $baris)
                <div class="bpjs-trans-baris">
                    <div>
                        <b>{{ $baris['nama'] }}</b>
                        <span>{{ $baris['rupiah'] }}</span>
                    </div>
                    <div class="bpjs-trans-jalur">
                        <i style="width: {{ min(100, $baris['persen']) }}%; background: {{ $warnaBelanja[$indeks % count($warnaBelanja)] }};"></i>
                        @if ($baris['persen'] > 0)
                            <em style="left: {{ min(88, $baris['persen']) }}%;">{{ $baris['persenTampil'] }}%</em>
                        @endif
                    </div>
                </div>
            @endforeach
        </section>
        </div>

        <aside class="bpjs-transparansi-samping">
            <section>
                <h3><i class="fa fa-file-pdf-o"></i> Unduh Dokumen Lengkap</h3>
                <p>Dokumen APBKal yang dapat diunduh.</p>
                @if ($dokumen->isEmpty())
                    <em>Belum ada dokumen yang tersedia.</em>
                @else
                    <ul>
                        @foreach ($dokumen as $berkas)
                            <li><a href="{{ $berkas['url'] }}">{{ $berkas['judul'] }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </section>
            <section class="is-hukum">
                <h3><i class="fa fa-lightbulb-o"></i> Dasar Hukum</h3>
                <p>Transparansi APBKal merupakan amanat dari:</p>
                <ul>
                    <li>UU No. 6 Tahun 2014 tentang Desa</li>
                    <li>Permendagri No. 20 Tahun 2018</li>
                    <li>UU No. 14 Tahun 2008 tentang KIP</li>
                </ul>
                <p>Warga berhak mengakses informasi keuangan Kalurahan Sindumartani.</p>
            </section>
        </aside>
    </div>
@endsection
