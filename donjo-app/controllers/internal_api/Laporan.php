<?php

defined('BASEPATH') || exit('No direct script access allowed');

use App\Repositories\LaporanRepository;
use Illuminate\Support\Collection;

class Laporan extends Api_Controller
{
    public function index()
    {
        $daftar = $this->saring(collect((new LaporanRepository())->daftar()));
        $ukuran = max(1, (int) request('page.size', 10));
        $halaman = max(1, (int) request('page.number', 1));
        $urut = (string) request('sort', '-tahun');
        $turun = str_starts_with($urut, '-');
        $kolom = ltrim($urut, '-');
        if (! in_array($kolom, ['nama', 'kategori', 'tahun'], true)) {
            $kolom = 'tahun';
        }
        $daftar = $turun ? $daftar->sortByDesc($kolom) : $daftar->sortBy($kolom);

        return json([
            'data' => $daftar->slice(($halaman - 1) * $ukuran, $ukuran)->values()->map(static fn (array $item): array => [
                'attributes' => $item,
            ])->all(),
            'meta' => [
                'pagination' => [
                    'total' => $daftar->count(),
                ],
            ],
        ]);
    }

    public function tahun()
    {
        return json([
            'data' => (new LaporanRepository())->tahun(),
        ]);
    }

    public function jenis()
    {
        return json([
            'data' => collect((new LaporanRepository())->jenis())->map(static fn (array $item): array => [
                'id' => $item['id'],
                'attributes' => ['nama' => $item['nama']],
            ])->all(),
        ]);
    }

    private function saring(Collection $daftar): Collection
    {
        $tahun = request('filter.tahun');
        $jenis = request('filter.kategori');
        $cari = trim((string) request('filter.search'));

        return $daftar
            ->when($tahun, static fn (Collection $data) => $data->where('tahun', (int) $tahun))
            ->when($jenis, static fn (Collection $data) => $data->where('kategori', $jenis))
            ->when($cari !== '', static fn (Collection $data) => $data->filter(static fn (array $item): bool => str_contains(mb_strtolower($item['nama'] . ' ' . $item['kategori'] . ' ' . $item['tahun']), mb_strtolower($cari))))
            ->values();
    }
}
