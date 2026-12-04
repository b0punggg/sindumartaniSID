<?php

defined('BASEPATH') || exit('No direct script access allowed');

use App\Libraries\SurveiKepuasan;
use Illuminate\Support\Facades\DB;

class Survei_masyarakat extends Web_Controller
{
    public function form()
    {
        $this->hak_akses_menu('form-survei-kepuasan-masyarakat');

        $isian = (array) $this->session->userdata('skm_input');
        $this->session->unset_userdata('skm_input');

        return view('theme::partials.survei.form', [
            'layanan' => SurveiKepuasan::layanan(),
            'kelamin' => SurveiKepuasan::kelamin(),
            'pendidikan' => SurveiKepuasan::pendidikan(),
            'unsur' => SurveiKepuasan::unsur(),
            'isian' => $isian,
        ]);
    }

    public function simpan(): void
    {
        $this->hak_akses_menu('form-survei-kepuasan-masyarakat');

        $post = $this->input->post();
        if (trim((string) ($post['situs'] ?? '')) !== '') {
            redirect_with('success', 'Terima kasih. Jawaban survei kepuasan masyarakat sudah tercatat.', 'form-survei-kepuasan-masyarakat');
        }

        $jenis = trim((string) ($post['jenis_layanan'] ?? ''));
        $umur = (int) ($post['umur'] ?? 0);
        $kelamin = trim((string) ($post['jenis_kelamin'] ?? ''));
        $pendidikan = trim((string) ($post['pendidikan'] ?? ''));
        $pekerjaan = trim(strip_tags((string) ($post['pekerjaan'] ?? '')));
        $saran = trim(strip_tags((string) ($post['saran'] ?? '')));
        $nilaiUnsur = [];

        $galat = '';
        if (! in_array($jenis, SurveiKepuasan::layanan(), true)) {
            $galat = 'Pilih jenis layanan.';
        } elseif ($umur < 10 || $umur > 120) {
            $galat = 'Isi umur antara 10 dan 120 tahun.';
        } elseif (! in_array($kelamin, SurveiKepuasan::kelamin(), true)) {
            $galat = 'Pilih jenis kelamin.';
        } elseif (! in_array($pendidikan, SurveiKepuasan::pendidikan(), true)) {
            $galat = 'Pilih pendidikan terakhir.';
        } elseif ($pekerjaan === '' || mb_strlen($pekerjaan) > 100) {
            $galat = 'Isi pekerjaan, paling banyak 100 karakter.';
        } elseif (mb_strlen($saran) > 1000) {
            $galat = 'Saran paling banyak 1000 karakter.';
        } else {
            foreach (SurveiKepuasan::unsur() as $item) {
                $nilai = (int) ($post[$item['kode']] ?? 0);
                if ($nilai < 1 || $nilai > 4) {
                    $galat = 'Lengkapi semua unsur pelayanan.';
                    break;
                }
                $nilaiUnsur[$item['kode']] = $nilai;
            }
        }

        if ($galat !== '') {
            set_session('skm_input', $post);
            redirect_with('error', $galat, 'form-survei-kepuasan-masyarakat');
        }

        DB::table('skm_jawaban')->insert([
            'config_id' => identitas('id'),
            'tahun' => (int) date('Y'),
            'jenis_layanan' => $jenis,
            'umur' => $umur,
            'jenis_kelamin' => $kelamin,
            'pendidikan' => $pendidikan,
            'pekerjaan' => $pekerjaan,
            'u1' => $nilaiUnsur['u1'],
            'u2' => $nilaiUnsur['u2'],
            'u3' => $nilaiUnsur['u3'],
            'u4' => $nilaiUnsur['u4'],
            'u5' => $nilaiUnsur['u5'],
            'u6' => $nilaiUnsur['u6'],
            'u7' => $nilaiUnsur['u7'],
            'u8' => $nilaiUnsur['u8'],
            'u9' => $nilaiUnsur['u9'],
            'saran' => $saran,
            'ip_address' => (string) $this->input->ip_address(),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        redirect_with('success', 'Terima kasih. Jawaban survei kepuasan masyarakat sudah tercatat.', 'hasil-survei-kepuasan-masyarakat');
    }

    public function hasil()
    {
        $this->hak_akses_menu('hasil-survei-kepuasan-masyarakat');

        $configId = (int) identitas('id');
        $tahunIni = (int) date('Y');
        $tahunData = DB::table('skm_jawaban')
            ->where('config_id', $configId)
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(static fn ($tahun) => (int) $tahun)
            ->all();
        $daftarTahun = array_values(array_unique(array_merge([$tahunIni], $tahunData)));
        rsort($daftarTahun);
        $tahun = (int) $this->input->get('tahun');
        if (! in_array($tahun, $daftarTahun, true)) {
            $tahun = $tahunIni;
        }

        return view('theme::partials.survei.hasil', [
            'tahun' => $tahun,
            'daftarTahun' => $daftarTahun,
            'ringkas' => SurveiKepuasan::ringkas($configId, $tahun),
            'poster' => [
                2024 => theme_asset('images/skm/tahun-2024.jpg'),
                2025 => theme_asset('images/skm/tahun-2025.jpg'),
            ],
        ]);
    }
}
