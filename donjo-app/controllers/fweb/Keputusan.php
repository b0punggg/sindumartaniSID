<?php

defined('BASEPATH') || exit('No direct script access allowed');

class Keputusan extends Web_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->hak_akses_menu('keputusan-lurah');
    }

    public function index()
    {
        return view('theme::partials.keputusan.index');
    }
}
