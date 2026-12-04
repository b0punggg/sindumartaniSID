<?php

defined('BASEPATH') || exit('No direct script access allowed');

class MediaKalurahan extends Web_Controller
{
    public function index()
    {
        $this->hak_akses_menu('media');

        $configId = identitas('id');
        $sekarang = \Carbon\Carbon::now();
        $foto = $this->foto($configId, $sekarang);
        $perHalaman = 9;
        $jumlahHalaman = max(1, (int) ceil($foto->count() / $perHalaman));
        $halaman = min($jumlahHalaman, max(1, (int) $this->input->get('halaman')));

        return view('theme::partials.media.index', [
            'instagram'      => \App\Libraries\InstagramKalurahan::data(),
            'video'          => $this->video($configId),
            'foto'           => $foto->slice(($halaman - 1) * $perHalaman, $perHalaman)->values(),
            'halaman'        => $halaman,
            'jumlahHalaman'  => $jumlahHalaman,
        ]);
    }

    private function video($configId)
    {
        $video = collect();
        $sudah = [];
        $tambah = static function ($judul, $tautan) use (&$video, &$sudah): void {
            if (! preg_match('~(?:youtu\.be/|youtube\.com/(?:embed/|watch\?v=|shorts/))([A-Za-z0-9_-]{6,})~', (string) $tautan, $cocok)) {
                return;
            }
            if (in_array($cocok[1], $sudah, true)) {
                return;
            }
            $sudah[] = $cocok[1];
            $video->push([
                'judul' => $judul,
                'id'    => $cocok[1],
            ]);
        };

        foreach (\App\Libraries\YoutubeKalurahan::video() as $item) {
            $tambah($item['judul'], 'https://www.youtube.com/watch?v=' . $item['id']);
        }

        DB::table('gambar_gallery')
            ->where('config_id', $configId)
            ->where('enabled', 1)
            ->where('jenis', 2)
            ->where('gambar', '!=', '')
            ->orderByDesc('tgl_upload')
            ->get(['nama', 'gambar'])
            ->each(static function ($item) use ($tambah): void {
                $tambah($item->nama, $item->gambar);
            });

        DB::table('artikel')
            ->where('config_id', $configId)
            ->where('enabled', 1)
            ->where('isi', 'like', '%youtu%')
            ->orderByDesc('tgl_upload')
            ->get(['judul', 'isi'])
            ->each(static function ($item) use ($tambah): void {
                if (preg_match_all('~(?:youtu\.be/|youtube\.com/(?:embed/|watch\?v=|shorts/))([A-Za-z0-9_-]{6,})~', (string) $item->isi, $semua)) {
                    foreach (array_unique($semua[1]) as $id) {
                        $tambah($item->judul, 'https://www.youtube.com/watch?v=' . $id);
                    }
                }
            });

        return $video->values();
    }

    private function foto($configId, $sekarang)
    {
        $menuArtikel = \App\Models\Menu::query()
            ->where('link', 'like', 'artikel/%')
            ->pluck('link')
            ->map(static fn ($tautan) => (int) substr((string) $tautan, 8))
            ->filter()
            ->all();
        $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $foto = collect();
        $alamatArtikel = static function (?string $nama): ?string {
            $nama = trim((string) $nama);
            if ($nama === '') {
                return null;
            }
            if (is_file(LOKASI_FOTO_ARTIKEL . 'sedang_' . $nama)) {
                return AmbilFotoArtikel($nama, 'sedang');
            }
            if (is_file(LOKASI_FOTO_ARTIKEL . $nama)) {
                return base_url(LOKASI_FOTO_ARTIKEL . $nama);
            }

            return null;
        };

        DB::table('artikel')
            ->where('config_id', $configId)
            ->where('enabled', 1)
            ->where('tgl_upload', '<=', $sekarang)
            ->whereIn('id_kategori', [1, 20])
            ->when($menuArtikel, static fn ($query) => $query->whereNotIn('id', $menuArtikel))
            ->orderByDesc('tgl_upload')
            ->get(['id', 'judul', 'slug', 'tgl_upload', 'gambar', 'gambar1', 'gambar2', 'gambar3'])
            ->each(static function ($item) use ($foto, $alamatArtikel, $hari, $bulan): void {
                $saat = \Carbon\Carbon::parse($item->tgl_upload);
                $tautan = site_url('artikel/' . buat_slug([
                    'thn'  => $saat->year,
                    'bln'  => $saat->month,
                    'hri'  => $saat->day,
                    'slug' => $item->slug,
                ]));
                $tanggal = $hari[$saat->dayOfWeek] . ', ' . $saat->day . ' ' . $bulan[$saat->month] . ' ' . $saat->year;
                $foto->push([
                    'judul'   => $item->judul,
                    'url'     => $tautan,
                    'tanggal' => $tanggal,
                    'gambar'  => $alamatArtikel($item->gambar),
                ]);
                foreach (['gambar1', 'gambar2', 'gambar3'] as $kolom) {
                    $alamat = $alamatArtikel($item->{$kolom});
                    if ($alamat) {
                        $foto->push([
                            'judul'   => $item->judul,
                            'url'     => $tautan,
                            'tanggal' => $tanggal,
                            'gambar'  => $alamat,
                        ]);
                    }
                }
            });

        DB::table('gambar_gallery')
            ->where('config_id', $configId)
            ->where('enabled', 1)
            ->where('jenis', '!=', 2)
            ->where('gambar', '!=', '')
            ->orderByDesc('tgl_upload')
            ->get(['nama', 'gambar', 'tgl_upload'])
            ->each(static function ($item) use ($foto, $hari, $bulan): void {
                if (! is_file(LOKASI_GALERI . 'sedang_' . $item->gambar) && ! is_file(LOKASI_GALERI . $item->gambar)) {
                    return;
                }
                $saat = \Carbon\Carbon::parse($item->tgl_upload);
                $alamat = is_file(LOKASI_GALERI . 'sedang_' . $item->gambar)
                    ? AmbilGaleri($item->gambar, 'sedang')
                    : base_url(LOKASI_GALERI . $item->gambar);
                $foto->push([
                    'judul'   => $item->nama,
                    'url'     => $alamat,
                    'tanggal' => $hari[$saat->dayOfWeek] . ', ' . $saat->day . ' ' . $bulan[$saat->month] . ' ' . $saat->year,
                    'gambar'  => $alamat,
                ]);
            });

        return $foto->values();
    }
}
