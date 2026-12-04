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

use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;

class BeritaLama
{
    private const API = 'https://sindumartanisid.slemankab.go.id/home/wp-json/wp/v2/posts';

    private const KATEGORI = 2;

    public function daftar(int $lewati, int $jumlah): array
    {
        $hasil = $this->minta([
            'categories' => self::KATEGORI,
            'offset'     => max(0, $lewati),
            'per_page'   => max(1, $jumlah),
            '_embed'     => 1,
        ]);

        return [
            'total' => $hasil['total'],
            'data'  => array_map(fn (array $post): array => $this->susun($post), $hasil['posts']),
        ];
    }

    public function satu(string $slug): ?array
    {
        $slug = trim($slug);
        if ($slug === '' || ! preg_match('/^[a-z0-9\-]+$/i', $slug)) {
            return null;
        }

        $hasil = $this->minta([
            'slug'   => $slug,
            '_embed' => 1,
        ]);
        $post = $hasil['posts'][0] ?? null;
        if (! is_array($post) || ! in_array(self::KATEGORI, $post['categories'] ?? [], true)) {
            return null;
        }

        return $this->susun($post, true);
    }

    private function minta(array $query): array
    {
        $kunci = 'berita-lama.' . md5(json_encode($query));
        $tersimpan = cache()->get($kunci);
        if (is_array($tersimpan)) {
            return $tersimpan;
        }

        try {
            $respon = Http::timeout(12)->acceptJson()->get(self::API, $query);
            if (! $respon->successful()) {
                return ['total' => 0, 'posts' => []];
            }
            $hasil = [
                'total' => (int) $respon->header('X-WP-Total'),
                'posts' => $respon->json() ?: [],
            ];
            cache()->put($kunci, $hasil, 1800);

            return $hasil;
        } catch (Throwable $e) {
            log_message('error', $e->getMessage());

            return ['total' => 0, 'posts' => []];
        }
    }

    private function susun(array $post, bool $lengkap = false): array
    {
        $saat  = Carbon::parse($post['date'] ?? 'now');
        $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $media = $post['_embedded']['wp:featuredmedia'][0] ?? [];
        $gambar = $media['media_details']['sizes']['large']['source_url']
            ?? $media['source_url']
            ?? null;

        $hasil = [
            'judul'    => html_entity_decode(strip_tags($post['title']['rendered'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'url'      => site_url('berita/' . ($post['slug'] ?? '')),
            'tanggal'  => $saat->day . ' ' . $bulan[$saat->month] . ' ' . $saat->year,
            'kategori' => 'Berita',
            'gambar'   => $gambar,
            'saat'     => $saat->toDateTimeString(),
        ];
        if ($lengkap) {
            $hasil['isi'] = $this->bersihkan((string) ($post['content']['rendered'] ?? ''));
        }

        return $hasil;
    }

    private function bersihkan(string $html): string
    {
        $html = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html) ?? '';
        $html = preg_replace('#<iframe\b[^>]*>.*?</iframe>#is', '', $html) ?? '';
        $html = preg_replace('#\s+on\w+\s*=\s*(["\']).*?\1#i', '', $html) ?? '';

        return $html;
    }
}
