@extends('theme::layouts.full-content')

@section('content')
    @php
        $isiHalaman = (string) $isi;
        $polaAlur = '#<details class="item(?: alur)?">\s*<summary><span class="judul">(?:Tugas dan Tanggung Jawab PPID|Alur PPID)</span></summary>.*?</details>#s';
        if (preg_match($polaAlur, $isiHalaman, $temuAlur)) {
            $blokAlur = preg_replace('#<details class="item(?: alur)?">#', '<details class="item alur">', $temuAlur[0], 1);
            $blokAlur = preg_replace('#(<span class="judul">)(?:Tugas dan Tanggung Jawab PPID|Alur PPID)(</span>)#', '$1Alur PPID$2', $blokAlur, 1);
            $blokAlur = preg_replace('#(<div class="isi">)\s*Tugas dan tanggung jawab PPID di sini\.\s*(</div>)#', '$1$2', $blokAlur, 1);
            $gambarAlur = base_url('desa/upload/artikel/alur-ppid.jpg');
            if (! str_contains($blokAlur, '<img')) {
                $blokAlur = preg_replace(
                    '#<div class="isi">\s*</div>#',
                    '<div class="isi"><img src="' . $gambarAlur . '" alt="Alur Permohonan Informasi Publik PPID Kalurahan" width="384" height="1024"></div>',
                    $blokAlur,
                    1
                );
            }
            $blokAlur = str_replace('src="desa/upload/artikel/alur-ppid.jpg"', 'src="' . $gambarAlur . '"', $blokAlur);
            $isiHalaman = str_replace($temuAlur[0], '', $isiHalaman);
            $isiHalaman = preg_replace(
                '#<details class="item(?: sop)?">\s*<summary><span class="judul">(?:Visi dan Misi PPID|Standar Operasional Prosedur)</span>#',
                $blokAlur . '$0',
                $isiHalaman,
                1
            );
        }
        $kartuSop = app('view')->make('theme::partials.ppid.sop-kartu')->render();
        $isiHalaman = preg_replace(
            '#<details class="item(?: sop)?">\s*<summary><span class="judul">(?:Visi dan Misi PPID|Standar Operasional Prosedur)</span></summary>.*?</details>#s',
            $kartuSop,
            $isiHalaman,
            1
        );
        $namaSk = [
            'Ketentuan' => 'SK PPID Kalurahan',
            'Sarana Prasarana' => 'SK Tim SPM Kalurahan',
            'SK PPID Kalurahan' => 'SK PPID Kalurahan',
            'SK Tim PPID' => 'SK Tim PPID',
            'SK Tim SPM Kalurahan' => 'SK Tim SPM Kalurahan',
            'SK Pengesahan SOP' => 'SK Pengesahan SOP',
            'SK Daftar Informasi Publik' => 'SK Daftar Informasi Publik',
            'SK Daftar Informasi Publik Dikecualikan' => 'SK Daftar Informasi Publik Dikecualikan',
        ];
        $berkasSk = [
            'SK PPID Kalurahan' => 'desa/upload/artikel/sk-ppid-kalurahan.pdf',
            'SK Tim PPID' => 'desa/upload/artikel/sk-tim-ppid.pdf',
            'SK Tim SPM Kalurahan' => 'desa/upload/artikel/sk-tim-spm-kalurahan.pdf',
            'SK Pengesahan SOP' => 'desa/upload/artikel/sk-pengesahan-sop.pdf',
            'SK Daftar Informasi Publik' => 'desa/upload/artikel/sk-daftar-informasi-publik.pdf',
            'SK Daftar Informasi Publik Dikecualikan' => 'desa/upload/artikel/sk-daftar-informasi-publik-dikecualikan.pdf',
        ];
        $isiHalaman = preg_replace_callback(
            '#<details class="item(?: sk)?">\s*<summary><span class="judul">([^<]+)</span></summary>(.*?)</details>#s',
            static function (array $cocok) use ($namaSk, $berkasSk): string {
                $judulAsal = trim($cocok[1]);
                if (! isset($namaSk[$judulAsal])) {
                    return $cocok[0];
                }
                $judul = $namaSk[$judulAsal];
                $tautan = '';
                if (preg_match('#(?:href|src)=["\']([^"\']+\.pdf(?:\?[^"\']*)?)["\']#i', $cocok[2], $tautanCocok)) {
                    $tautan = $tautanCocok[1];
                }
                if ($tautan === '' && is_file(FCPATH . ($berkasSk[$judul] ?? ''))) {
                    $tautan = base_url($berkasSk[$judul]);
                } elseif ($tautan !== '' && ! preg_match('#^https?://#i', $tautan)) {
                    $tautan = base_url(ltrim($tautan, '/'));
                }
                $unduh = '';
                $pratinjau = '';
                if ($tautan !== '') {
                    $tautanAman = e($tautan);
                    $unduh = '<a class="sk-unduh" href="' . $tautanAman . '" download><i class="fa fa-download" aria-hidden="true"></i> Unduh PDF</a>';
                    $pratinjau = '<iframe class="sk-pratinjau" src="' . $tautanAman . '" title="' . e($judul) . '"></iframe>';
                }
                return '<details class="item sk"><summary><span class="judul">' . e($judul) . '</span></summary><div class="isi"><div class="sk-kepala"><span class="sk-nama"><i class="fa fa-file-pdf-o" aria-hidden="true"></i> ' . e($judul) . '</span>' . $unduh . '</div>' . $pratinjau . '</div></details>';
            },
            $isiHalaman
        );
        $halamanPpid = str_contains($isiHalaman, 'Alur PPID')
            || str_contains($isiHalaman, 'SK PPID Kalurahan')
            || str_contains($isiHalaman, 'Standar Operasional Prosedur');
        if ($halamanPpid) {
            $urutanSk = [
                'SK Pengesahan SOP',
                'SK Daftar Informasi Publik',
                'SK Daftar Informasi Publik Dikecualikan',
            ];
            foreach ($urutanSk as $judulTambahan) {
                if (str_contains($isiHalaman, $judulTambahan)) {
                    continue;
                }
                $isiHalaman = preg_replace(
                    '#</div>\s*$#',
                    '<details class="item sk"><summary><span class="judul">' . e($judulTambahan) . '</span></summary><div class="isi"><div class="sk-kepala"><span class="sk-nama"><i class="fa fa-file-pdf-o" aria-hidden="true"></i> ' . e($judulTambahan) . '</span></div></div></details></div>',
                    $isiHalaman,
                    1
                );
            }
        }
    @endphp
    <article class="bpjs-halaman-artikel">
        {!! $isiHalaman !!}
    </article>
@endsection
