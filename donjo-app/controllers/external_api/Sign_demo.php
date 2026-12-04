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

class Sign_demo extends MY_Controller
{
    /**
     * Jawaban lokal untuk POST api/sign/pdf saat uji TTE.
     * Berkas PDF arsip tidak diubah karena mode demo mengabaikan isi jawaban.
     */
    public function pdf(): void
    {
        $this->hanyaDemo();

        $berkas = $_FILES['file']['tmp_name'] ?? '';
        if (is_string($berkas) && $berkas !== '' && is_uploaded_file($berkas)) {
            $this->output
                ->set_status_header(200)
                ->set_content_type('application/pdf')
                ->set_output((string) file_get_contents($berkas))
                ->_display();
            exit;
        }

        json([
            'status'      => true,
            'pesan'       => 'success',
            'jenis_error' => null,
        ]);
    }

    /**
     * Jawaban lokal untuk GET api/user/status/{nik}.
     */
    public function status($nik = ''): void
    {
        $this->hanyaDemo();

        json([
            'status_code' => 1111,
            'status'      => 'ISSUE',
            'message'     => 'Simulasi TTE lokal',
        ]);
    }

    private function hanyaDemo(): void
    {
        $api  = (string) setting('tte_api');
        $demo = $api === '' || get_domain($api) === get_domain(APP_URL);

        if (! $demo) {
            show_404();
        }
    }
}
