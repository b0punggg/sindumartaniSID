<?php

defined('BASEPATH') || exit('No direct script access allowed');

use App\Libraries\Kebudayaan as DaftarKebudayaan;
use App\Services\KebudayaanLama;

class Kebudayaan extends Web_Controller
{
    public function index()
    {
        $this->hak_akses_menu('kebudayaan');

        $kategori = (string) $this->input->get('kategori');
        if (! array_key_exists($kategori, DaftarKebudayaan::kategori())) {
            $kategori = '';
        }
        $daftar = collect((new KebudayaanLama())->daftar());
        if ($kategori !== '') {
            $daftar = $daftar->where('kategori', $kategori)->values();
        }

        return view('theme::partials.kebudayaan.index', [
            'kategori' => DaftarKebudayaan::kategori(),
            'aktif' => $kategori,
            'daftar' => $daftar,
        ]);
    }

    public function detail(string $slug = '')
    {
        $this->hak_akses_menu('kebudayaan');

        $item = (new KebudayaanLama())->satu($slug);
        if (! $item) {
            show_404();
        }

        return view('theme::partials.kebudayaan.detail', [
            'title' => $item['nama'],
            'item' => $item,
            'kategori' => DaftarKebudayaan::namaKategori($item['kategori']),
        ]);
    }
}
