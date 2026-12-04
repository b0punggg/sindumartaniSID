@php
    $menuUtama = \App\Models\Menu::query()
        ->where('parrent', 0)
        ->where('enabled', 1)
        ->with(['childrens' => function ($query) {
            $query->where('nama', '!=', '')->orderByRaw('coalesce(urut, 0)')->orderBy('id');
        }])
        ->orderByRaw('coalesce(urut, 0)')
        ->orderBy('id')
        ->get();

    $fotoBawaan = gambar_desa($desa['kantor_desa'] ?? '', true);
    $kalimatMenu = [
        'data-wilayah' => 'Sebaran padukuhan dan batas wilayah Kalurahan Sindumartani.',
        'statistik/0' => 'Pendidikan penduduk yang tercatat dalam kartu keluarga.',
        'statistik/14' => 'Pendidikan yang sedang ditempuh warga kalurahan.',
        'statistik/1' => 'Sebaran pekerjaan penduduk Kalurahan Sindumartani.',
        'statistik/3' => 'Komposisi agama penduduk kalurahan.',
        'statistik/4' => 'Jumlah penduduk laki-laki dan perempuan.',
        'statistik/7' => 'Sebaran golongan darah warga kalurahan.',
        'statistik/12' => 'Penduduk menurut kelompok umur.',
        'statistik_k/2' => 'Warga penerima bantuan raskin di kalurahan.',
        'statistik_k/3' => 'Warga penerima jaminan kesehatan.',
        'statistik/13' => 'Status kewarganegaraan penduduk kalurahan.',
        'statistik_k/1' => 'Sebaran kelas sosial penduduk kalurahan.',
        'peraturan-desa' => 'Peraturan dan produk hukum Kalurahan Sindumartani.',
        'sop/kependudukan' => 'Standar operasional prosedur layanan administrasi kependudukan.',
        'sop/pertanahan' => 'Standar operasional prosedur layanan administrasi pertanahan.',
        'sop/umum' => 'Standar operasional prosedur layanan administrasi umum.',
        'laporan-kalurahan' => 'Laporan pertanggungjawaban dan laporan kegiatan Kalurahan Sindumartani.',
        'keputusan-lurah' => 'Keputusan Lurah Kalurahan Sindumartani.',
        'transparansi' => 'Anggaran pendapatan, belanja, dan pembiayaan APBKal Sindumartani.',
        'agenda' => 'Jadwal kegiatan Kalurahan Sindumartani.',
        'informasi-berkala' => 'Informasi publik yang wajib disediakan secara berkala.',
        'informasi-serta-merta' => 'Informasi yang wajib diumumkan segera kepada masyarakat.',
        'informasi-setiap-saat' => 'Informasi yang wajib tersedia setiap saat.',
        'permohonan-informasi' => 'Ajukan permohonan informasi publik kepada PPID Kalurahan Sindumartani.',
        'artikel/112' => 'Bagan dan petugas PPID Kalurahan Sindumartani.',
        'artikel/113' => 'Tugas pokok dan fungsi PPID Kalurahan Sindumartani.',
        'artikel/142' => 'Jam layanan dan cara mendapatkan informasi dari PPID Kalurahan Sindumartani.',
        'informasi_publik' => 'Informasi publik yang disediakan kalurahan.',
        'pengaduan' => 'Sampaikan aspirasi dan laporan kepada kalurahan.',
        'kebudayaan' => 'Adat, seni, bahasa, dan warisan budaya Kalurahan Sindumartani.',
        'form-survei-kepuasan-masyarakat' => 'Isi survei kepuasan masyarakat atas pelayanan Kalurahan Sindumartani.',
        'hasil-survei-kepuasan-masyarakat' => 'Hasil survei kepuasan masyarakat Kalurahan Sindumartani.',
        'lapak' => 'Produk dan usaha warga Kalurahan Sindumartani.',
        'galeri' => 'Kumpulan foto kegiatan kalurahan.',
        'media' => 'Video dan foto kegiatan Kalurahan Sindumartani.',
        'pemerintah' => 'Aparatur pemerintah Kalurahan Sindumartani dan kehadirannya hari ini.',
        'pembangunan' => 'Kegiatan pembangunan yang berjalan di kalurahan.',
        'inventaris' => 'Daftar aset dan inventaris milik kalurahan.',
        'status-sdgs' => 'Capaian tujuan pembangunan berkelanjutan kalurahan.',
        'data-vaksinasi' => 'Data vaksinasi warga Kalurahan Sindumartani.',
        'dpt' => 'Daftar calon pemilih di kalurahan.',
        'struktur-organisasi-dan-tata-kerja' => 'Struktur organisasi dan tata kerja pemerintahan kalurahan.',
        'data-kesehatan/stunting' => 'Data kesehatan dan kasus stunting di kalurahan.',
        'artikel/32' => 'Informasi dasar wilayah Kalurahan Sindumartani.',
        'artikel/34' => 'Gambaran masyarakat dan kehidupan warga kalurahan.',
        'artikel/59' => 'Potensi penduduk, pendidikan, dan sumber daya kalurahan.',
        'artikel/92' => 'Susunan pamong dan perangkat Kalurahan Sindumartani.',
        'artikel/93' => 'Visi dan misi Lurah Kalurahan Sindumartani.',
        'artikel/104' => 'Pengurus Pemberdayaan Kesejahteraan Keluarga kalurahan.',
        'artikel/105' => 'Pengurus Karang Taruna Karya Remaja Sindumartani.',
        'lkk' => 'Dokumen lembaga kemasyarakatan kalurahan: PKK, LPMKal, Karang Taruna, dan Posyandu.',
        'lkk/pkk' => 'Data pengurus dan SK TP PKK Kalurahan Sindumartani.',
        'lkk/lpmkal' => 'Data pengurus LPMKal Kalurahan Sindumartani.',
        'lkk/karang-taruna' => 'Data pengurus Karang Taruna Kalurahan Sindumartani.',
        'lkk/posyandu' => 'SK Posyandu padukuhan Kalurahan Sindumartani.',
        'artikel/107' => 'Profil Lurah Kalurahan Sindumartani.',
        'artikel/108' => 'Anggota Badan Permusyawaratan Kalurahan Sindumartani.',
        'artikel/118' => 'Struktur organisasi dan tata kerja pemerintahan kalurahan.',
    ];
    $fotoTerkait = [
        'pemerintah' => '1622975777_Foto Perangkat Kalurahan Sindumartani.jpeg',
        'struktur-organisasi-dan-tata-kerja' => '1622975777_Foto Perangkat Kalurahan Sindumartani.jpeg',
    ];

    $idArtikel = [];
    foreach ($menuUtama as $itemMenu) {
        foreach ($itemMenu->childrens as $anakMenuAwal) {
            if (preg_match('#^artikel/(\d+)$#', (string) $anakMenuAwal->link, $cocokArtikel)) {
                $idArtikel[] = (int) $cocokArtikel[1];
            }
        }
    }
    $artikelMenu = $idArtikel === []
        ? collect()
        : \App\Models\Artikel::query()->whereIn('id', array_unique($idArtikel))->get(['id', 'gambar', 'isi'])->keyBy('id');

    $fotoArtikel = function (?string $gambar) use ($fotoBawaan) {
        $gambar = trim((string) $gambar);
        if ($gambar === '') {
            return $fotoBawaan;
        }
        $lokasi = FCPATH . LOKASI_FOTO_ARTIKEL;
        if (is_file($lokasi . 'sedang_' . $gambar)) {
            return AmbilFotoArtikel($gambar, 'sedang');
        }
        if (is_file($lokasi . $gambar)) {
            return base_url(LOKASI_FOTO_ARTIKEL . rawurlencode($gambar));
        }

        return $fotoBawaan;
    };

    $ringkasTeks = function (?string $html) {
        $teks = html_entity_decode(strip_tags((string) $html), ENT_QUOTES, 'UTF-8');
        $teks = preg_replace('/\[\[[^\]]+\]\]/', ' ', $teks);
        $teks = trim(preg_replace('/\s+/u', ' ', $teks));
        if ($teks === '' || mb_stripos($teks, 'contoh (sila edit') !== false) {
            return '';
        }
        if (preg_match('/\bNo\s+Nama\b/iu', $teks)) {
            return '';
        }
        if (mb_strlen($teks) > 150) {
            $potong = mb_substr($teks, 0, 150);
            $spasi = mb_strrpos($potong, ' ');
            if ($spasi !== false && $spasi > 80) {
                $potong = mb_substr($potong, 0, $spasi);
            }
            $teks = rtrim($potong, '.,;:') . '…';
        }

        return $teks;
    };

    $cuplikanMenu = [];
    foreach ($menuUtama as $itemMenu) {
        foreach ($itemMenu->childrens as $anakMenuAwal) {
            if (trim((string) $anakMenuAwal->nama) === '') {
                continue;
            }
            $tautan = (string) $anakMenuAwal->link;
            $foto = $fotoBawaan;
            $keterangan = '';
            if (preg_match('#^artikel/(\d+)$#', $tautan, $cocokArtikel)) {
                $artikel = $artikelMenu->get((int) $cocokArtikel[1]);
                if ($artikel) {
                    $foto = $fotoArtikel($artikel->gambar);
                    $keterangan = $ringkasTeks($artikel->isi);
                }
            } elseif (isset($fotoTerkait[$tautan])) {
                $foto = $fotoArtikel($fotoTerkait[$tautan]);
            }
            if ($keterangan === '') {
                $keterangan = $kalimatMenu[$tautan] ?? (str_starts_with($tautan, 'status-idm/')
                    ? 'Status indeks desa membangun Kalurahan Sindumartani.'
                    : 'Lihat ' . $anakMenuAwal->nama . ' di Kalurahan Sindumartani.');
            }
            $cuplikanMenu[$anakMenuAwal->id] = [
                'foto' => $foto,
                'judul' => $anakMenuAwal->nama,
                'keterangan' => $keterangan,
            ];
        }
    }
