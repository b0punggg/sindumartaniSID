<?php

defined('BASEPATH') || exit('No direct script access allowed');

use App\Models\Pengaduan;

class PusatInformasi extends Web_Controller
{
    public function berkala()
    {
        return $this->daftar('informasi-berkala', 1);
    }

    public function serta_merta()
    {
        return $this->daftar('informasi-serta-merta', 2);
    }

    public function setiap_saat()
    {
        return $this->daftar('informasi-setiap-saat', 3);
    }

    public function permohonan()
    {
        $this->hak_akses_menu('permohonan-informasi');

        return view('theme::partials.pusat-informasi.permohonan');
    }

    public function kirim(): void
    {
        $this->hak_akses_menu('permohonan-informasi');

        $nama = trim((string) nama($this->input->post('nama')));
        $telepon = trim((string) bilangan($this->input->post('telepon')));
        $email = trim((string) $this->input->post('email'));
        $isi = trim((string) bersihkan_xss($this->input->post('isi')));

        if ($nama === '' || $isi === '') {
            redirect_with('error', 'Nama dan rincian informasi wajib diisi.', 'permohonan-informasi');
        }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            redirect_with('error', 'Alamat email tidak valid.', 'permohonan-informasi');
        }
        if ($this->input->ip_address() === '') {
            redirect_with('error', 'Permohonan gagal dikirim. Alamat IP tidak dikenali.', 'permohonan-informasi');
        }

        $batas = (int) setting('jumlah_aduan_pengguna');
        if ($batas > 0) {
            $sudah = Pengaduan::query()
                ->where('ip_address', $this->input->ip_address())
                ->whereNull('id_pengaduan')
                ->whereDate('created_at', date('Y-m-d'))
                ->count();
            if ($sudah >= $batas) {
                redirect_with('error', 'Permohonan gagal dikirim. Batas pengiriman hari ini sudah tercapai.', 'permohonan-informasi');
            }
        }

        Pengaduan::query()->create([
            'nama' => $nama,
            'email' => $email !== '' ? $email : null,
            'telepon' => $telepon !== '' ? $telepon : null,
            'judul' => 'Permohonan Informasi',
            'isi' => $isi,
            'status' => 1,
            'ip_address' => $this->input->ip_address(),
        ]);

        redirect_with('success', 'Permohonan informasi sudah dikirim ke PPID Kalurahan Sindumartani.', 'permohonan-informasi');
    }

    private function daftar(string $tautan, int $kategori)
    {
        $this->hak_akses_menu($tautan);

        return view('theme::partials.pusat-informasi.daftar', [
            'kategori' => $kategori,
        ]);
    }
}
