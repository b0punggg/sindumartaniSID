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

use App\Libraries\WhatsappSurat;
use Illuminate\Support\Facades\Password;

class PasswordResetLinkController extends Web_Controller
{
    public function __construct()
    {
        parent::__construct();

        if (setting('layanan_mandiri') == 0) {
            show_404();
        }

        if (auth('penduduk')->check()) {
            redirect('layanan-mandiri/beranda');
        }
    }

    /**
     * Display the password reset link request view.
     */
    public function create()
    {
        return view('layanan_mandiri.auth.forgot-password', [
            'header'      => $this->header,
            'logo_bsre'   => default_file(LOGO_BSRE, false),
            'latar_login' => $this->latar_login,
        ]);
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws Illuminate\Validation\ValidationException
     */
    public function store()
    {
        $request = request();

        $this->validated($request, [
            'nik' => ['required', 'digits:16', 'regex:/^\d{16}$/'],
            'via' => ['required', 'in:email,whatsapp'],
        ]);

        $terkirim = true;
        $status   = Password::broker('pendudukMandiri')->sendResetLink([
            'nik'   => $request->nik,
            'query' => static fn ($q) => $q->when(
                $request->via === 'whatsapp',
                static fn ($q) => $q->whereHas('penduduk', static fn ($penduduk) => $penduduk->whereNotNull('telepon')->where('telepon', '!=', '')),
                static fn ($q) => $q->whereRelation('penduduk', 'email_tgl_verifikasi', '!=', null)
            ),
        ], $request->via === 'whatsapp' ? static function ($user, $token) use (&$terkirim): void {
            $nomor    = (string) $user->penduduk->telepon;
            $tautan   = site_url('layanan-mandiri/reset-password/' . $token . '?telepon=' . rawurlencode($nomor));
            $terkirim = WhatsappSurat::kirimTeks($nomor, implode("\n", [
                'Anda menerima pesan ini karena ada permintaan ganti PIN layanan mandiri ' . identitas('nama_desa') . '.',
                '',
                'Buka tautan berikut untuk membuat PIN baru. Tautan berlaku 60 menit.',
                $tautan,
                '',
                'Jika Anda tidak meminta ganti PIN, abaikan pesan ini.',
            ]));
        } : null);

        if ($status === Password::RESET_LINK_SENT && ! $terkirim) {
            set_session('notif', 'Tautan ganti PIN gagal dikirim ke WhatsApp. Periksa nomor telepon atau pengaturan WhatsApp.');
        } else {
            set_session('notif', __($status));
        }

        return redirect('layanan-mandiri/lupa-pin');
    }
}
