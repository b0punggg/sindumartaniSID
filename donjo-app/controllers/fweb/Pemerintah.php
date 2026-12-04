<?php

/*
 *
 * File ini bagian dari:
 *
 * OpenSID
 *
 * Sistem informasi desa sumber terbuka untuk memajukan desa
 *
 * Aplikasi dan source code ini dirilis berdasarkan lisensi GPL V3
 *
 * Hak Cipta 2009 - 2015 Combine Resource Institution (http://lumbungkomunitas.net/)
 * Hak Cipta 2016 - 2025 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 *
 * Dengan ini diberikan izin, secara gratis, kepada siapa pun yang mendapatkan salinan
 * dari perangkat lunak ini dan file dokumentasi terkait ("Aplikasi Ini"), untuk diperlakukan
 * tanpa batasan, termasuk hak untuk menggunakan, menyalin, mengubah dan/atau mendistribusikan,
 * asal tunduk pada syarat berikut:
 *
 * Pemberitahuan hak cipta di atas dan pemberitahuan izin ini harus disertakan dalam
 * setiap salinan atau bagian penting Aplikasi Ini. Barang siapa yang menghapus atau menghilangkan
 * pemberitahuan ini melanggar ketentuan lisensi Aplikasi Ini.
 *
 * PERANGKAT LUNAK INI DISEDIAKAN "SEBAGAIMANA ADANYA", TANPA JAMINAN APA PUN, BAIK TERSURAT MAUPUN
 * TERSIRAT. PENULIS ATAU PEMEGANG HAK CIPTA SAMA SEKALI TIDAK BERTANGGUNG JAWAB ATAS KLAIM, KERUSAKAN ATAU
 * KEWAJIBAN APAPUN ATAS PENGGUNAAN ATAU LAINNYA TERKAIT APLIKASI INI.
 *
 * @package   OpenSID
 * @author    Tim Pengembang OpenDesa
 * @copyright Hak Cipta 2009 - 2015 Combine Resource Institution (http://lumbungkomunitas.net/)
 * @copyright Hak Cipta 2016 - 2025 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license   http://www.gnu.org/licenses/gpl.html GPL V3
 * @link      https://github.com/OpenSID/OpenSID
 *
 */

defined('BASEPATH') || exit('No direct script access allowed');

class Pemerintah extends Web_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->hak_akses_menu('pemerintah');
    }

    public function index()
    {
        $configId = identitas('id');
        $hariIni = \Carbon\Carbon::now();
        $rekamHadir = DB::table('kehadiran_perangkat_desa')
            ->where('config_id', $configId)
            ->where('tanggal', $hariIni->toDateString())
            ->orderByDesc('id')
            ->get(['pamong_id', 'status_kehadiran'])
            ->unique('pamong_id')
            ->keyBy('pamong_id');
        $sebutanKepala = ucwords((string) setting('sebutan_kepala_desa'));
        $aparatur = DB::table('tweb_desa_pamong as pamong')
            ->leftJoin('tweb_penduduk as penduduk', 'penduduk.id', '=', 'pamong.id_pend')
            ->leftJoin('ref_jabatan as jabatan', 'jabatan.id', '=', 'pamong.jabatan_id')
            ->where('pamong.config_id', $configId)
            ->where('pamong.pamong_status', 1)
            ->orderBy('pamong.urut')
            ->get([
                'pamong.pamong_id',
                'pamong.pamong_nama',
                'pamong.foto',
                'pamong.pamong_sex',
                'pamong.kehadiran',
                'penduduk.nama as nama_penduduk',
                'penduduk.foto as foto_penduduk',
                'penduduk.sex as sex_penduduk',
                'jabatan.nama as nama_jabatan',
                'jabatan.jenis',
            ])
            ->map(static function ($baris) use ($rekamHadir, $sebutanKepala) {
                $nama = trim((string) ($baris->nama_penduduk ?: $baris->pamong_nama));
                if ($nama === '') {
                    return null;
                }
                $berkas = '';
                foreach ([(string) $baris->foto, (string) $baris->foto_penduduk] as $calon) {
                    if ($calon !== '' && is_file(FCPATH . LOKASI_USER_PICT . $calon)) {
                        $berkas = $calon;
                        break;
                    }
                }
                $sex = (string) ($baris->sex_penduduk ?: $baris->pamong_sex ?: 1);
                $jabatan = trim((string) $baris->nama_jabatan);
                $kepala = (int) $baris->jenis === 1;
                if ($kepala) {
                    $jabatan = strtolower((string) setting('sebutan_desa')) === 'kalurahan' ? 'Lurah' : ($sebutanKepala !== '' ? $sebutanKepala : 'Kepala Desa');
                } elseif ($jabatan === '') {
                    $jabatan = 'Staf';
                }
                $status = '';
                $kelas = '';
                if ((int) $baris->kehadiran === 1) {
                    $kode = strtolower((string) ($rekamHadir->get($baris->pamong_id)->status_kehadiran ?? ''));
                    if ($kode === 'hadir') {
                        $status = 'Hadir';
                        $kelas = 'is-hadir';
                    } elseif ($kode !== '') {
                        $status = ucwords($kode);
                        $kelas = 'is-lain';
                    } else {
                        $status = 'Belum Rekam Kehadiran';
                        $kelas = 'is-kosong';
                    }
                }

                return [
                    'id'      => (int) $baris->pamong_id,
                    'nama'    => $nama,
                    'jabatan' => $jabatan,
                    'foto'    => AmbilFoto($berkas !== '' ? $berkas : null, '', $sex),
                    'kepala'  => $kepala,
                    'status'  => $status,
                    'kelas'   => $kelas,
                ];
            })
            ->filter()
            ->values();
        $lurah = $aparatur->firstWhere('kepala', true);
        if ($lurah) {
            $aparatur = collect([$lurah])->concat($aparatur->reject(static fn ($orang) => $orang['id'] === $lurah['id']))->values();
        }
        $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        return view('theme::partials.pemerintah.index', [
            'aparatur' => $aparatur,
            'tanggal'  => $hari[$hariIni->dayOfWeek] . ', ' . $hariIni->day . ' ' . $bulan[$hariIni->month] . ' ' . $hariIni->year,
        ]);
    }
}
