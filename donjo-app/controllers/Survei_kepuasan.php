<?php

defined('BASEPATH') || exit('No direct script access allowed');

use App\Libraries\SurveiKepuasan;
use Illuminate\Support\Facades\DB;

class Survei_kepuasan extends Admin_Controller
{
    public $modul_ini = 'buku-tamu';

    public $sub_modul_ini = 'survei-kepuasan';

    public function __construct()
    {
        parent::__construct();
        isCan('b');
    }

    public function index()
    {
        $jawaban = DB::table('skm_jawaban')
            ->where('config_id', identitas('id'))
            ->orderByDesc('id')
            ->limit(300)
            ->get();

        return view('admin.survei_kepuasan.index', [
            'jawaban' => $jawaban,
            'ringkas' => SurveiKepuasan::ringkas((int) identitas('id')),
            'bolehHapus' => can('h', 'survei-kepuasan'),
        ]);
    }

    public function hapus($id = 0): void
    {
        isCan('h');
        DB::table('skm_jawaban')
            ->where('config_id', identitas('id'))
            ->where('id', (int) $id)
            ->delete();

        redirect_with('success', 'Jawaban survei dihapus.', 'survei_kepuasan');
    }
}
