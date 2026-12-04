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

namespace App\Models;

defined('BASEPATH') || exit('No direct script access allowed');

class RefDokumen extends BaseModel
{
    public const SOP_KEPENDUDUKAN = 4;

    public const SOP_PERTANAHAN = 5;

    public const SOP_UMUM = 6;

    public static function sopIds(): array
    {
        return [self::SOP_KEPENDUDUKAN, self::SOP_PERTANAHAN, self::SOP_UMUM];
    }

    public static function sopDariSlug(string $slug): ?int
    {
        return match ($slug) {
            'kependudukan' => self::SOP_KEPENDUDUKAN,
            'pertanahan'   => self::SOP_PERTANAHAN,
            'umum'         => self::SOP_UMUM,
            default        => null,
        };
    }
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'ref_dokumen';

    /**
     * The fillable with the model.
     *
     * @var array
     */
    protected $fillable = [
        'nama',
    ];

    public static function namaPublik(int $id, ?string $asli = null): string
    {
        return match ($id) {
            2 => 'Peraturan ' . ucwords((string) setting('sebutan_kepala_desa', 'Lurah')),
            3 => 'Peraturan ' . ucwords((string) setting('sebutan_desa', 'Kalurahan')),
            default => (string) $asli,
        };
    }
}
