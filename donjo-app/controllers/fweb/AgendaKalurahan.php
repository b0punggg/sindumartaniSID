<?php

defined('BASEPATH') || exit('No direct script access allowed');

class AgendaKalurahan extends Web_Controller
{
    public function index()
    {
        $this->hak_akses_menu('agenda');

        $agenda = DB::table('agenda as agenda')
            ->join('artikel as artikel', 'artikel.id', '=', 'agenda.id_artikel')
            ->where('agenda.config_id', identitas('id'))
            ->where('artikel.enabled', 1)
            ->where(static function ($query): void {
                $query->where('artikel.tipe', 'agenda')->orWhere('artikel.id_kategori', 1000);
            })
            ->orderBy('agenda.tgl_agenda')
            ->get(['artikel.judul', 'artikel.slug', 'artikel.tgl_upload', 'agenda.tgl_agenda', 'agenda.lokasi_kegiatan', 'agenda.koordinator_kegiatan'])
            ->map(static function ($baris): array {
                $saat = \Carbon\Carbon::parse($baris->tgl_agenda);
                $unggah = \Carbon\Carbon::parse($baris->tgl_upload);
                $koordinator = trim((string) $baris->koordinator_kegiatan);
                $lokasi = trim((string) $baris->lokasi_kegiatan);
                $lencana = $koordinator !== '' ? $koordinator : $lokasi;
                $rincian = array_values(array_filter([
                    $lokasi !== '' && $lokasi !== $lencana ? 'Lokasi: ' . $lokasi : '',
                    $koordinator !== '' && $koordinator !== $lencana ? 'Koordinator: ' . $koordinator : '',
                ]));

                return [
                    'tanggal' => $saat->format('Y-m-d'),
                    'jam' => $saat->format('H:i'),
                    'judul' => $baris->judul,
                    'lencana' => $lencana,
                    'rincian' => $rincian,
                    'url' => site_url('artikel/' . buat_slug([
                        'thn' => $unggah->year,
                        'bln' => $unggah->month,
                        'hri' => $unggah->day,
                        'slug' => $baris->slug,
                    ])),
                ];
            })
            ->values();

        return view('theme::partials.agenda.index', [
            'agenda' => $agenda,
            'hariIni' => \Carbon\Carbon::now()->format('Y-m-d'),
        ]);
    }
}
