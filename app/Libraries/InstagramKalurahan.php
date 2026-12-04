<?php

namespace App\Libraries;

class InstagramKalurahan
{
    private const PENGGUNA = 'kalurahan_sindumartani';

    public static function data(): array
    {
        $berkas = FCPATH . 'desa/cache/instagram-kalurahan.json';
        $tersimpan = is_file($berkas) ? json_decode((string) file_get_contents($berkas), true) : null;
        $masihBaru = is_array($tersimpan) && (time() - (int) ($tersimpan['diambil'] ?? 0)) < 3 * 3600;
        if ($masihBaru && ! empty($tersimpan['unggahan'])) {
            return $tersimpan;
        }

        $baru = self::ambil();
        if ($baru['unggahan'] !== []) {
            if (! is_dir(dirname($berkas))) {
                mkdir(dirname($berkas), 0775, true);
            }
            file_put_contents($berkas, json_encode($baru, JSON_UNESCAPED_UNICODE));

            return $baru;
        }

        return is_array($tersimpan) ? $tersimpan : $baru;
    }

    private static function ambil(): array
    {
        $kosong = [
            'pengikut' => null,
            'bio' => '',
            'unggahan' => [],
            'diambil' => time(),
            'profil' => 'https://www.instagram.com/' . self::PENGGUNA . '/',
        ];
        $html = self::halaman('https://www.instagram.com/' . self::PENGGUNA . '/');
        if ($html === '') {
            return $kosong;
        }
        if (preg_match('/"follower_count":(\d+)/', $html, $cocok)) {
            $kosong['pengikut'] = (int) $cocok[1];
        }
        if (preg_match('/"biography":"((?:\\\\.|[^"\\\\])*)"/', $html, $cocok)) {
            $kosong['bio'] = trim((string) json_decode('"' . $cocok[1] . '"'));
        }
        $kosong['unggahan'] = self::unggahan($html);

        return $kosong;
    }

    private static function unggahan(string $html): array
    {
        $data = null;
        if (preg_match_all('/<script type="application\/json"[^>]*>(.*?)<\/script>/s', $html, $semua)) {
            foreach ($semua[1] as $isi) {
                if (! str_contains($isi, 'polaris_ordered_timeline_connection')) {
                    continue;
                }
                $data = json_decode($isi, true);
                if (is_array($data)) {
                    break;
                }
            }
        }
        if (! is_array($data)) {
            return [];
        }
        $tepi = [];
        $cari = static function ($simpul) use (&$cari, &$tepi): void {
            if (! is_array($simpul) || $tepi !== []) {
                return;
            }
            if (isset($simpul['polaris_ordered_timeline_connection']['edges'])) {
                $tepi = $simpul['polaris_ordered_timeline_connection']['edges'];

                return;
            }
            foreach ($simpul as $anak) {
                $cari($anak);
            }
        };
        $cari($data);

        $hasil = [];
        foreach (array_slice($tepi, 0, 3) as $item) {
            $simpul = $item['node'] ?? [];
            $kode = (string) ($simpul['code'] ?? '');
            $teks = trim((string) ($simpul['caption']['text'] ?? ''));
            if ($kode === '' || $teks === '') {
                continue;
            }
            $baris = preg_split("/\r\n|\n|\r/", $teks) ?: [];
            $judul = trim((string) ($baris[0] ?? ''));
            $sisa = trim(implode(' ', array_map('trim', array_slice($baris, 1))));
            $hasil[] = [
                'kode' => $kode,
                'judul' => $judul !== '' ? $judul : 'Unggahan Instagram',
                'ringkas' => $sisa !== '' ? $sisa : $judul,
                'gambar' => self::simpanGambar($kode, (string) ($simpul['display_uri'] ?? '')),
                'tautan' => 'https://www.instagram.com/p/' . $kode . '/',
            ];
        }

        return $hasil;
    }

    private static function simpanGambar(string $kode, string $alamat): string
    {
        $folder = FCPATH . 'desa/upload/instagram/';
        $nama = $kode . '.jpg';
        if ($alamat !== '') {
            if (! is_dir($folder)) {
                mkdir($folder, 0775, true);
            }
            $isi = self::halaman($alamat, 'https://www.instagram.com/');
            if ($isi !== '' && strlen($isi) > 1000) {
                file_put_contents($folder . $nama, $isi);
            }
        }

        return is_file($folder . $nama) ? base_url('desa/upload/instagram/' . $nama) : $alamat;
    }

    private static function halaman(string $url, string $rujukan = ''): string
    {
        $ch = curl_init($url);
        $kepala = [
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36',
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
            'Accept-Language: id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7',
            'Sec-Fetch-Dest: document',
            'Sec-Fetch-Mode: navigate',
            'Sec-Fetch-Site: none',
            'Upgrade-Insecure-Requests: 1',
        ];
        if ($rujukan !== '') {
            $kepala[] = 'Referer: ' . $rujukan;
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_ENCODING => '',
            CURLOPT_HTTPHEADER => $kepala,
        ]);
        $isi = curl_exec($ch);
        $kode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $kode >= 200 && $kode < 300 ? (string) $isi : '';
    }
}
