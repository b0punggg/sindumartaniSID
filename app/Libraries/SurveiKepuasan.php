<?php

namespace App\Libraries;

use Illuminate\Support\Facades\DB;

class SurveiKepuasan
{
    public static function layanan(): array
    {
        return [
            'Layanan informasi publik',
            'Layanan kependudukan',
            'Layanan pertanahan',
            'Layanan pemberian surat',
            'Pengaduan masyarakat',
            'Lain - lain',
        ];
    }

    public static function kelamin(): array
    {
        return ['Laki-Laki', 'Perempuan'];
    }

    public static function pendidikan(): array
    {
        return [
            'Tidak Sekolah',
            'Tidak Tamat SD/Sederajat',
            'Tamat SD/Sederajat',
            'Tidak Tamat SMP/Sederajat',
            'Tamat SMP/Sederajat',
            'Tidak Tamat SMU/Sederajat',
            'Tamat SMU sederajat',
            'Tamat D1, D2 atau D3',
            'Tamat S1, S2, S3',
        ];
    }

    public static function unsur(): array
    {
        return [
            [
                'kode' => 'u1',
                'tanya' => 'Bagaimana pendapat Saudara tentang kesesuaian persyaratan pelayanan dengan jenis pelayanannya?',
                'pilihan' => ['Tidak Sesuai', 'Kurang Sesuai', 'Sesuai', 'Sangat Sesuai'],
            ],
            [
                'kode' => 'u2',
                'tanya' => 'Bagaimana pemahaman Saudara tentang kemudahan prosedur pelayanan di unit ini?',
                'pilihan' => ['Tidak Mudah', 'Kurang Mudah', 'Mudah', 'Sangat Mudah'],
            ],
            [
                'kode' => 'u3',
                'tanya' => 'Bagaimana pendapat Saudara tentang kecepatan waktu dalam memberikan pelayanan?',
                'pilihan' => ['Tidak', 'Kurang', 'Baik', 'Sangat Baik'],
            ],
            [
                'kode' => 'u4',
                'tanya' => 'Bagaimana pendapat Saudara tentang kewajaran biaya/tarif dalam pelayanan?',
                'pilihan' => ['Sangat Mahal', 'Cukup Mahal', 'Murah', 'Gratis'],
            ],
            [
                'kode' => 'u5',
                'tanya' => 'Bagaimana pendapat Saudara tentang kesesuaian produk pelayanan dengan hasil yang diberikan?',
                'pilihan' => ['Tidak', 'Kurang', 'Baik', 'Sangat Baik'],
            ],
            [
                'kode' => 'u6',
                'tanya' => 'Bagaimana pendapat Saudara tentang kompetensi/kemampuan petugas dalam pelayanan?',
                'pilihan' => ['Tidak Kompeten', 'Kurang Kompeten', 'Kompeten', 'Sangat Kompeten'],
            ],
            [
                'kode' => 'u7',
                'tanya' => 'Bagaimana pendapat Saudara tentang perilaku petugas dalam pelayanan (kesopanan & keramahan)?',
                'pilihan' => ['Tidak Sopan dan Ramah', 'Kurang Sopan dan Ramah', 'Sopan dan Ramah', 'Sangat Sopan dan Ramah'],
            ],
            [
                'kode' => 'u8',
                'tanya' => 'Bagaimana pendapat Saudara tentang kualitas sarana dan prasarana?',
                'pilihan' => ['Buruk', 'Cukup', 'Baik', 'Sangat Baik'],
            ],
            [
                'kode' => 'u9',
                'tanya' => 'Bagaimana pendapat Saudara tentang penanganan pengaduan pengguna layanan?',
                'pilihan' => ['Tidak Ada', 'Ada Tetapi Tidak Berfungsi', 'Berfungsi Kurang Maksimal', 'Dikelola Dengan Baik'],
            ],
        ];
    }

    public static function mutu(?float $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        return match (true) {
            $nilai >= 88.31 => 'Sangat Baik',
            $nilai >= 76.61 => 'Baik',
            $nilai >= 65 => 'Kurang Baik',
            default => 'Tidak Baik',
        };
    }

    public static function ringkas(int $configId, ?int $tahun = null): array
    {
        $query = DB::table('skm_jawaban')->where('config_id', $configId);
        if ($tahun) {
            $query->where('tahun', $tahun);
        }
        $baris = $query->get(['u1', 'u2', 'u3', 'u4', 'u5', 'u6', 'u7', 'u8', 'u9']);
        $jumlah = $baris->count();
        if ($jumlah === 0) {
            return ['jumlah' => 0, 'nilai' => null, 'mutu' => null, 'unsur' => []];
        }

        $unsur = [];
        $jumlahRata = 0.0;
        foreach (self::unsur() as $item) {
            $rata = (float) $baris->avg($item['kode']);
            $jumlahRata += $rata;
            $indeks = max(0, min(3, (int) round($rata) - 1));
            $unsur[] = [
                'tanya' => $item['tanya'],
                'rata' => round($rata, 2),
                'nilai' => round($rata * 25, 2),
                'label' => $item['pilihan'][$indeks],
            ];
        }
        $nilai = round(($jumlahRata / 9) * 25, 2);

        return [
            'jumlah' => $jumlah,
            'nilai' => $nilai,
            'mutu' => self::mutu($nilai),
            'unsur' => $unsur,
        ];
    }
}