@endphp
<nav class="bpjs-nav" aria-label="Menu utama">
    <ul id="bpjs-menu" class="bpjs-menu">
        @foreach ($menuUtama as $item)
            @php
                $anakMenu = $item->childrens->filter(fn ($anak) => trim((string) $anak->nama) !== '');
            @endphp
            <li>
                @if ($anakMenu->isNotEmpty())
                    <button class="bpjs-menu-induk" type="button" aria-expanded="false" aria-controls="bpjs-mega-{{ $item->id }}">
                        {{ $item->nama }}
                        <i class="fa fa-angle-down" aria-hidden="true"></i>
                    </button>
                    @php $awalMenu = $cuplikanMenu[$anakMenu->first()->id]; @endphp
                    <div class="bpjs-mega" id="bpjs-mega-{{ $item->id }}">
                        <div class="bpjs-mega-judul">
                            <h2>{{ $item->nama }}</h2>
                        </div>
                        <ul class="bpjs-mega-daftar">
                            @foreach ($anakMenu as $anak)
                                @php $dataAnak = $cuplikanMenu[$anak->id]; @endphp
                                <li>
                                    <a href="{{ $anak->link_url }}" class="{{ $loop->first ? 'is-aktif' : '' }}" data-foto="{{ $dataAnak['foto'] }}" data-judul="{{ $dataAnak['judul'] }}" data-keterangan="{{ $dataAnak['keterangan'] }}">
                                        <span>{{ $anak->nama }}</span>
                                        <i class="fa fa-long-arrow-right" aria-hidden="true"></i>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        <div class="bpjs-mega-kanan">
                            <img src="{{ $awalMenu['foto'] }}" alt="{{ $awalMenu['judul'] }}">
                            <div class="bpjs-mega-kartu">
                                <strong>{{ $awalMenu['judul'] }}</strong>
                                <p>{{ $awalMenu['keterangan'] }}</p>
                            </div>
                        </div>
                    </div>
                @else
                    <a href="{{ $item->link_url }}">{{ $item->nama }}</a>
                @endif
            </li>
        @endforeach
    </ul>
