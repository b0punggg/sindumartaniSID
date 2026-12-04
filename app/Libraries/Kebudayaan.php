<?php

namespace App\Libraries;

class Kebudayaan
{
    public static function kategori(): array
    {
        return [
            'adat-istiadat' => 'Adat Istiadat',
            'bahasa' => 'Bahasa',
            'manuskrip' => 'Manuskrip',
            'olah-raga-tradisional' => 'Olah Raga Tradisional',
            'pengetahuan-tradisional' => 'Pengetahuan Tradisional',
            'permainan-rakyat' => 'Permainan Rakyat',
            'ritus' => 'Ritus',
            'seni' => 'Seni',
            'tradisi-lisan' => 'Tradisi Lisan',
            'teknologi-tradisional' => 'Teknologi Tradisional',
            'warisan-budaya-benda' => 'Warisan Budaya Benda',
        ];
    }

    public static function namaKategori(?string $kode): string
    {
        return self::kategori()[$kode] ?? '';
    }
}
