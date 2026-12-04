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
use DOMXPath;
use Illuminate\Support\Facades\Http;
use Throwable;

class ProdukHukumLama
{
    private const API = 'https://sindumartanisid.slemankab.go.id/home/wp-json/wp/v2/pages';

    private const HUKUM = 'https://sidasembada.slemankab.go.id/api/v1/laws/';

    private const BERKAS = 'https://sidasembada.slemankab.go.id/proxy-pdf';

    private const PENYEWA = 'sindumartanisid.slemankab.go.id';

    private const SLUG_INDUK = 'produk-hukum-2';

    public function daftar(): array
    {
        $tersimpan = cache()->get('produk-hukum-lama.gabungan');
        if (is_array($tersimpan)) {
            return $tersimpan;
        }

        $hasil = $this->kumpulkan();
        if ($hasil !== []) {
            cache()->put('produk-hukum-lama.gabungan', $hasil, 1800);
        }

        return $hasil;
    }

    private function kumpulkan(): array
    {
        $daftar = [];
        $sudah = [];
        $indeks = [];
        foreach ($this->tautanTahun($this->halaman(self::SLUG_INDUK)) as $satu) {
            foreach ($this->baris($this->halaman($satu)) as $item) {
                $this->tambah($daftar, $sudah, $indeks, $item);
            }
        }
        foreach ($this->hukumSid() as $item) {
            $this->tambah($daftar, $sudah, $indeks, $item, true);
        }

        usort($daftar, static fn (array $a, array $b): int => ((int) $b['tahun']) <=> ((int) $a['tahun']));

        return $daftar;
    }

    private function tambah(array &$daftar, array &$sudah, array &$indeks, array $item, bool $utamakan = false): void
    {
        $kunci = $this->kunci($item);
        if ($kunci !== '' && isset($indeks[$kunci])) {
            if ($utamakan) {
                $daftar[$indeks[$kunci]]['nama'] = $item['nama'];
                $daftar[$indeks[$kunci]]['url'] = $item['url'];
            }

            return;
        }
        if (isset($sudah[$item['url']])) {
            return;
        }

        $sudah[$item['url']] = true;
        $posisi = count($daftar);
        $daftar[] = $item;
        if ($kunci !== '') {
            $indeks[$kunci] = $posisi;
        }
    }

    private function hukumSid(): array
    {
        $hasil = [];
        $url = self::HUKUM . '?page=1&tenant_slug=' . rawurlencode(self::PENYEWA);
        for ($halaman = 0; $halaman < 30 && $url !== ''; $halaman++) {
            $data = $this->json($url);
            if (! is_array($data)) {
                break;
            }
            foreach ($data['results'] ?? [] as $baris) {
                if (! is_array($baris)) {
                    continue;
                }
                $item = $this->susunHukum($baris);
                if ($item) {
                    $hasil[] = $item;
                }
            }
            $berikut = (string) ($data['next'] ?? '');
            $url = str_starts_with($berikut, self::HUKUM) ? $berikut : '';
        }

        return $hasil;
    }

