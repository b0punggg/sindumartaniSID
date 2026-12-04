<?php

defined('BASEPATH') || exit('No direct script access allowed');

use App\Libraries\Shortcode;
use App\Models\Artikel as ModelsArtikel;
use App\Models\Menu;

class Halaman extends Web_Controller
{
    public function index(string $slug)
    {
        if (! preg_match('/^(\d+)-/', $slug, $cocok)) {
            show_404();
        }

        $menu = Menu::query()->find((int) $cocok[1]);
        if (! $menu || (int) $menu->enabled !== 1) {
            show_404();
        }
        $slugHalaman = Menu::slugHalaman($menu);
        if (! $slugHalaman) {
            $tautan = trim((string) $menu->link);
            if ($tautan !== '' && $tautan !== '#') {
                redirect(menu_slug($tautan));
            }
            show_404();
        }
        if ($slug !== $slugHalaman) {
            redirect('halaman/' . $slugHalaman);
        }

        preg_match('#^artikel/(\d+)$#', (string) $menu->link, $artikelCocok);
        $artikel = ModelsArtikel::query()->find((int) $artikelCocok[1]);
        if (! $artikel) {
            show_404();
        }

        $data['title'] = trim((string) $menu->nama);
        $data['isi']   = (new Shortcode())->shortcode($artikel->isi);

        return view('theme::partials.halaman.index', $data);
    }
}
