<?php

defined('BASEPATH') || exit('No direct script access allowed');

use App\Services\LkkLama;

class Lkk extends Web_Controller
{
    private const PETA = [
        'pkk'           => 'PKK',
        'lpmkal'        => 'LPMKal',
        'karang-taruna' => 'Karang Taruna',
        'posyandu'      => 'Posyandu',
    ];

    public function __construct()
    {
        parent::__construct();
        $this->hak_akses_menu('lkk');
    }

    public function index(?string $slug = null)
    {
        $slug = $slug !== null ? strtolower(trim($slug)) : '';
        if ($slug !== '' && ! isset(self::PETA[$slug])) {
            show_404();
        }

        $semua = (new LkkLama())->daftar();
        $aktif = $slug !== '' ? self::PETA[$slug] : '';
        $daftar = $aktif === ''
            ? $semua
            : array_values(array_filter($semua, static fn (array $item): bool => $item['lembaga'] === $aktif));

        return view('theme::partials.lkk.index', [
            'daftar'       => $daftar,
            'lembagaAktif' => $aktif,
            'lembaga'      => collect($semua)->pluck('lembaga')->unique()->sort()->values(),
            'tahun'        => collect($daftar)->pluck('tahun')->unique()->sortDesc()->values(),
            'status'       => collect($daftar)->pluck('status')->filter(static fn ($nilai) => $nilai !== '–')->unique()->sort()->values(),
        ]);
    }
}
