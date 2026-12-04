<?php

defined('BASEPATH') || exit('No direct script access allowed');

use App\Models\RefDokumen;

class Sop extends Web_Controller
{
    public function index(string $slug)
    {
        $kategori = RefDokumen::sopDariSlug($slug);
        if (! $kategori) {
            show_404();
        }

        $this->hak_akses_menu('sop/' . $slug);

        return view('theme::partials.sop.index', [
            'kategori' => $kategori,
            'judul'    => RefDokumen::find($kategori)?->nama ?? 'SOP',
        ]);
    }
}
