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

class LkkLama
{
    private const API = 'https://sindumartanisid.slemankab.go.id/home/wp-json/wp/v2/pages';

    private const SUMBER = [
        'data-pkk'      => 'PKK',
        'data-lpmkal'   => 'LPMKal',
        '2025-2030'     => 'Karang Taruna',
        'data-posyandu' => 'Posyandu',
    ];

    public function daftar(): array
    {
        $tersimpan = cache()->get('lkk-lama.gabungan');
        if (is_array($tersimpan)) {
            return $tersimpan;
        }

        $hasil = $this->kumpulkan();
        if ($hasil !== []) {
            cache()->put('lkk-lama.gabungan', $hasil, 1800);
        }

        return $hasil;
    }

    private function kumpulkan(): array
    {
        $daftar = [];
        $sudah = [];
        foreach (self::SUMBER as $slug => $lembaga) {
            foreach ($this->baris($this->halaman($slug), $lembaga) as $item) {
                if (isset($sudah[$item['url']])) {
                    continue;
                }
                $sudah[$item['url']] = true;
                $daftar[] = $item;
            }
        }

        usort($daftar, static function (array $a, array $b): int {
            $tahun = ((int) $b['urut']) <=> ((int) $a['urut']);
            if ($tahun !== 0) {
                return $tahun;
            }

            return strcmp($a['lembaga'], $b['lembaga']) ?: strcmp($a['nama'], $b['nama']);
        });

        return $daftar;
    }

    private function halaman(string $slug): string
    {
        try {
            $respon = Http::timeout(15)->acceptJson()->get(self::API, [
                'slug'    => $slug,
                '_fields' => 'content',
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

    private function baris(string $html, string $lembaga): array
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
            $nama = trim(html_entity_decode($tautan?->textContent ?? '', ENT_QUOTES, 'UTF-8'));
            $url = html_entity_decode($tautan?->getAttribute('href') ?? '', ENT_QUOTES, 'UTF-8');
            $periode = $this->bersihkan(html_entity_decode($sel[1]->textContent ?? '', ENT_QUOTES, 'UTF-8'));
            $status = strtoupper($this->bersihkan(html_entity_decode($sel[2]->textContent ?? '', ENT_QUOTES, 'UTF-8')));
            if ($nama === '' || ! $this->tautanAman($url)) {
                continue;
            }
            if (! in_array($status, ['AKTIF', 'PURNA'], true)) {
                $status = '';
            }
            if ($periode === '' || strcasecmp($periode, 'tahun') === 0) {
                $periode = '–';
            }

            $hasil[] = [
                'nama'    => $nama,
                'url'     => $url,
                'lembaga' => $lembaga,
                'tahun'   => $periode,
                'status'  => $status !== '' ? $status : '–',
                'urut'    => $this->urut($periode),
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

    private function bersihkan(string $teks): string
    {
        $teks = preg_replace('/\s+/u', ' ', trim($teks)) ?? '';

        return $teks === '-' ? '–' : $teks;
    }

    private function urut(string $periode): int
    {
        if (preg_match('/(20\d{2})/', $periode, $cocok)) {
            return (int) $cocok[1];
        }

        return 0;
    }
}
