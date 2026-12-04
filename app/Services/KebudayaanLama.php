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

use Illuminate\Support\Facades\Http;
use Throwable;

class KebudayaanLama
{
    private const UMPAN = 'https://sindumartanisid.slemankab.go.id/home/data-kebudayaan/feed/';

    public function daftar(): array
    {
        $tersimpan = cache()->get('kebudayaan-lama.daftar');
        if (is_array($tersimpan)) {
            return $this->beriKategori($tersimpan);
        }

        $daftar = $this->kumpulkan();
        if ($daftar !== []) {
            cache()->put('kebudayaan-lama.daftar', $daftar, 1800);
        }

        return $this->beriKategori($daftar);
    }

    private function beriKategori(array $daftar): array
    {
        $kelompok = [
            'adat-istiadat' => ['upacara-bangun-rumah', 'tirakatan', 'sedekahan', 'wiwitan', 'sadranan', 'merti-dusun', '693', 'sadranan-nyi-beruk-padukuhan-tambakan'],
            'bahasa' => ['bahasa'],
            'manuskrip' => ['maklumat-no-5-th-1948-pemerintah-daerah-istimewa-negara-republik-indonesia-jogjakarta-kasultanan-dan-paku-alaman'],
            'olah-raga-tradisional' => ['jemparingan', 'pencak-silat'],
            'pengetahuan-tradisional' => ['kuliner-tradisional', 'minuman-tradisional', 'penyehat-tradisional'],
            'permainan-rakyat' => ['layangan-layang-layang', 'nekeran-gundu-kelereng', 'bas-basan-dham-dhaman', 'bekel', 'nglarak-blarak-nglabrak-blarak-jambe', 'boi-boinan', 'damparan-gamparan', 'dakon-congklak', 'delikan-petak-umpet', 'engklek-sundamanda-jlong-jling-jling-jlong', 'gangsingan-biji-pisang', 'gatheng-bandempo', 'jamuran', 'jek-jekan-benteng-bentengan', 'kitiran', 'udan-barat', 'lantak-pletokan-bedhil-bedhilan', 'yeye-lompat-tali-bangsae', 'egrang', 'ketapel', 'bedilan'],
            'ritus' => ['panggih', 'ijab', 'midodareni', 'siraman', 'upacara-tarub', 'lamaran', 'sunatan', 'tetesan', 'tedhak-siten', 'wetonan', 'selapanan', 'aqiqah', 'puputan', 'sepasaran', 'mendem-ari-ari', 'mitoni', 'nyewu', 'mitung-dina', 'nyebar-dhuwit', 'pangrukti-loyo-perawatan-jenazah', 'upacara-adat-kematian', 'upacara-adat-kelahiran', 'upacara-perkawinan'],
            'seni' => ['sanggar-seni-larasada', 'sanggar-seni-sindu-budoyo', 'campursari', 'badui', 'reog', 'tari', 'langen-carita', 'karawitan', 'bregada', 'hadroh', 'kethoprak', 'jathilan', 'wayang-kulit', 'sholawatan'],
            'tradisi-lisan' => ['sendang-joholanang-dan-sunan-kalijaga', 'tambakan-sindumartani-dari-kekuatan-nyi-beruk-diperkuat-sultan-hb-ix'],
            'teknologi-tradisional' => ['bedug', 'kerajinan-kayu', 'kerajinan-bambu', 'gerobak-sapi', 'ngluku', 'gepyok-pari', 'meme', 'ngosrok', 'tandur', 'ndaut'],
            'warisan-budaya-benda' => ['monumen', 'candi-morangan', 'makam', 'sendang-joholanang', 'sendang-kademangan', 'joglo-kademangan', 'rumah-jawa-kuno', 'sumur-tiban', 'tanaman-padmanaba', 'tanaman-pandan-sirap', 'batu-kembar', 'batu-gilang', 'tombak-dan-songsong', 'candi-induk-morangan-sebagai-struktur-cagar-budaya-peringkat-kabupaten', 'khatvanga-berbentuk-bhairava-dari-sindumartani-ngemplak-sleman-sebagai-benda-cagar-budaya'],
        ];
        $kode = [];
        foreach ($kelompok as $kategori => $slug) {
            foreach ($slug as $satu) {
                $kode[$satu] = $kategori;
            }
        }

        foreach ($daftar as $indeks => $item) {
            $daftar[$indeks]['kategori'] = $kode[$item['slug']] ?? 'adat-istiadat';
        }

        return $daftar;
    }

    public function satu(string $slug): ?array
    {
        $slug = trim($slug);
        if ($slug === '' || ! preg_match('/^[a-z0-9\-]+$/i', $slug)) {
            return null;
        }

        foreach ($this->daftar() as $item) {
            if ($item['slug'] === $slug) {
                return $item;
            }
        }

        return null;
    }

    private function kumpulkan(): array
    {
        $daftar = [];
        $sudah = [];
        for ($halaman = 1; $halaman <= 12; $halaman++) {
            try {
                $respon = Http::timeout(15)->get(self::UMPAN, ['paged' => $halaman]);
            } catch (Throwable $e) {
                log_message('error', $e->getMessage());
                break;
            }
            if (! $respon->successful()) {
                break;
            }
            $baru = $this->baca((string) $respon->body());
            if ($baru === [] || isset($sudah[$baru[0]['slug']])) {
                break;
            }
            foreach ($baru as $item) {
                if (isset($sudah[$item['slug']])) {
                    continue;
                }
                $sudah[$item['slug']] = true;
                $daftar[] = $item;
            }
        }

        return $daftar;
    }

    private function baca(string $xml): array
    {
        $kesalahan = libxml_use_internal_errors(true);
        $dokumen = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($kesalahan);
        if (! $dokumen || ! isset($dokumen->channel->item)) {
            return [];
        }

        $daftar = [];
        foreach ($dokumen->channel->item as $entri) {
            $tautan = (string) $entri->link;
            $slug = basename(trim((string) parse_url($tautan, PHP_URL_PATH), '/'));
            if ($slug === '' || ! preg_match('/^[a-z0-9\-]+$/i', $slug)) {
                continue;
            }
            $isi = (string) $entri->children('http://purl.org/rss/1.0/modules/content/')->encoded;
            $isi = $this->bersihkan($isi);
            $gambar = null;
            if (preg_match('/<img\b[^>]*\bsrc=["\']([^"\']+)["\']/i', $isi, $cocok)) {
                $gambar = $cocok[1];
            }
            $daftar[] = [
                'slug' => $slug,
                'nama' => html_entity_decode(strip_tags((string) $entri->title), ENT_QUOTES, 'UTF-8'),
                'isi' => $isi,
                'gambar' => $gambar,
            ];
        }

        return $daftar;
    }

    private function bersihkan(string $html): string
    {
        $html = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html) ?? '';
        $html = preg_replace('#<iframe\b[^>]*>.*?</iframe>#is', '', $html) ?? '';
        $html = preg_replace('#\s+on\w+\s*=\s*(["\']).*?\1#i', '', $html) ?? '';
        $html = preg_replace('#<a\b[^>]*href=["\'][^"\']*(?:google\.com/search|\s)[^"\']*["\'][^>]*>(.*?)</a>#is', '$1', $html) ?? '';

        return $html;
    }
}
