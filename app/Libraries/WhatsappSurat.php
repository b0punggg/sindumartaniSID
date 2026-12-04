<?php

namespace App\Libraries;

use App\Models\LogSurat;
use App\Models\PermohonanSurat;
use App\Models\User;
use GuzzleHttp\Client;
use Throwable;

defined('BASEPATH') || exit('No direct script access allowed');

class WhatsappSurat
{
    public static function warga(?PermohonanSurat $permohonan, string $pesan, bool $lampirkanPdf = false): void
    {
        if (! $permohonan) {
            return;
        }

        $nomor = $permohonan->no_hp_aktif ?: $permohonan->penduduk?->telepon;
        if (! $nomor) {
            return;
        }

        if ($lampirkanPdf) {
            $berkas = self::berkasSurat($permohonan);
            if ($berkas) {
                self::dokumen($nomor, $pesan, $berkas['path'], $berkas['nama']);

                return;
            }
        }

        self::teks($nomor, $pesan);
    }

    public static function kirimTeks(string $nomor, string $pesan): bool
    {
        return self::teks($nomor, $pesan);
    }

    public static function petugas(string $peran, string $pesan): void
    {
        foreach (self::nomorPetugas($peran) as $nomor) {
            self::teks($nomor, $pesan);
        }
    }

    public static function judul(?PermohonanSurat $permohonan): string
    {
        return $permohonan?->surat?->nama ?: 'surat';
    }

    public static function namaWarga(?PermohonanSurat $permohonan): string
    {
        return $permohonan?->penduduk?->nama ?: 'pemohon';
    }

    private static function berkasSurat(PermohonanSurat $permohonan): ?array
    {
        $nomor = $permohonan->isian_form['nomor'] ?? null;
        $log   = LogSurat::query()
            ->where('id_format_surat', $permohonan->id_surat)
            ->when($nomor, static fn ($query) => $query->where('no_surat', $nomor))
            ->whereNotNull('nama_surat')
            ->latest('id')
            ->first();

        if (! $log) {
            return null;
        }

        $path = FCPATH . LOKASI_ARSIP . $log->nama_surat;
        if (! is_file($path)) {
            return null;
        }

        return [
            'path' => $path,
            'nama' => basename($log->nama_surat),
        ];
    }

    /**
     * @return list<string>
     */
    private static function nomorPetugas(string $peran): array
    {
        $kadesId  = kades()?->id;
        $sekdesId = sekdes()?->id;
        $nomor    = [];

        $users = User::with(['pamong.penduduk'])->where('active', 1)->get();

        foreach ($users as $user) {
            $jabatan = $user->pamong->jabatan_id ?? null;
            $cocok   = match ($peran) {
                'lurah' => $kadesId && $jabatan == $kadesId,
                'carik' => $sekdesId && $jabatan == $sekdesId,
                default => $jabatan != $kadesId && $jabatan != $sekdesId && can('b', 'permohonan-surat', false, false, $user),
            };

            $telepon = $user->pamong?->penduduk?->telepon;
            if ($cocok && $telepon) {
                $nomor[$telepon] = $telepon;
            }
        }

        return array_values($nomor);
    }

    private static function teks(string $nomor, string $pesan): bool
    {
        $atur = self::atur();
        if (! $atur || $nomor === '') {
            return false;
        }

        return self::kirim($atur['url'], [
            'pengirim' => $atur['pengirim'],
            'tujuan'   => $nomor,
            'pesan'    => $pesan,
        ], $atur['token']);
    }

    private static function dokumen(string $nomor, string $pesan, string $path, string $nama): void
    {
        $atur = self::atur();
        if (! $atur || ! is_file($path)) {
            self::teks($nomor, $pesan);

            return;
        }

        try {
            $client = new Client(['timeout' => 60, 'http_errors' => false]);
            $jawaban = $client->post($atur['dokumen_url'], [
                'headers'   => self::header($atur['token']),
                'multipart' => [
                    ['name' => 'pengirim', 'contents' => $atur['pengirim']],
                    ['name' => 'tujuan', 'contents' => $nomor],
                    ['name' => 'pesan', 'contents' => $pesan],
                    [
                        'name'     => 'berkas',
                        'contents' => fopen($path, 'r'),
                        'filename' => $nama,
                    ],
                ],
            ]);

            if ($jawaban->getStatusCode() >= 300) {
                log_message('error', 'WhatsApp dokumen gagal: ' . $jawaban->getStatusCode());
                self::teks($nomor, $pesan);
            }
        } catch (Throwable $e) {
            log_message('error', 'WhatsApp dokumen gagal: ' . $e->getMessage());
            self::teks($nomor, $pesan);
        }
    }

    private static function kirim(string $url, array $isi, string $token): bool
    {
        try {
            $client  = new Client(['timeout' => 20, 'http_errors' => false]);
            $jawaban = $client->post($url, [
                'headers' => self::header($token),
                'json'    => $isi,
            ]);

            if ($jawaban->getStatusCode() >= 300) {
                log_message('error', 'WhatsApp gagal: ' . $jawaban->getStatusCode());

                return false;
            }

            return true;
        } catch (Throwable $e) {
            log_message('error', 'WhatsApp gagal: ' . $e->getMessage());

            return false;
        }
    }

    private static function header(string $token): array
    {
        $header = ['Accept' => 'application/json'];
        if ($token !== '') {
            $header['Authorization'] = 'Bearer ' . $token;
        }

        return $header;
    }

    private static function atur(): ?array
    {
        $path = FCPATH . 'desa/config/whatsapp.php';
        if (! is_file($path)) {
            return null;
        }

        $atur = include $path;
        if (! is_array($atur) || empty($atur['aktif']) || empty($atur['url'])) {
            return null;
        }

        $dokumen = (string) ($atur['dokumen_url'] ?? '');
        if ($dokumen === '' && str_ends_with((string) $atur['url'], '/kirim')) {
            $dokumen = substr((string) $atur['url'], 0, -strlen('/kirim')) . '/dokumen';
        }

        return [
            'url'         => (string) $atur['url'],
            'dokumen_url' => $dokumen,
            'token'       => (string) ($atur['token'] ?? ''),
            'pengirim'    => (string) ($atur['pengirim'] ?? ''),
        ];
    }
}
