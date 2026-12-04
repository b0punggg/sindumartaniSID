@extends('theme::layouts.full-content')

@section('content')
    <div class="bpjs-permohonan">
        @include('theme::commons.notifikasi')
        <h4 style="text-align:center;"><strong>Hak-hak Pemohon Informasi Berdasarkan Undang-Undang Nomor 14 Tahun 2008 tentang Keterbukaan Informasi Publik</strong></h4>

<ol type="I">
  <li>
    <strong>Pemohon Informasi berhak untuk meminta seluruh informasi yang berada di Badan Publik kecuali</strong>
    (a) informasi yang apabila dibuka dan diberikan kepada pemohon informasi dapat: Menghambat proses penegakan hukum; Menganggu kepentingan perlindungan hak atas kekayaan intelektual dan perlindungan dari persaingan usaha tidak sehat; Membahayakan pertahanan dan keamanan Negara; Mengungkap kekayaan alam Indonesia; Merugikan ketahanan ekonomi nasional; Merugikan kepentingan hubungan luar negeri; Mengungkap isi akta otentik yang bersifat pribadi dan kemauan terakhir ataupun wasiat seseorang; Mengungkap rahasia pribadi; Memorandum atau surat-surat antar Badan Publik atau intra Badan Publik yang menurut sifatnya dirahasiakan kecuali atas putusan Komisi Informasi atau Pengadilan; Informasi yang tidak boleh diungkapkan berdasarkan Undang- undang. (b) Badan Publik juga dapat tidak memberikan informasi yang belum dikuasai atau didokumentasikan.
  </li>
  <li>
    <strong>PASTIKAN ANDA MENDAPAT TANDA BUKTI PERMOHONAN INFORMASI BERUPA NOMOR PENDAFTARAN KE PETUGAS INFORMASI/PPID.</strong>
    Bila tanda bukti permohonan informasi tidak diberikan, tanyakan kepada petugas informasi alasannya, mungkin permintaan informasi anda kurang lengkap.
  </li>
  <li>
    Pemohon Informasi berhak mendapatkan <strong>pemberitahuan tertulis</strong> tentang diterima atau tidaknya permohonan informasi dalam jangka waktu <strong>10 (sepuluh) hari kerja</strong> sejak diterimanya permohonan informasi oleh Badan Publik. Badan Publik dapat memperpanjang waktu untuk memberi jawaban tertulis <strong>1×7 hari kerja</strong>, dalam hal: informasi yang diminta belum dikuasai/didokumentasikan/belum dapat diputuskan apakah informasi yang diminta termasuk informasi yang dikecualikan atau tidak.
  </li>
  <li>
    <strong>Biaya</strong> penggandaan dan pengiriman salinan informasi publik dibebankan kepada pemohon informasi publik (Peraturan Bupati Sleman Nomor 9 Tahun 2017 tentang Pedoman Pengelolaan Informasi Publik)
  </li>
  <li>
    Apabila <strong>Pemohon Informasi tidak puas dengan keputusan Badan Publik (misal: menolak permintaan Anda atau memberikan hanya sebagian yang diminta),</strong> maka pemohon informasi dapat mengajukan <strong>keberatan</strong> kepada <strong>atasan PPID</strong> dalam jangka waktu <strong>30 (tigapuluh) hari kerja</strong> sejak permohonan informasi ditolak/ditemukannya alasan keberatan lainnya. Atasan PPID wajib memberikan tanggapan tertulis atas keberatan yang diajukan Pemohon Informasi selambat-lambatnya <strong>30 (tiga puluh) hari kerja</strong> sejak diterima/dicatatnya pengajuan keberatan dalam register keberatan.
  </li>
  <li>
    Apabila Pemohon Informasi tidak puas dengan keputusan Atasan PPID, maka pemohon informasi dapat mengajukan <strong>keberatan</strong> kepada <strong>Komisi Informasi</strong> dalam jangka waktu <strong>14 (empatbelas) hari kerja</strong> sejak diterimanya keputusan atasan PPID oleh Pemohon Informasi Publik.
  </li>
</ol>

<hr>

<p>Isi formulir ini untuk meminta informasi publik kepada PPID Kalurahan Sindumartani. Permohonan dilayani Senin-Jumat pukul 08.00-14.30 WIB. Sabtu, Minggu, dan hari libur Nasional kantor tutup.</p>
        <form method="post" action="{{ site_url('permohonan-informasi') }}">
            <input type="hidden" name="{{ $ci->security->get_csrf_token_name() }}" value="{{ $ci->security->get_csrf_hash() }}">
            <div>
                <label for="nama">Nama</label>
                <input id="nama" name="nama" type="text" maxlength="100" required value="{{ old('nama') }}">
            </div>
            <div>
                <label for="telepon">Telepon</label>
                <input id="telepon" name="telepon" type="text" maxlength="20" value="{{ old('telepon') }}">
            </div>
            <div>
                <label for="email">Email</label>
                <input id="email" name="email" type="email" maxlength="100" value="{{ old('email') }}">
            </div>
            <div>
                <label for="isi">Informasi yang diminta</label>
                <textarea id="isi" name="isi" rows="6" required>{{ old('isi') }}</textarea>
            </div>
            <button type="submit">Kirim permohonan</button>
        </form>
    </div>
@endsection
