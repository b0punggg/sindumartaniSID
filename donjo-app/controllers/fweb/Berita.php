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

use App\Services\BeritaLama;
use Illuminate\Pagination\LengthAwarePaginator;

class Berita extends Web_Controller
{
    public function index()
    {
        $sumber     = new BeritaLama();
        $halaman    = max(1, (int) request('page', 1));
        $perHalaman = 6;
        if ($halaman === 1) {
            $paket  = $sumber->daftar(0, 16);
            $daftar = collect($paket['data']);
            $baris  = $daftar->slice(10, $perHalaman)->values();
            $total  = $paket['total'];
        } else {
            $paket  = $sumber->daftar(0, 10);
            $daftar = collect($paket['data']);
            $lewati = 10 + (($halaman - 1) * $perHalaman);
            $lain   = $sumber->daftar($lewati, $perHalaman);
            $baris  = collect($lain['data']);
            $total  = $lain['total'];
        }
        $lainnya = new LengthAwarePaginator(
            $baris,
            max(0, $total - 10),
            $perHalaman,
            $halaman,
            ['path' => site_url('berita')]
        );

        return view('theme::partials.berita.index', [
            'title'    => 'Berita',
            'unggulan' => $daftar->take(5)->values(),
            'populer'  => $daftar->slice(5, 5)->values(),
            'lainnya'  => $lainnya,
        ]);
    }

    public function detail(string $slug)
    {
        $berita = (new BeritaLama())->satu($slug);
        if (! $berita) {
            show_404();
        }

        return view('theme::partials.berita.detail', [
            'title'  => $berita['judul'],
            'berita' => $berita,
        ]);
    }
}