</nav>
<script>
    (function () {
        var nav = document.querySelector('.bpjs-nav');
        if (!nav) return;
        var induk = nav.querySelectorAll('.bpjs-menu-induk');

        var tutup = function () {
            induk.forEach(function (tombol) {
                tombol.setAttribute('aria-expanded', 'false');
                tombol.parentElement.classList.remove('is-open');
            });
        };

        var tempatkan = function (panel) {
            if (window.innerWidth <= 760) {
                panel.style.top = '';
                return;
            }
            var batas = nav.getBoundingClientRect();
            panel.style.top = Math.round(batas.bottom) + 'px';
        };

        var tampilkan = function (tautan) {
            var panel = tautan.closest('.bpjs-mega');
            if (!panel) return;
            var gambar = panel.querySelector('.bpjs-mega-kanan img');
            var judul = panel.querySelector('.bpjs-mega-kartu strong');
            var keterangan = panel.querySelector('.bpjs-mega-kartu p');
            var foto = tautan.getAttribute('data-foto');
            if (gambar && foto && gambar.getAttribute('src') !== foto) {
                gambar.style.opacity = '0.45';
                gambar.onload = function () {
                    gambar.style.opacity = '1';
                };
                gambar.src = foto;
                gambar.alt = tautan.getAttribute('data-judul') || '';
                if (gambar.complete) gambar.style.opacity = '1';
            }
            if (judul) judul.textContent = tautan.getAttribute('data-judul') || '';
            if (keterangan) keterangan.textContent = tautan.getAttribute('data-keterangan') || '';
            panel.querySelectorAll('.bpjs-mega-daftar a.is-aktif').forEach(function (aktif) {
                aktif.classList.remove('is-aktif');
            });
            tautan.classList.add('is-aktif');
        };

        nav.querySelectorAll('.bpjs-mega-daftar a').forEach(function (tautan) {
            tautan.addEventListener('mouseenter', function () {
                tampilkan(tautan);
            });
            tautan.addEventListener('focus', function () {
                tampilkan(tautan);
            });
        });

        induk.forEach(function (tombol) {
            tombol.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                var sudah = tombol.getAttribute('aria-expanded') === 'true';
                var panel = document.getElementById(tombol.getAttribute('aria-controls'));
                tutup();
                if (!sudah && panel) {
                    tombol.setAttribute('aria-expanded', 'true');
                    tombol.parentElement.classList.add('is-open');
                    tempatkan(panel);
                    var awal = panel.querySelector('.bpjs-mega-daftar a');
                    if (awal) tampilkan(awal);
                }
            });
        });

        document.addEventListener('click', function (event) {
            if (!nav.contains(event.target)) tutup();
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') tutup();
        });
        window.addEventListener('resize', function () {
            var terbuka = nav.querySelector('.bpjs-menu > li.is-open .bpjs-mega');
            if (terbuka) tempatkan(terbuka);
        });
        window.addEventListener('scroll', function () {
            var terbuka = nav.querySelector('.bpjs-menu > li.is-open .bpjs-mega');
            if (terbuka && window.innerWidth > 760) tempatkan(terbuka);
        }, true);
    })();
</script>
