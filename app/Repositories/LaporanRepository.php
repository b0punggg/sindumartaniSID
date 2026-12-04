<?php

namespace App\Repositories;

use App\Models\Artikel;
use App\Models\Dokumen;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class LaporanRepository
{
    public function daftar(): Collection
    {
        $dokumen = Dokumen::query()
            ->where('deleted', 0)
            ->active()
            ->where(static function ($query): void {
                $query->whereNull('id_pend')->orWhere('id_pend', 0);
            })
            ->orderByDesc('tahun')
            ->get()
            ->map(function (Dokumen $item): ?array {
                $jenis = $this->kenaliJenis(trim($item->nama . ' ' . ($item->attr['jenis_peraturan'] ?? '')));
                if ($jenis === null) {
                    return null;
                }
                $berkas = $this->berkas($item);

                return [
                    'nama'     => $item->nama,
                    'kategori' => $jenis,
                    'tahun'    => (int) $item->tahun,
                    'satuan'   => $berkas['satuan'],
                    'url'      => $berkas['url'],
                    'tautan'   => null,
                ];
            })
            ->filter();

        $artikel = Artikel::query()
            ->enable()
            ->where('tgl_upload', '<=', \Carbon\Carbon::now())
            ->where(static function ($query): void {
                $query->where('id_kategori', 6)
                    ->orWhere('judul', 'like', '%laporan%')
                    ->orWhere('judul', 'like', '%lpj%')
                    ->orWhere('judul', 'like', '%spj%');
            })
            ->orderByDesc('tgl_upload')
            ->get()
            ->map(function (Artikel $item): ?array {
                $jenis = (int) $item->id_kategori === 6
                    ? ($this->kenaliJenis($item->judul) ?? 'Laporan')
                    : $this->kenaliJenis($item->judul);
                if ($jenis === null) {
                    return null;
                }

                return [
                    'nama'     => htmlspecialchars_decode(bersihkan_xss($item->judul)),
                    'kategori' => $jenis,
                    'tahun'    => (int) \Carbon\Carbon::parse($item->tgl_upload)->year,
                    'satuan'   => null,
                    'url'      => null,
                    'tautan'   => $item->url_slug,
                ];
            })
            ->filter();

        return $dokumen->concat($artikel)->sortByDesc('tahun')->values();
    }

    public function tahun(): array
    {
        return $this->daftar()
            ->pluck('tahun')
            ->filter()
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    public function jenis(): array
    {
        return $this->daftar()
            ->pluck('kategori')
            ->unique()
            ->sort()
            ->values()
            ->map(static fn (string $nama, int $urut): array => ['id' => $nama, 'nama' => $nama])
            ->all();
    }

    private function kenaliJenis(string $teks): ?string
    {
        if (preg_match('/\b(lkpj|lpj)\b/iu', $teks)) {
            return 'LPJ';
        }
        if (preg_match('/\bspj\b/iu', $teks)) {
            return 'SPJ';
        }
        if (preg_match('/\blaporan\b/iu', $teks)) {
            return 'Laporan';
        }

        return null;
    }

    private function berkas(Dokumen $item): array
    {
        if ((int) $item->tipe === 2 && $item->url) {
            return ['satuan' => null, 'url' => $item->url];
        }

        $path = LOKASI_DOKUMEN . $item->satuan;
        if ($item->satuan && is_file($path)) {
            return [
                'satuan' => URL::signedRoute('storage.desa', [
                    'path' => (string) Str::of(LOKASI_DOKUMEN)->remove('desa/')->append($item->satuan),
                ]),
                'url' => null,
            ];
        }

        return ['satuan' => null, 'url' => null];
    }
}
