<?php

namespace App\Libraries;

class YoutubeKalurahan
{
    private const KANAL = 'UCvsLhOnBjvH8PvORsgHUK5Q';

    public static function video(): array
    {
        $berkas = FCPATH . 'desa/cache/youtube-kalurahan.json';
        $tersimpan = is_file($berkas) ? json_decode((string) file_get_contents($berkas), true) : null;
        $masihBaru = is_array($tersimpan) && (time() - (int) ($tersimpan['diambil'] ?? 0)) < 3 * 3600;
        if ($masihBaru && ! empty($tersimpan['video'])) {
            return $tersimpan['video'];
        }

        $baru = self::ambil();
        if ($baru !== []) {
            if (! is_dir(dirname($berkas))) {
                mkdir(dirname($berkas), 0775, true);
            }
            file_put_contents($berkas, json_encode([
                'diambil' => time(),
                'video' => $baru,
            ], JSON_UNESCAPED_UNICODE));

            return $baru;
        }

        return is_array($tersimpan['video'] ?? null) ? $tersimpan['video'] : [];
    }

    private static function ambil(): array
    {
        $xml = self::halaman('https://www.youtube.com/feeds/videos.xml?channel_id=' . self::KANAL);
        $daftar = self::dariUmpan($xml);
        if (count($daftar) >= 15) {
            $lengkap = self::dariHalamanPlaylist(self::halaman('https://www.youtube.com/playlist?list=UU' . substr(self::KANAL, 2)));
            if (count($lengkap) > count($daftar)) {
                return $lengkap;
            }
        }

        return $daftar;
    }

    private static function dariUmpan(string $xml): array
    {
        if (! preg_match_all('#<entry>(.*?)</entry>#s', $xml, $entri)) {
            return [];
        }
        $daftar = [];
        foreach ($entri[1] as $isi) {
            if (! preg_match('#<yt:videoId>([A-Za-z0-9_-]{11})</yt:videoId>#', $isi, $id)) {
                continue;
            }
            if (! preg_match('#<title>([^<]+)</title>#', $isi, $judul)) {
                continue;
            }
            $terbit = null;
            if (preg_match('#<published>([^<]+)</published>#', $isi, $waktu)) {
                $terbit = $waktu[1];
            }
            $daftar[] = [
                'id' => $id[1],
                'judul' => html_entity_decode($judul[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'terbit' => $terbit,
            ];
        }

        return $daftar;
    }

    private static function dariHalamanPlaylist(string $html): array
    {
        if ($html === '') {
            return [];
        }
        $daftar = [];
        $sudah = [];
        foreach (explode('richItemRenderer', $html) as $potong) {
            if (! preg_match('/"videoId":"([A-Za-z0-9_-]{11})"/', $potong, $id)) {
                continue;
            }
            if (! preg_match('/"title":\{"content":"((?:\\\\.|[^"\\\\])*)"/', $potong, $judul)) {
                continue;
            }
            if (in_array($id[1], $sudah, true)) {
                continue;
            }
            $sudah[] = $id[1];
            $daftar[] = [
                'id' => $id[1],
                'judul' => trim((string) json_decode('"' . $judul[1] . '"')),
            ];
        }

        return $daftar;
    }

    private static function halaman(string $url): string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_ENCODING => '',
            CURLOPT_HTTPHEADER => [
                'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
                'Accept-Language: id-ID,id;q=0.9,en;q=0.8',
            ],
        ]);
        $isi = curl_exec($ch);
        curl_close($ch);

        return is_string($isi) ? $isi : '';
    }
}
