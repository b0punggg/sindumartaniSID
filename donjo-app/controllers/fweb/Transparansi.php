<?php

defined('BASEPATH') || exit('No direct script access allowed');

use App\Models\Artikel;
use App\Models\Keuangan;

class Transparansi extends Web_Controller
{
    public function index()
    {
        $this->hak_akses_menu('transparansi');

        $daftarTahun = Keuangan::tahunAnggaran()->pluck('tahun')->map(static fn ($tahun) => (int) $tahun)->all();
        if ($daftarTahun === []) {
            $daftarTahun = [(int) (setting('apbdes_tahun') ?: date('Y'))];
        }

        $tahun = (int) $this->input->get('tahun');
        if (! in_array($tahun, $daftarTahun, true)) {
            $tahun = $daftarTahun[0];
        }

        $akun = Keuangan::query()->where('tahun', $tahun)->get(['template_uuid', 'anggaran']);
        $nominal = static function (string $kode) use ($akun): float {
            $tepat = $akun->firstWhere('template_uuid', $kode);
            if ($tepat) {
                return (float) $tepat->anggaran;
            }

            return (float) $akun
                ->filter(static fn ($baris) => str_starts_with((string) $baris->template_uuid, $kode . '.'))
                ->sum('anggaran');
        };

        $kelompok = static function (array $daftar, float $total) use ($nominal): array {
            $hasil = [];
            foreach ($daftar as $nama => $kode) {
                $jumlah = 0.0;
                foreach ((array) $kode as $satuKode) {
                    $jumlah += $nominal($satuKode);
                }
                $persen = $total > 0 ? ($jumlah / $total) * 100 : 0;
                $hasil[] = [
                    'nama' => $nama,
                    'jumlah' => $jumlah,
                    'rupiah' => 'Rp ' . number_format($jumlah, 0, ',', '.'),
                    'persen' => $persen,
                    'persenTampil' => number_format($persen, 1, ',', '.'),
                ];
            }

            return $hasil;
        };

        $pendapatan = $nominal('4');
        $belanja = $nominal('5');
        $pembiayaan = $nominal('6.1') - $nominal('6.2');
        $persenBelanja = $pendapatan > 0 ? ($belanja / $pendapatan) * 100 : 0;

        $dokumen = Artikel::query()
            ->where('enabled', 1)
            ->where('dokumen', '!=', '')
            ->where('judul', 'like', '%APB%')
            ->orderByDesc('tgl_upload')
            ->get(['id', 'judul', 'dokumen'])
            ->filter(static fn ($tulisan) => is_file(FCPATH . LOKASI_DOKUMEN . $tulisan->dokumen))
            ->map(static fn ($tulisan) => [
                'judul' => $tulisan->judul,
                'url' => ci_route('first.unduh_dokumen_artikel', $tulisan->id),
            ])
            ->values();

        return view('theme::partials.transparansi.index', [
            'tahun' => $tahun,
            'daftarTahun' => $daftarTahun,
            'pendapatan' => 'Rp ' . number_format($pendapatan, 0, ',', '.'),
            'belanja' => 'Rp ' . number_format($belanja, 0, ',', '.'),
            'pembiayaan' => 'Rp ' . number_format($pembiayaan, 0, ',', '.'),
            'catatanBelanja' => $pendapatan > 0
                ? number_format($persenBelanja, 1, ',', '.') . '% dari pendapatan'
                : 'Anggaran belanja',
            'rincianPendapatan' => $kelompok([
                'Dana Desa' => '4.2.1',
                'Alokasi Dana Desa' => '4.2.3',
                'PADes' => '4.1',
                'Bagi Hasil' => '4.2.2',
                'Bantuan' => ['4.2.4', '4.2.5'],
                'Lain-lain' => '4.3',
            ], $pendapatan),
            'rincianBelanja' => $kelompok([
                'Pelaksanaan Pembangunan' => '5.2',
                'Penyelenggaraan Pemerintahan' => '5.1',
                'Pembinaan Kemasyarakatan' => '5.3',
                'Pemberdayaan Masyarakat' => '5.4',
                'Penanggulangan Bencana' => '5.5',
            ], $belanja),
            'kosong' => $pendapatan <= 0 && $belanja <= 0 && $pembiayaan == 0.0,
            'dokumen' => $dokumen,
        ]);
    }
}
