@extends('theme::layouts.full-content')

@section('content')
    <div class="bpjs-skm-form">
        @include('theme::commons.notifikasi')
        <p>Isi survei ini sesuai pelayanan yang baru saja Saudara terima di Kalurahan Sindumartani. Nama tidak diminta. Jawaban dipakai untuk menghitung nilai survei kepuasan masyarakat.</p>
        <form method="post" action="{{ site_url('form-survei-kepuasan-masyarakat') }}">
            <input type="hidden" name="{{ $ci->security->get_csrf_token_name() }}" value="{{ $ci->security->get_csrf_hash() }}">
            <div class="bpjs-skm-umpan" aria-hidden="true">
                <label for="situs">Situs</label>
                <input id="situs" name="situs" type="text" tabindex="-1" autocomplete="off">
            </div>
            <div>
                <label for="jenis_layanan">Jenis Layanan</label>
                <select id="jenis_layanan" name="jenis_layanan" required>
                    <option value="">-- Pilih Jenis Layanan --</option>
                    @foreach ($layanan as $pilihan)
                        <option value="{{ $pilihan }}" @selected(($isian['jenis_layanan'] ?? '') === $pilihan)>{{ $pilihan }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="umur">Umur</label>
                <input id="umur" name="umur" type="number" min="10" max="120" required value="{{ $isian['umur'] ?? '' }}">
            </div>
            <fieldset>
                <legend>Jenis Kelamin</legend>
                <div class="bpjs-skm-pilihan">
                    @foreach ($kelamin as $pilihan)
                        <label><input type="radio" name="jenis_kelamin" value="{{ $pilihan }}" required @checked(($isian['jenis_kelamin'] ?? '') === $pilihan)> {{ $pilihan }}</label>
                    @endforeach
                </div>
            </fieldset>
            <fieldset>
                <legend>Pendidikan Terakhir</legend>
                <div class="bpjs-skm-pilihan bpjs-skm-pilihan-kolom">
                    @foreach ($pendidikan as $pilihan)
                        <label><input type="radio" name="pendidikan" value="{{ $pilihan }}" required @checked(($isian['pendidikan'] ?? '') === $pilihan)> {{ $pilihan }}</label>
                    @endforeach
                </div>
            </fieldset>
            <div>
                <label for="pekerjaan">Pekerjaan</label>
                <input id="pekerjaan" name="pekerjaan" type="text" maxlength="100" required value="{{ $isian['pekerjaan'] ?? '' }}">
            </div>
            <h2>Unsur Pelayanan</h2>
            @foreach ($unsur as $item)
                <fieldset>
                    <legend>{{ $item['tanya'] }}</legend>
                    <div class="bpjs-skm-pilihan">
                        @foreach ($item['pilihan'] as $indeks => $pilihan)
                            <label>
                                <input type="radio" name="{{ $item['kode'] }}" value="{{ $indeks + 1 }}" required @checked((string) ($isian[$item['kode']] ?? '') === (string) ($indeks + 1))>
                                {{ $pilihan }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
            <div>
                <label for="saran">Saran dan Masukan</label>
                <textarea id="saran" name="saran" rows="4" maxlength="1000">{{ $isian['saran'] ?? '' }}</textarea>
            </div>
            <button type="submit">Kirim</button>
        </form>
    </div>
@endsection
