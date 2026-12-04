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

namespace App\Services;

use DOMDocument;
use Illuminate\Support\Facades\Http;
use Throwable;

class LaporanLama
{
    private const API = 'https://sidasembada.slemankab.go.id/api/v1/reports/';

    private const HALAMAN = 'https://sindumartanisid.slemankab.go.id/home/wp-json/wp/v2/pages';

    private const BERKAS = 'https://sidasembada.slemankab.go.id/proxy-pdf';

    private const PENYEWA = 'sindumartanisid.slemankab.go.id';

    public function daftar(): array
    {
        $tersimpan = cache()->get('laporan-lama.gabungan');
        if (is_array($tersimpan)) {
            return $tersimpan;
        }

        $hasil = $this->kumpulkan();
        if ($hasil !== []) {
            cache()->put('laporan-lama.gabungan', $hasil, 1800);
        }

        return $hasil;
    }

    private function kumpulkan(): array
    {
        $daftar = [];
        $sudah = [];
        $url = self::API . '?page=1&tenant_slug=' . rawurlencode(self::PENYEWA);
        for ($halaman = 0; $halaman < 30 && $url !== ''; $halaman++) {
            $data = $this->json($url);
            if (! is_array($data)) {
                break;
            }
            foreach ($data['results'] ?? [] as $baris) {
                if (! is_array($baris)) {
                    continue;
                }
                foreach ($this->susun($baris) as $item) {
                    if (isset($sudah[$item['url']])) {
                        continue;
                    }
                    $sudah[$item['url']] = true;
                    $daftar[] = $item;
                }
            }
            $berikut = (string) ($data['next'] ?? '');
            $url = str_starts_with($berikut, self::API) ? $berikut : '';
        }
        foreach ($this->sakip() as $item) {
            if (isset($sudah[$item['url']])) {
                continue;
            }
            $sudah[$item['url']] = true;
            $daftar[] = $item;
        }

        usort($daftar, static fn (array $a, array $b): int => ((int) $b['tahun']) <=> ((int) $a['tahun']));

        return $daftar;
    }

    private function susun(array $baris): array
    {
        if (($baris['privacy'] ?? 'public') !== 'public') {
            return [];
        }
        $nama = trim(html_entity_decode((string) ($baris['title'] ?? $baris['judul'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $tahun = $this->tahun((string) ($baris['doc_date'] ?? $baris['date'] ?? $baris['tanggal'] ?? ''));
        if ($nama === '' || $tahun === '') {
            return [];
        }

        $berkas = $baris['latest']['files'] ?? [];
        if (! is_array($berkas)) {
            return [];
        }

        $hasil = [];
        foreach ($berkas as $file) {
            if (! is_array($file)) {
                continue;
            }
            $jalur = (string) ($file['download_url'] ?? '');
            if (! str_starts_with($jalur, '/media/')) {
                continue;
            }
            $judul = $nama;
            if (count($berkas) > 1) {
                $berkasNama = trim((string) ($file['original_filename'] ?? ''));
                if ($berkasNama !== '') {
                    $judul .= ' — ' . $berkasNama;
                }
            }
            $hasil[] = [
                'nama'  => $judul,
                'url'   => self::BERKAS . $jalur . '/',
                'jenis' => $this->jenis($baris),
                'tahun' => $tahun,
            ];
        }

        return $hasil;
    }

    private function jenis(array $baris): string
    {
        $kategori = $baris['category'] ?? null;
        $nama = '';
        if (is_array($kategori)) {
            $nama = (string) ($kategori['name'] ?? '');
        } elseif (is_string($kategori)) {
            $nama = $kategori;
        }
        if ($nama === '') {
            $nama = (string) ($baris['category_name'] ?? $baris['kategori'] ?? '');
        }
        $nama = trim(html_entity_decode($nama, ENT_QUOTES, 'UTF-8'));

        return $nama !== '' ? $nama : 'Laporan';
    }

    private function sakip(): array
    {
        $html = '';
        try {
            $respon = Http::timeout(15)->acceptJson()->get(self::HALAMAN, [
                'slug'    => 'sakip',
                '_fields' => 'content',
            ]);
            if ($respon->successful()) {
                $html = (string) ($respon->json()[0]['content']['rendered'] ?? '');
            }
        } catch (Throwable $e) {
            log_message('error', $e->getMessage());
        }
        if ($html === '') {
            return [];
        }

        $html = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html) ?? '';
        $dokumen = new DOMDocument();
        $sebelum = libxml_use_internal_errors(true);
        $berhasil = $dokumen->loadHTML('<?xml encoding="utf-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($sebelum);
        if (! $berhasil) {
            return [];
        }

        $hasil = [];
        foreach ($dokumen->getElementsByTagName('tr') as $baris) {
            $sel = [];
            foreach ($baris->childNodes as $anak) {
                if ($anak->nodeName === 'td') {
                    $sel[] = $anak;
                }
            }
            if (count($sel) < 3) {
                continue;
            }
            $tautan = $sel[0]->getElementsByTagName('a')->item(0);
            $nama = trim(html_entity_decode($tautan?->textContent ?? '', ENT_QUOTES, 'UTF-8'));
            $url = html_entity_decode($tautan?->getAttribute('href') ?? '', ENT_QUOTES, 'UTF-8');
            $jenis = trim(html_entity_decode($sel[1]->textContent ?? '', ENT_QUOTES, 'UTF-8'));
            $tahun = trim($sel[2]->textContent ?? '');
            if ($nama === '' || ! preg_match('/^\d{4}$/', $tahun) || ! preg_match('#^https://sindumartanisid\.slemankab\.go\.id/#i', $url)) {
                continue;
            }
            $hasil[] = [
                'nama'  => $nama,
                'url'   => $url,
                'jenis' => strcasecmp($jenis, 'laporan') === 0 ? 'Laporan' : ($jenis !== '' ? $jenis : 'Laporan'),
                'tahun' => $tahun,
            ];
        }

        return $hasil;
    }

    private function tahun(string $tanggal): string
    {
        return preg_match('/^(20\d{2})/', $tanggal, $cocok) ? $cocok[1] : '';
    }

    private function json(string $url): ?array
    {
        try {
            $respon = Http::timeout(15)->acceptJson()->get($url);
            if (! $respon->successful()) {
                return null;
            }
            $data = $respon->json();

            return is_array($data) ? $data : null;
        } catch (Throwable $e) {
            log_message('error', $e->getMessage());

            return null;
        }
    }
}
