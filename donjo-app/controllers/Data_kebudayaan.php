<?php

defined('BASEPATH') || exit('No direct script access allowed');

use App\Libraries\Kebudayaan as DaftarKebudayaan;
use Illuminate\Support\Facades\DB;

class Data_kebudayaan extends Admin_Controller
{
    public $modul_ini = 'admin-web';

    public $sub_modul_ini = 'kebudayaan';

    private string $folder = 'desa/upload/kebudayaan/';

    public function __construct()
    {
        parent::__construct();
        isCan('b');
    }

    public function index()
    {
        $kategori = (string) $this->input->get('kategori');
        if (! array_key_exists($kategori, DaftarKebudayaan::kategori())) {
            $kategori = '';
        }
        $query = DB::table('kebudayaan')->where('config_id', identitas('id'));
        if ($kategori !== '') {
            $query->where('kategori', $kategori);
        }

        return view('admin.kebudayaan.index', [
            'kategori' => DaftarKebudayaan::kategori(),
            'aktif' => $kategori,
            'daftar' => $query->orderByDesc('id')->get(),
            'bolehUbah' => can('u', 'kebudayaan'),
            'bolehHapus' => can('h', 'kebudayaan'),
        ]);
    }

    public function form($id = 0)
    {
        isCan('u');
        $item = null;
        if ($id) {
            $item = $this->cari((int) $id);
            if (! $item) {
                redirect_with('error', 'Data kebudayaan tidak ditemukan.', 'data_kebudayaan');
            }
        }

        return view('admin.kebudayaan.form', [
            'kategori' => DaftarKebudayaan::kategori(),
            'item' => $item,
        ]);
    }

    public function simpan($id = 0): void
    {
        isCan('u');
        $id = (int) $id;
        $lama = $id ? $this->cari($id) : null;
        if ($id && ! $lama) {
            redirect_with('error', 'Data kebudayaan tidak ditemukan.', 'data_kebudayaan');
        }

        $nama = trim(strip_tags((string) $this->input->post('nama')));
        $kategori = (string) $this->input->post('kategori');
        $lokasi = trim(strip_tags((string) $this->input->post('lokasi')));
        $keterangan = trim(strip_tags((string) $this->input->post('keterangan')));
        $tampil = $this->input->post('tampil') ? 1 : 0;

        if ($nama === '' || mb_strlen($nama) > 150) {
            redirect_with('error', 'Isi nama, paling banyak 150 karakter.', $id ? 'data_kebudayaan/form/' . $id : 'data_kebudayaan/form');
        }
        if (! array_key_exists($kategori, DaftarKebudayaan::kategori())) {
            redirect_with('error', 'Pilih kategori kebudayaan.', $id ? 'data_kebudayaan/form/' . $id : 'data_kebudayaan/form');
        }
        if (mb_strlen($lokasi) > 150 || mb_strlen($keterangan) > 5000) {
            redirect_with('error', 'Lokasi paling banyak 150 karakter dan keterangan paling banyak 5000 karakter.', $id ? 'data_kebudayaan/form/' . $id : 'data_kebudayaan/form');
        }

        $foto = $lama->foto ?? '';
        if (! empty($_FILES['foto']['name'])) {
            $unggah = $this->simpanFoto();
            if ($unggah === '') {
                redirect_with('error', 'Foto harus berupa JPG, PNG, atau WebP dan berukuran paling besar 2 MB.', $id ? 'data_kebudayaan/form/' . $id : 'data_kebudayaan/form');
            }
            if ($foto !== '') {
                $this->hapusFoto($foto);
            }
            $foto = $unggah;
        }

        $data = [
            'kategori' => $kategori,
            'nama' => $nama,
            'keterangan' => $keterangan,
            'lokasi' => $lokasi,
            'foto' => $foto,
            'tampil' => $tampil,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($lama) {
            DB::table('kebudayaan')->where('id', $id)->update($data);
        } else {
            $data['config_id'] = identitas('id');
            $data['created_at'] = $data['updated_at'];
            DB::table('kebudayaan')->insert($data);
        }

        redirect_with('success', 'Data kebudayaan disimpan.', 'data_kebudayaan');
    }

    public function hapus($id = 0): void
    {
        isCan('h');
        $item = $this->cari((int) $id);
        if ($item) {
            $this->hapusFoto((string) $item->foto);
            DB::table('kebudayaan')->where('id', $item->id)->delete();
        }

        redirect_with('success', 'Data kebudayaan dihapus.', 'data_kebudayaan');
    }

    private function cari(int $id): ?object
    {
        return DB::table('kebudayaan')->where('config_id', identitas('id'))->where('id', $id)->first();
    }

    private function simpanFoto(): string
    {
        $berkas = $_FILES['foto'];
        if (($berkas['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($berkas['size'] ?? 0) > 2 * 1024 * 1024) {
            return '';
        }
        $ekstensi = strtolower(pathinfo((string) $berkas['name'], PATHINFO_EXTENSION));
        if (! in_array($ekstensi, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return '';
        }
        $folder = FCPATH . $this->folder;
        if (! is_dir($folder)) {
            mkdir($folder, 0775, true);
        }
        $nama = bin2hex(random_bytes(8)) . '.' . $ekstensi;
        if (! move_uploaded_file($berkas['tmp_name'], $folder . $nama)) {
            return '';
        }

        return $nama;
    }

    private function hapusFoto(string $nama): void
    {
        if ($nama !== '' && is_file(FCPATH . $this->folder . $nama)) {
            unlink(FCPATH . $this->folder . $nama);
        }
    }
}