    private function susunHukum(array $baris): ?array
    {
        if (($baris['privacy'] ?? 'public') !== 'public') {
            return null;
        }
        $jenis = $this->jenis((string) ($baris['jenis'] ?? ''));
        if (! in_array($jenis, ['Peraturan Lurah', 'Peraturan Kalurahan'], true)) {
            return null;
        }
        $tahun = (string) ($baris['tahun'] ?? '');
        $nama = trim(html_entity_decode((string) ($baris['title'] ?? ''), ENT_QUOTES, 'UTF-8'));
        $berkas = $baris['latest']['files'][0]['download_url'] ?? '';
        if ($nama === '' || ! preg_match('/^\d{4}$/', $tahun) || ! is_string($berkas) || ! str_starts_with($berkas, '/media/')) {
            return null;
        }

        return [
            'nama'  => $nama,
            'url'   => self::BERKAS . $berkas . '/',
            'jenis' => $jenis,
            'tahun' => $tahun,
            'nomor' => (string) ($baris['nomor_peraturan'] ?? ''),
        ];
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

    private function kunci(array $item): string
    {
        $nomor = trim((string) ($item['nomor'] ?? ''));
        if ($nomor === '') {
            $nomor = $this->nomor($item['nama']);
        }
        if ($nomor === '') {
            return '';
        }

        return strtolower($item['jenis']) . '|' . $item['tahun'] . '|' . str_replace(',', '.', $nomor);
    }

    private function nomor(string $judul): string
    {
        if (preg_match('/(?:no\.?|nomor)\s*(\d+(?:[.,]\d+)?)/i', $judul, $cocok)) {
            return str_replace(',', '.', $cocok[1]);
        }

        return '';
    }

    private function halaman(string $slug): string
    {
        try {
            $respon = Http::timeout(15)->acceptJson()->get(self::API, [
                'slug'    => $slug,
                '_fields' => 'content,slug',
            ]);
            if (! $respon->successful()) {
                return '';
            }

            return (string) ($respon->json()[0]['content']['rendered'] ?? '');
        } catch (Throwable $e) {
            log_message('error', $e->getMessage());

            return '';
        }
    }

    private function tautanTahun(string $html): array
    {
        $slug = [];
        foreach ($this->tautan($html) as $tautan) {
            $tahun = trim(preg_replace('/\s+/', '', $tautan['teks']) ?? '');
            if (! preg_match('/^20\d{2}$/', $tahun)) {
                continue;
            }
            if (! preg_match('#^https://sindumartanisid\.slemankab\.go\.id/home/([a-z0-9\-]+)/?$#i', $tautan['href'], $cocok)) {
                continue;
            }
            if ($cocok[1] === self::SLUG_INDUK || in_array($cocok[1], $slug, true)) {
                continue;
            }
            $slug[] = $cocok[1];
        }

        return $slug;
    }

    private function baris(string $html): array
    {
        if ($html === '') {
            return [];
        }

        $dokumen = $this->dokumen($html);
        if (! $dokumen) {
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
            $judul = trim(html_entity_decode($tautan?->textContent ?? '', ENT_QUOTES, 'UTF-8'));
            $url = html_entity_decode($tautan?->getAttribute('href') ?? '', ENT_QUOTES, 'UTF-8');
            $jenis = trim(html_entity_decode($sel[1]->textContent ?? '', ENT_QUOTES, 'UTF-8'));
            $tahun = trim($sel[2]->textContent ?? '');
            if ($judul === '' || $jenis === '' || ! preg_match('/^\d{4}$/', $tahun) || ! $this->tautanAman($url)) {
                continue;
            }

            $hasil[] = [
                'nama'  => $judul,
                'url'   => $url,
                'jenis' => $this->jenis($jenis),
                'tahun' => $tahun,
            ];
        }

        return $hasil;
    }

    private function tautan(string $html): array
    {
        $dokumen = $this->dokumen($html);
        if (! $dokumen) {
            return [];
        }

        $hasil = [];
        foreach ((new DOMXPath($dokumen))->query('//a[@href]') ?: [] as $tautan) {
            $hasil[] = [
                'href' => html_entity_decode($tautan->getAttribute('href'), ENT_QUOTES, 'UTF-8'),
                'teks' => html_entity_decode($tautan->textContent ?? '', ENT_QUOTES, 'UTF-8'),
            ];
        }

        return $hasil;
    }

    private function dokumen(string $html): ?DOMDocument
    {
        $html = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html) ?? '';
        $dokumen = new DOMDocument();
        $sebelum = libxml_use_internal_errors(true);
        $berhasil = $dokumen->loadHTML('<?xml encoding="utf-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($sebelum);

        return $berhasil ? $dokumen : null;
    }

    private function tautanAman(string $url): bool
    {
        return (bool) preg_match('#^https://(?:sindumartanisid\.slemankab\.go\.id|sidasembada\.slemankab\.go\.id|drive\.google\.com)/#i', $url);
    }

    private function jenis(string $jenis): string
    {
        $kunci = strtolower(trim(preg_replace('/\s+/', ' ', $jenis) ?? ''));

        return match ($kunci) {
            'peraturan lurah' => 'Peraturan Lurah',
            'peraturan kalurahan' => 'Peraturan Kalurahan',
            default => $jenis,
        };
    }
}
