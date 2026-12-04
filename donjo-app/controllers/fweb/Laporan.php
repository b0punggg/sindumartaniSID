<?php

defined('BASEPATH') || exit('No direct script access allowed');

use App\Services\LaporanLama;

class Laporan extends Web_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->hak_akses_menu('laporan-kalurahan');
    }

    public function index()
    {
        $daftar = (new LaporanLama())->daftar();

        return view('theme::partials.laporan.index', [
            'daftar' => $daftar,
            'tahun'  => collect($daftar)->pluck('tahun')->unique()->sortDesc()->values(),
            'jenis'  => collect($daftar)->pluck('jenis')->unique()->sort()->values(),
        ]);
    }
}
