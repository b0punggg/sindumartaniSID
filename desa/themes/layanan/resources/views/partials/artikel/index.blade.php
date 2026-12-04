@extends('theme::template')

@section('layout')
    @php
        $beranda = empty($judul_kategori ?? null) && empty($cari ?? null) && (int) request('page', 1) === 1;
        $judulHalaman = $judul_kategori ?? 'Artikel terkini';
        if (is_array($judulHalaman)) {
            $judulHalaman = collect($judulHalaman)->first();
        }
    @endphp

    @if ($beranda)
        @php
            $configId = identitas('id');
            $jumlahPenduduk = DB::table('tweb_penduduk')->where('config_id', $configId)->where('status_dasar', 1)->count();
            $jumlahKeluarga = DB::table('tweb_keluarga')->where('config_id', $configId)->count();
            $jumlahWilayah = DB::table('tweb_wil_clusterdesa')->where('config_id', $configId)->where('rt', '0')->where('rw', '0')->count();
            $luasCincin = function (array $cincin): float {
                $jumlahTitik = count($cincin);
                if ($jumlahTitik < 3) {
                    return 0.0;
                }
                if ($cincin[0] !== $cincin[$jumlahTitik - 1]) {
                    $cincin[] = $cincin[0];
                    $jumlahTitik++;
                }
                $jumlah = 0.0;
                for ($i = 0; $i < $jumlahTitik - 1; $i++) {
                    $lat1 = deg2rad((float) $cincin[$i][0]);
                    $lng1 = deg2rad((float) $cincin[$i][1]);
                    $lat2 = deg2rad((float) $cincin[$i + 1][0]);
                    $lng2 = deg2rad((float) $cincin[$i + 1][1]);
                    $jumlah += ($lng2 - $lng1) * (2 + sin($lat1) + sin($lat2));
                }

                return abs($jumlah * 6378137 * 6378137 / 2);
            };
            $luasMeter = 0.0;
            $batasWilayah = json_decode((string) DB::table('config')->where('id', $configId)->value('path'), true);
            if (is_array($batasWilayah)) {
                foreach ($batasWilayah as $bagian) {
                    if (! is_array($bagian)) {
                        continue;
                    }
                    foreach ($bagian as $indeks => $cincin) {
                        if (! is_array($cincin) || ! isset($cincin[0][0])) {
                            continue;
                        }
                        $luas = $luasCincin($cincin);
                        $luasMeter += $indeks === 0 ? $luas : -$luas;
                    }
                }
            }
            $luasHa = round(max(0, $luasMeter) / 10000, 2);
            $kabarTanggal = function ($waktu): string {
                $saat = \Carbon\Carbon::parse($waktu);
                $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

                return $hari[$saat->dayOfWeek] . ', ' . $saat->day . ' ' . $bulan[$saat->month] . ' ' . $saat->year;
            };
            $youtubeId = function (?string $url): ?string {
                if ($url && preg_match('~(?:youtu\.be/|youtube\.com/(?:embed/|watch\?v=|shorts/))([A-Za-z0-9_-]{6,})~', $url, $cocok)) {
                    return $cocok[1];
                }

                return null;
            };
            $beritaKabar = collect((new \App\Services\BeritaLama())->daftar(0, 5)['data'])
                ->map(function (array $item) use ($kabarTanggal) {
                    return [
                        'judul' => $item['judul'],
                        'url' => $item['url'],
                        'luar' => false,
                        'tanggal' => $kabarTanggal($item['saat']),
                        'gambar' => $item['gambar'],
                        'video' => false,
                        'ikon' => 'fa-newspaper-o',
                    ];
                })->values();
            $videoKabar = collect(\App\Libraries\YoutubeKalurahan::video())
                ->take(5)
                ->map(function ($item) use ($kabarTanggal) {
                    return [
                        'judul' => $item['judul'],
                        'url' => 'https://www.youtube.com/watch?v=' . $item['id'],
                        'luar' => true,
                        'tanggal' => ! empty($item['terbit']) ? $kabarTanggal($item['terbit']) : '',
                        'gambar' => 'https://i.ytimg.com/vi/' . $item['id'] . '/hqdefault.jpg',
                        'video' => true,
                        'ikon' => 'fa-play-circle',
                    ];
                })->values();
            if ($videoKabar->isEmpty()) {
                $videoKabar = DB::table('gambar_gallery')
                    ->where('config_id', $configId)
                    ->where('enabled', 1)
                    ->where('jenis', 2)
                    ->where('gambar', '!=', '')
                    ->orderByDesc('tgl_upload')
                    ->limit(5)
                    ->get()
                    ->map(function ($item) use ($kabarTanggal, $youtubeId) {
                        $idVideo = $youtubeId($item->gambar);

                        return [
                            'judul' => $item->nama,
                            'url' => $idVideo ? 'https://www.youtube.com/watch?v=' . $idVideo : site_url('galeri/' . ($item->parrent ?: $item->id)),
                            'luar' => (bool) $idVideo,
                            'tanggal' => $kabarTanggal($item->tgl_upload),
                            'gambar' => $idVideo ? 'https://i.ytimg.com/vi/' . $idVideo . '/hqdefault.jpg' : null,
                            'video' => true,
                            'ikon' => 'fa-play-circle',
                        ];
                    })->values();
            }
            if ($videoKabar->isEmpty()) {
                $videoKabar = collect($artikel)->filter(fn ($post) => $youtubeId((string) ($post->isi ?? '')))->take(5)->map(function ($post) use ($kabarTanggal, $youtubeId) {
                    $idVideo = $youtubeId((string) $post->isi);

                    return [
                        'judul' => $post->judul,
                        'url' => 'https://www.youtube.com/watch?v=' . $idVideo,
                        'luar' => true,
                        'tanggal' => $kabarTanggal($post->tgl_upload),
                        'gambar' => 'https://i.ytimg.com/vi/' . $idVideo . '/hqdefault.jpg',
                        'video' => true,
                        'ikon' => 'fa-play-circle',
                    ];
                })->values();
            }
            $fotoKabar = DB::table('artikel')
                ->where('config_id', $configId)
                ->where('enabled', 1)
                ->where('tgl_upload', '<=', \Carbon\Carbon::now())
                ->where('gambar', '!=', '')
                ->orderByDesc('tgl_upload')
                ->get(['judul', 'slug', 'tgl_upload', 'gambar'])
                ->filter(static fn ($item) => is_file(LOKASI_FOTO_ARTIKEL . 'sedang_' . $item->gambar) || is_file(LOKASI_FOTO_ARTIKEL . $item->gambar))
                ->take(5)
                ->map(function ($item) use ($kabarTanggal) {
                    $saat = \Carbon\Carbon::parse($item->tgl_upload);
                    $adaSedang = is_file(LOKASI_FOTO_ARTIKEL . 'sedang_' . $item->gambar);

                    return [
                        'judul' => $item->judul,
                        'url' => site_url('artikel/' . buat_slug([
                            'thn' => $saat->year,
                            'bln' => $saat->month,
                            'hri' => $saat->day,
                            'slug' => $item->slug,
                        ])),
                        'luar' => false,
                        'tanggal' => $kabarTanggal($item->tgl_upload),
                        'gambar' => $adaSedang ? AmbilFotoArtikel($item->gambar, 'sedang') : base_url(LOKASI_FOTO_ARTIKEL . $item->gambar),
                        'video' => false,
                        'ikon' => 'fa-camera',
                    ];
                })->values();
            if ($fotoKabar->isEmpty()) {
                $fotoAnak = DB::table('gambar_gallery')
                    ->where('config_id', $configId)
                    ->where('enabled', 1)
                    ->where('jenis', '!=', 2)
                    ->where('parrent', '>', 0)
                    ->where('gambar', '!=', '')
                    ->orderByDesc('tgl_upload')
                    ->limit(5)
                    ->get();
                $fotoSumber = $fotoAnak->isNotEmpty()
                    ? $fotoAnak
                    : DB::table('gambar_gallery')->where('config_id', $configId)->where('enabled', 1)->where('jenis', '!=', 2)->where('parrent', 0)->orderByDesc('tgl_upload')->limit(5)->get();
                $fotoKabar = $fotoSumber->map(function ($item) use ($kabarTanggal) {
                    $ada = $item->gambar && is_file(LOKASI_GALERI . 'kecil_' . $item->gambar);

                    return [
                        'judul' => $item->nama,
                        'url' => site_url('galeri/' . ($item->parrent ?: $item->id)),
                        'luar' => false,
                        'tanggal' => $kabarTanggal($item->tgl_upload),
                        'gambar' => $ada ? AmbilGaleri($item->gambar, 'kecil') : null,
                        'video' => false,
                        'ikon' => 'fa-camera',
                    ];
                })->values();
            }
            $panelKabar = [
                'berita' => ['nama' => 'Berita', 'items' => $beritaKabar, 'lebih' => site_url('berita'), 'kosong' => 'Belum ada berita.'],
                'video' => ['nama' => 'Video', 'items' => $videoKabar, 'lebih' => site_url('media'), 'kosong' => 'Belum ada video.'],
                'foto' => ['nama' => 'Foto', 'items' => $fotoKabar, 'lebih' => site_url('media') . '#galeri-foto', 'kosong' => 'Belum ada foto.'],
            ];
        @endphp

        @php
            $saatWib = \Carbon\Carbon::now('Asia/Jakarta');
            $hariKerja = $saatWib->dayOfWeekIso;
            $menitKerja = $saatWib->hour * 60 + $saatWib->minute;
            $masihHariIni = $hariKerja <= 5 && $menitKerja < 8 * 60;
            if ($hariKerja <= 5 && $menitKerja >= 8 * 60 && $menitKerja < 12 * 60) {
                $statusJam = 'buka';
            } elseif ($hariKerja <= 5 && $menitKerja >= 12 * 60 && $menitKerja < 13 * 60) {
                $statusJam = 'istirahat';
            } elseif ($hariKerja <= 5 && $menitKerja >= 13 * 60 && $menitKerja < 14 * 60 + 30) {
                $statusJam = 'buka';
            } else {
                $statusJam = 'tutup';
            }
            $judulJam = $statusJam === 'buka' ? 'Sedang buka' : ($statusJam === 'istirahat' ? 'Sedang istirahat' : 'Sedang tutup');
            $barisJam = $statusJam === 'buka'
                ? 'Senin–Jumat, 08.00–14.30 WIB'
                : ($statusJam === 'istirahat'
                    ? 'Layanan kembali pukul 13.00'
                    : ($masihHariIni ? 'Buka pukul 08.00 WIB' : ($hariKerja < 5 ? 'Buka lagi besok, 08.00 WIB' : 'Buka lagi Senin, 08.00 WIB')));
            $catatanJam = $statusJam === 'tutup' ? 'Senin–Jumat, 08.00–14.30 WIB' : 'Istirahat 12.00–13.00';
        @endphp
        <section class="bpjs-hero" id="bpjs-hero">
            <div class="bpjs-jam-bar">
                <div class="bpjs-jam is-{{ $statusJam }}" id="bpjs-jam" role="status">
                    <i class="bpjs-jam-lampu" aria-hidden="true"></i>
                    <div>
                        <strong>{{ $judulJam }}</strong>
                        <span>{{ $barisJam }}</span>
                        <em>{{ $catatanJam }}</em>
                    </div>
                </div>
            </div>
            <div class="bpjs-hero-slides">
                <article class="bpjs-hero-slide is-active">
                    <div class="bpjs-wrap bpjs-hero-grid">
                        <div class="bpjs-hero-copy">
                            <h1>Layanan Warga,<br>Lebih Dekat</h1>
                            <p>Untuk warga {{ ucwords(setting('sebutan_desa')) }} {{ $desa['nama_desa'] }} sampai kapan pun dibutuhkan.</p>
                        </div>
                    </div>
                </article>
                <article class="bpjs-hero-slide">
                    <div class="bpjs-wrap bpjs-hero-grid">
                        <div class="bpjs-hero-copy">
                            <h1>Urusan Surat,<br>Lebih Ringan</h1>
                            <p>Ajukan layanan mandiri, pengaduan, dan informasi kalurahan dari satu halaman.</p>
                        </div>
                    </div>
                </article>
                <article class="bpjs-hero-slide bpjs-hero-angka">
                    <div class="bpjs-wrap bpjs-angka">
                        <p class="bpjs-angka-kicker">{{ ucwords(setting('sebutan_desa')) }} {{ $desa['nama_desa'] }}</p>
                        <h2>Kalurahan dalam Angka</h2>
                        <div class="bpjs-stats-row">
                            <div>
                                <i class="fa fa-users"></i>
                                <strong data-count="{{ $jumlahPenduduk }}">{{ number_format($jumlahPenduduk, 0, ',', '.') }}</strong>
                                <span>Penduduk</span>
                            </div>
                            <div>
                                <i class="fa fa-home"></i>
                                <strong data-count="{{ $jumlahKeluarga }}">{{ number_format($jumlahKeluarga, 0, ',', '.') }}</strong>
                                <span>Keluarga</span>
                            </div>
                            <div>
                                <i class="fa fa-map-marker"></i>
                                <strong data-count="{{ $jumlahWilayah }}">{{ number_format($jumlahWilayah, 0, ',', '.') }}</strong>
                                <span>Wilayah</span>
                            </div>
                            <div>
                                <i class="fa fa-map"></i>
                                <strong data-count="{{ $luasHa }}" data-digits="2">{{ number_format($luasHa, 2, ',', '.') }}</strong>
                                <span>Ha Wilayah</span>
                            </div>
                        </div>
                    </div>
                </article>
            </div>
            <img class="bpjs-hero-photo" src="{{ theme_asset('images/lurah-hero.png', ['t' => @filemtime(FCPATH . 'desa/themes/layanan/assets/images/lurah-hero.png')]) }}" alt="Lurah Kalurahan Sindumartani">
            <button class="bpjs-hero-arrow bpjs-hero-prev" type="button" aria-label="Slide sebelumnya"><i class="fa fa-angle-left"></i></button>
            <button class="bpjs-hero-arrow bpjs-hero-next" type="button" aria-label="Slide berikutnya"><i class="fa fa-angle-right"></i></button>
        </section>
        @php
            $tautanStatistik = site_url('data-statistik/jenis-kelamin');
            $pilihanMau = [
                ['Masuk Layanan Mandiri', 'layanan-mandiri'],
                ['Buat Pengaduan', 'pengaduan'],
                ['Lihat Statistik', $tautanStatistik],
                ['Buka Berita', 'berita'],
                ['Transparansi', 'transparansi'],
            ];
            $kotakLayanan = [
                ['UMKM', 'Temukan produk usaha warga kalurahan.', 'lapak', 'fa-shopping-basket'],
                ['Kebudayaan', 'Lihat seni dan tradisi warga kalurahan.', 'kebudayaan', 'fa-paint-brush'],
                ['Pengaduan', 'Sampaikan aspirasi dan laporan Anda.', 'pengaduan', 'fa-comments'],
            ];
            $samarkanNama = function (string $nama): string {
                $nama = trim($nama);
                $panjang = mb_strlen($nama);
                if ($panjang <= 1) {
                    return $nama;
                }
                if ($panjang === 2) {
                    return mb_substr($nama, 0, 1) . '*';
                }

                return mb_substr($nama, 0, 1) . str_repeat('*', $panjang - 2) . mb_substr($nama, -1);
            };
            $statusAduan = [
                1 => ['Menunggu Diproses', 'is-tunggu'],
                2 => ['Sedang Diproses', 'is-proses'],
                3 => ['Selesai Diproses', 'is-selesai'],
            ];
            $aduanKartu = \App\Models\Pengaduan::query()
                ->whereNull('id_pengaduan')
                ->latest('created_at')
                ->limit(2)
                ->get(['nama', 'isi', 'status', 'created_at']);
            $lurah = DB::table('tweb_desa_pamong as pamong')
                ->leftJoin('tweb_penduduk as penduduk', 'penduduk.id', '=', 'pamong.id_pend')
                ->where('pamong.config_id', $configId)
                ->where('pamong.pamong_status', 1)
                ->orderBy('pamong.urut')
                ->first(['penduduk.nama as nama', 'pamong.foto', 'penduduk.foto as foto_penduduk']);
            $namaLurah = trim((string) ($lurah->nama ?? ''));
            $fotoLurah = '';
            foreach ([(string) ($lurah->foto ?? ''), (string) ($lurah->foto_penduduk ?? '')] as $berkasFoto) {
                if ($berkasFoto !== '' && is_file(FCPATH . 'desa/upload/user_pict/' . $berkasFoto)) {
                    $fotoLurah = base_url('desa/upload/user_pict/' . $berkasFoto);
                    break;
                }
            }
            $jabatanLurah = 'Lurah ' . trim((string) identitas('nama_desa'));
            $ringkasSkm = \App\Libraries\SurveiKepuasan::ringkas((int) $configId);
            $respondenSkm = (int) $ringkasSkm['jumlah'];
            $nilaiSkm = $ringkasSkm['nilai'];
            $mutuSkm = null;
            if ($nilaiSkm !== null) {
                $mutuSkm = $ringkasSkm['mutu'];
            }
        @endphp
        <div class="bpjs-mau-wrap">
            <div class="bpjs-mau" id="bpjs-mau">
                <button type="button" class="bpjs-mau-toggle" aria-expanded="false" aria-controls="bpjs-mau-list">
                    <span>
                        <strong>Saya Mau</strong>
                        <small>Masuk Layanan Mandiri</small>
                    </span>
                    <i class="fa fa-angle-down"></i>
                </button>
                <ul id="bpjs-mau-list" class="bpjs-mau-list">
                    @foreach ($pilihanMau as [$nama, $url])
                        <li><a href="{{ str_starts_with($url, 'http') ? $url : site_url($url) }}">{{ $nama }}</a></li>
                    @endforeach
                </ul>
            </div>
        </div>
        <section class="bpjs-visi" aria-label="Visi misi dan survei kepuasan">
            <div class="bpjs-visi-kiri">
                @if ($fotoLurah !== '')
                    <img src="{{ $fotoLurah }}" alt="">
                @else
                    <span class="bpjs-visi-foto" aria-hidden="true"><i class="fa fa-user"></i></span>
                @endif
                <div>
                    <h2>Visi Misi Kalurahan</h2>
                    <p>Terwujudnya Sindumartani Makmur yang Aman, Sehat, Cerdas, Produktif, Berbudaya dan Berakhlak Mulia</p>
                    @if ($namaLurah !== '')
                        <small>-- {{ $namaLurah }}, {{ $jabatanLurah }}</small>
                    @endif
                </div>
            </div>
            <div class="bpjs-skm">
                <h2>Nilai SKM</h2>
                <div class="bpjs-skm-angka">
                    <div>
                        <i class="fa fa-line-chart"></i>
                        <strong>{{ $nilaiSkm === null ? '–' : number_format($nilaiSkm, 2, ',', '.') }}</strong>
                        <span>Nilai SKM</span>
                    </div>
                    <div>
                        <i class="fa fa-smile-o"></i>
                        <strong>{{ $mutuSkm ?? '–' }}</strong>
                        <span>Mutu Pelayanan</span>
                    </div>
                    <div>
                        <i class="fa fa-users"></i>
                        <strong>{{ number_format($respondenSkm, 0, ',', '.') }}</strong>
                        <span>Responden</span>
                    </div>
                </div>
                @if ($nilaiSkm === null)
                    <p>Hasil survei kepuasan masyarakat belum masuk.</p>
                @endif
                <div class="bpjs-skm-aksi">
                    <a class="bpjs-skm-lebih" href="{{ site_url('hasil-survei-kepuasan-masyarakat') }}">Selengkapnya</a>
                    <a class="bpjs-skm-isi" href="{{ site_url('form-survei-kepuasan-masyarakat') }}">Isi Survei</a>
                </div>
            </div>
        </section>
        <section class="bpjs-layanan-pilih" aria-label="Layanan">
            <div class="bpjs-layanan-susun">
                <div class="bpjs-layanan-grid">
                    @foreach ($kotakLayanan as [$nama, $ringkas, $url, $ikon])
                        @php $tautanKartu = str_starts_with($url, 'http') ? $url : site_url($url); @endphp
                        @if ($nama === 'Pengaduan')
                            <article class="bpjs-layanan-kartu is-penuh">
                                <i class="fa {{ $ikon }}"></i>
                                <strong>{{ $nama }}</strong>
                                <span>{{ $ringkas }}</span>
                                @if ($aduanKartu->isNotEmpty())
                                    <ul class="bpjs-layanan-aduan">
                                        @foreach ($aduanKartu as $aduan)
                                            @php
                                                [$labelStatus, $kelasStatus] = $statusAduan[(int) $aduan->status] ?? ['Menunggu Diproses', 'is-tunggu'];
                                                $cuplikan = trim(preg_replace('/\s+/', ' ', strip_tags((string) $aduan->isi)) ?? '');
                                            @endphp
                                            <li>
                                                <i class="fa fa-user"></i>
                                                <div>
                                                    <b>{{ $samarkanNama((string) $aduan->nama) }}</b>
                                                    <small>{{ $aduan->created_at }} | {{ \Illuminate\Support\Str::limit($cuplikan, 48) }}</small>
                                                </div>
                                                <em class="{{ $kelasStatus }}">{{ $labelStatus }}</em>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                                <a href="{{ $tautanKartu }}">Selengkapnya <i class="fa fa-long-arrow-right"></i></a>
                            </article>
                        @else
                            <a class="bpjs-layanan-kartu" href="{{ $tautanKartu }}">
                                <i class="fa {{ $ikon }}"></i>
                                <strong>{{ $nama }}</strong>
                                <span>{{ $ringkas }}</span>
                                <em>Selengkapnya <i class="fa fa-long-arrow-right"></i></em>
                            </a>
                        @endif
                    @endforeach
                </div>
                <aside class="bpjs-masuk" aria-label="Masuk Layanan Mandiri">
                    <img src="{{ theme_asset('images/logo-sindumartani.png') }}" alt="Logo Kalurahan Sindumartani">
                    <h2>Layanan Mandiri<br>Kalurahan Sindumartani</h2>
                    <p>Silakan hubungi operator desa untuk mendapatkan kode PIN anda.</p>
                    <form method="post" action="{{ site_url('layanan-mandiri/cek') }}" autocomplete="off">
                        <input type="hidden" name="{{ $ci->security->get_csrf_token_name() }}" value="{{ $ci->security->get_csrf_hash() }}">
                        <input type="text" name="nik" inputmode="numeric" maxlength="16" placeholder="NIK" autocomplete="off" required>
                        <input id="bpjs-pin" type="password" name="password" inputmode="numeric" maxlength="6" placeholder="PIN" autocomplete="off" required>
                        <label for="bpjs-pin-lihat"><input id="bpjs-pin-lihat" type="checkbox"> Tampilkan PIN</label>
                        <button type="submit">MASUK</button>
                    </form>
                    <div class="bpjs-masuk-tautan">
                        <a href="{{ site_url('layanan-mandiri/masuk-ektp') }}">Masuk dengan e-KTP</a>
                        <a href="{{ site_url('layanan-mandiri/lupa-pin') }}">Lupa PIN</a>
                    </div>
                    <small>OpenSID v{{ AmbilVersi() }}</small>
                </aside>
            </div>
        </section>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var pin = document.getElementById('bpjs-pin');
                var lihat = document.getElementById('bpjs-pin-lihat');
                if (!pin || !lihat) return;
                lihat.addEventListener('change', function () {
                    pin.type = lihat.checked ? 'text' : 'password';
                });
            });
        </script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var mau = document.getElementById('bpjs-mau');
                if (!mau) return;
                var tombol = mau.querySelector('.bpjs-mau-toggle');
                tombol.addEventListener('click', function () {
                    var terbuka = mau.classList.toggle('is-open');
                    tombol.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
                });
                document.addEventListener('click', function (event) {
                    if (!mau.contains(event.target)) {
                        mau.classList.remove('is-open');
                        tombol.setAttribute('aria-expanded', 'false');
                    }
                });
            });
        </script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var root = document.getElementById('bpjs-hero');
                if (!root) return;
                var slides = root.querySelectorAll('.bpjs-hero-slide');
                var index = 0;
                var hitungToken = 0;
                var formatAngka = function (nilai, digit) {
                    var tetap = digit ? nilai.toFixed(digit) : String(Math.round(nilai));
                    var bagian = tetap.split('.');
                    bagian[0] = bagian[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                    return digit ? bagian[0] + ',' + bagian[1] : bagian[0];
                };
                var hitung = function (slide) {
                    var token = ++hitungToken;
                    slide.querySelectorAll('[data-count]').forEach(function (el) {
                        var target = parseFloat(el.getAttribute('data-count')) || 0;
                        var digit = parseInt(el.getAttribute('data-digits') || '0', 10);
                        var mulai = performance.now();
                        var langkah = function (sekarang) {
                            if (token !== hitungToken) return;
                            var maju = Math.min(1, (sekarang - mulai) / 1100);
                            var halus = 1 - Math.pow(1 - maju, 3);
                            el.textContent = formatAngka(target * halus, digit);
                            if (maju < 1) requestAnimationFrame(langkah);
                        };
                        requestAnimationFrame(langkah);
                    });
                };
                var show = function (next) {
                    index = (next + slides.length) % slides.length;
                    slides.forEach(function (slide, i) {
                        slide.classList.toggle('is-active', i === index);
                    });
                    var angka = slides[index].classList.contains('bpjs-hero-angka');
                    root.classList.toggle('is-angka', angka);
                    if (angka) hitung(slides[index]);
                };
                root.querySelector('.bpjs-hero-prev').addEventListener('click', function () { show(index - 1); });
                root.querySelector('.bpjs-hero-next').addEventListener('click', function () { show(index + 1); });
                var kartuJam = document.getElementById('bpjs-jam');
                var perbaruiJam = function () {
                    if (!kartuJam) return;
                    var bagian = new Intl.DateTimeFormat('en-US', {
                        timeZone: 'Asia/Jakarta',
                        weekday: 'short',
                        hour: '2-digit',
                        minute: '2-digit',
                        hourCycle: 'h23'
                    }).formatToParts(new Date());
                    var data = {};
                    bagian.forEach(function (item) { data[item.type] = item.value; });
                    var hari = { Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6, Sun: 7 }[data.weekday] || 7;
                    var menit = (parseInt(data.hour, 10) % 24) * 60 + parseInt(data.minute, 10);
                    var status = 'tutup';
                    if (hari <= 5 && menit >= 480 && menit < 720) status = 'buka';
                    else if (hari <= 5 && menit >= 720 && menit < 780) status = 'istirahat';
                    else if (hari <= 5 && menit >= 780 && menit < 870) status = 'buka';
                    var judul = status === 'buka' ? 'Sedang buka' : (status === 'istirahat' ? 'Sedang istirahat' : 'Sedang tutup');
                    var baris = 'Buka lagi Senin, 08.00 WIB';
                    var catatan = 'Senin–Jumat, 08.00–14.30 WIB';
                    if (status === 'buka') {
                        baris = 'Senin–Jumat, 08.00–14.30 WIB';
                        catatan = 'Istirahat 12.00–13.00';
                    } else if (status === 'istirahat') {
                        baris = 'Layanan kembali pukul 13.00';
                        catatan = 'Istirahat 12.00–13.00 WIB';
                    } else if (hari <= 5 && menit < 480) {
                        baris = 'Buka pukul 08.00 WIB';
                    } else if (hari < 5) {
                        baris = 'Buka lagi besok, 08.00 WIB';
                    }
                    kartuJam.className = 'bpjs-jam is-' + status;
                    kartuJam.querySelector('strong').textContent = judul;
                    kartuJam.querySelector('span').textContent = baris;
                    kartuJam.querySelector('em').textContent = catatan;
                };
                perbaruiJam();
                setInterval(perbaruiJam, 30000);
            });
        </script>

        @php
            $tahunApbk = $transparansi['tahun'] ?? date('Y');
            $warnaApbk = ['#0b6bcb', '#1eae5a', '#9ccc4a', '#f2c94c'];
            $semuaBatang = collect($transparansi['data_widget']['res_pelaksanaan'] ?? [])
                ->filter(fn ($item) => is_array($item) && ! empty($item['judul']))
                ->mapWithKeys(function ($item) {
                    $nama = \Illuminate\Support\Str::of($item['judul'])->lower()->title()->replace('Desa', ucwords(setting('sebutan_desa')))->value();
                    $persen = max(0, min(100, (float) ($item['persen'] ?? 0)));

                    return [$nama => [
                        'nama' => $nama,
                        'persen' => $persen,
                        'tampil' => number_format($persen, 2, ',', '.'),
                    ]];
                });
            $batangApbk = collect(['Pendapatan', 'Belanja', 'Pembiayaan'])->map(function ($nama) use ($semuaBatang) {
                return $semuaBatang->get($nama, [
                    'nama' => $nama,
                    'persen' => 0,
                    'tampil' => '0,00',
                ]);
            });
            $satuanBerlaku = ['d' => 'Hari', 'w' => 'Minggu', 'M' => 'Bulan', 'y' => 'Tahun'];
            $suratPilihan = DB::table('tweb_surat_format')
                ->where('config_id', $configId)
                ->where('mandiri', 1)
                ->where('kunci', 0)
                ->orderByDesc('favorit')
                ->orderBy('nama')
                ->get(['nama', 'masa_berlaku', 'satuan_masa_berlaku'])
                ->map(fn ($surat) => [
                    'nama' => $surat->nama,
                    'berlaku' => (int) $surat->masa_berlaku,
                    'satuan' => $satuanBerlaku[$surat->satuan_masa_berlaku] ?? 'Bulan',
                ])
                ->values();
            $pengaduanSelesai = DB::table('pengaduan')->where('config_id', $configId)->whereNull('id_pengaduan')->where('status', 3)->count();
            $pengaduanAktif = DB::table('pengaduan')->where('config_id', $configId)->whereNull('id_pengaduan')->whereIn('status', [1, 2])->count();
        @endphp
        <section class="bpjs-panel" id="ruang-transparansi" aria-label="Transparansi dan simulasi layanan">
            <div class="bpjs-wrap bpjs-panel-grid">
                <div>
                    <h2>Transparansi Keuangan APBKal</h2>
                    <article class="bpjs-panel-kartu">
                        <h3>Realisasi APBKal Tahun {{ $tahunApbk }}</h3>
                        <div class="bpjs-bar-list">
                            @foreach ($batangApbk as $indeks => $batang)
                                <div class="bpjs-bar-row">
                                    <div class="bpjs-bar-jalur">
                                        <span style="width: {{ $batang['persen'] }}%; background: {{ $warnaApbk[$indeks % 4] }}"></span>
                                    </div>
                                    <b>{{ $batang['tampil'] }}%</b>
                                </div>
                            @endforeach
                        </div>
                        <ul class="bpjs-bar-legend">
                            @foreach ($batangApbk as $indeks => $batang)
                                <li><i style="background: {{ $warnaApbk[$indeks % 4] }}"></i>{{ $batang['nama'] }}</li>
                            @endforeach
                        </ul>
                        @if ($batangApbk->every(fn ($batang) => $batang['persen'] <= 0))
                            <p class="bpjs-panel-catatan">Realisasi anggaran belum diinput. Batang akan terisi setelah data APBKal dicatat.</p>
                        @endif
                    </article>
                    <a class="bpjs-kabar-lebih" href="{{ site_url('transparansi') }}">Selengkapnya <i class="fa fa-long-arrow-right"></i></a>
                </div>
                <div>
                    <h2>Simulasi Layanan Surat dan Pengaduan</h2>
                    <article class="bpjs-panel-kartu bpjs-simulasi" id="bpjs-simulasi" data-selesai="{{ $pengaduanSelesai }}" data-aktif="{{ $pengaduanAktif }}" data-surat="{{ site_url('layanan-mandiri') }}" data-aduan="{{ site_url('pengaduan') }}">
                        <div class="bpjs-tab" role="tablist">
                            <button type="button" class="is-active" data-tab="surat">Surat</button>
                            <button type="button" data-tab="pengaduan">Pengaduan</button>
                        </div>
                        <form id="bpjs-sim-surat">
                            <label class="bpjs-field">Jenis Surat
                                <select name="jenis">
                                    @foreach ($suratPilihan as $surat)
                                        <option value="{{ $surat['nama'] }}" data-berlaku="{{ $surat['berlaku'] }}" data-satuan="{{ $surat['satuan'] }}">{{ $surat['nama'] }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="bpjs-field">Keperluan
                                <input type="text" name="keperluan" placeholder="Contoh: pengantar bank" autocomplete="off">
                            </label>
                            <button type="submit">Hitung Estimasi Surat</button>
                        </form>
                        <form id="bpjs-sim-aduan" hidden>
                            <label class="bpjs-field">Judul Pengaduan
                                <input type="text" name="judul" placeholder="Contoh: lampu jalan padam" autocomplete="off">
                            </label>
                            <label class="bpjs-field">Uraian Singkat
                                <textarea name="isi" rows="2" placeholder="Jelaskan singkat lokasi dan kendalanya"></textarea>
                            </label>
                            <button type="submit">Hitung Estimasi Pengaduan</button>
                        </form>
                        <div class="bpjs-sim-hasil">
                            <p id="bpjs-sim-judul">Estimasi Layanan Surat</p>
                            <strong id="bpjs-sim-nilai">Pilih jenis surat</strong>
                            <a id="bpjs-sim-tautan" href="{{ site_url('layanan-mandiri') }}">Ajukan di Layanan Mandiri</a>
                        </div>
                    </article>
                </div>
            </div>
        </section>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var kotak = document.getElementById('bpjs-simulasi');
                if (!kotak) return;
                var formSurat = document.getElementById('bpjs-sim-surat');
                var formAduan = document.getElementById('bpjs-sim-aduan');
                var judul = document.getElementById('bpjs-sim-judul');
                var nilai = document.getElementById('bpjs-sim-nilai');
                var tautan = document.getElementById('bpjs-sim-tautan');
                kotak.querySelectorAll('.bpjs-tab button').forEach(function (tombol) {
                    tombol.addEventListener('click', function () {
                        var aduan = tombol.getAttribute('data-tab') === 'pengaduan';
                        kotak.querySelectorAll('.bpjs-tab button').forEach(function (item) {
                            item.classList.toggle('is-active', item === tombol);
                        });
                        formSurat.hidden = aduan;
                        formAduan.hidden = !aduan;
                        judul.textContent = aduan ? 'Estimasi Pengaduan' : 'Estimasi Layanan Surat';
                        nilai.textContent = aduan ? 'Isi judul dan uraian' : 'Pilih jenis surat';
                        tautan.textContent = aduan ? 'Buka Formulir Pengaduan' : 'Ajukan di Layanan Mandiri';
                        tautan.href = aduan ? kotak.getAttribute('data-aduan') : kotak.getAttribute('data-surat');
                    });
                });
                formSurat.addEventListener('submit', function (event) {
                    event.preventDefault();
                    var pilihan = formSurat.jenis.selectedOptions[0];
                    var keperluan = formSurat.keperluan.value.trim();
                    if (!pilihan || keperluan === '') {
                        nilai.textContent = 'Isi keperluan surat';
                        return;
                    }
                    var berlaku = parseInt(pilihan.getAttribute('data-berlaku'), 10) || 0;
                    var satuan = pilihan.getAttribute('data-satuan') || 'Bulan';
                    judul.textContent = 'Masa Berlaku ' + pilihan.value;
                    nilai.textContent = berlaku > 0 ? berlaku + ' ' + satuan : 'Mengikuti ketentuan kalurahan';
                });
                formAduan.addEventListener('submit', function (event) {
                    event.preventDefault();
                    var judulAduan = formAduan.judul.value.trim();
                    var isi = formAduan.isi.value.trim();
                    if (judulAduan === '' || isi === '') {
                        nilai.textContent = 'Isi judul dan uraian';
                        return;
                    }
                    var selesai = kotak.getAttribute('data-selesai') || '0';
                    var aktif = kotak.getAttribute('data-aktif') || '0';
                    judul.textContent = selesai + ' pengaduan selesai, ' + aktif + ' masih diproses';
                    nilai.textContent = 'Menunggu Diproses';
                });
            });
        </script>

        <section class="bpjs-kabar" id="berita">
            <div class="bpjs-wrap">
                <h2>Informasi terkini</h2>
                <div class="bpjs-kabar-tab" role="tablist">
                    @foreach ($panelKabar as $kunci => $panel)
                        <button type="button" class="{{ $kunci === 'berita' ? 'is-active' : '' }}" data-kabar="{{ $kunci }}">{{ $panel['nama'] }}</button>
                    @endforeach
                </div>
                @foreach ($panelKabar as $kunci => $panel)
                    @php
                        $utamaKabar = $panel['items']->take(2);
                        $sampingKabar = $panel['items']->slice(2, 3)->values();
                    @endphp
                    <div class="bpjs-kabar-panel {{ $kunci === 'berita' ? 'is-active' : '' }}" data-kabar="{{ $kunci }}">
                        @if ($panel['items']->isEmpty())
                            <p class="bpjs-kabar-kosong">{{ $panel['kosong'] }}</p>
                        @else
                            <div class="bpjs-kabar-isi {{ $sampingKabar->isEmpty() ? 'is-penuh' : '' }}">
                                <div class="bpjs-kabar-utama">
                                    @foreach ($utamaKabar as $item)
                                        <a href="{{ $item['url'] }}" @if ($item['luar']) target="_blank" rel="noopener" @endif>
                                            <div class="bpjs-kabar-gambar">
                                                @if ($item['gambar'])
                                                    <img src="{{ $item['gambar'] }}" alt="">
                                                @else
                                                    <i class="fa {{ $item['ikon'] }}"></i>
                                                @endif
                                                @if ($item['video'])
                                                    <span class="bpjs-kabar-putar"><i class="fa fa-play"></i></span>
                                                @endif
                                            </div>
                                            <strong>{{ $item['judul'] }}</strong>
                                            <time>{{ $item['tanggal'] }}</time>
                                        </a>
                                    @endforeach
                                </div>
                                @if ($sampingKabar->isNotEmpty())
                                    <div class="bpjs-kabar-samping">
                                        @foreach ($sampingKabar as $item)
                                            <a href="{{ $item['url'] }}" @if ($item['luar']) target="_blank" rel="noopener" @endif>
                                                <span class="bpjs-kabar-mini">
                                                    @if ($item['gambar'])
                                                        <img src="{{ $item['gambar'] }}" alt="">
                                                    @else
                                                        <i class="fa {{ $item['ikon'] }}"></i>
                                                    @endif
                                                </span>
                                                <span>
                                                    <strong>{{ $item['judul'] }}</strong>
                                                    <time>{{ $item['tanggal'] }}</time>
                                                </span>
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            <a class="bpjs-kabar-lebih" href="{{ $panel['lebih'] }}">Selengkapnya <i class="fa fa-long-arrow-right"></i></a>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var tab = document.querySelector('.bpjs-kabar-tab');
                if (!tab) return;
                tab.querySelectorAll('button').forEach(function (tombol) {
                    tombol.addEventListener('click', function () {
                        var kunci = tombol.getAttribute('data-kabar');
                        tab.querySelectorAll('button').forEach(function (item) {
                            item.classList.toggle('is-active', item === tombol);
                        });
                        document.querySelectorAll('.bpjs-kabar-panel').forEach(function (panel) {
                            panel.classList.toggle('is-active', panel.getAttribute('data-kabar') === kunci);
                        });
                    });
                });
            });
        </script>
        @php
            $kelompokRegulasi = [
                'perkal' => ['nama' => 'Perkal', 'ringkas' => 'Produk hukum Peraturan Kalurahan', 'warna' => '#0b6bcb'],
                'pelur' => ['nama' => 'Pelur', 'ringkas' => 'Produk hukum Peraturan Lurah', 'warna' => '#1eae5a'],
                'laporan' => ['nama' => 'Laporan', 'ringkas' => 'Laporan kalurahan', 'warna' => '#7b4fd6'],
            ];
            $grupDariJenis = static function (string $jenis): ?string {
                $teks = mb_strtolower(trim($jenis));
                if ($teks === 'peraturan kalurahan') {
                    return 'perkal';
                }
                if ($teks === 'peraturan lurah') {
                    return 'pelur';
                }
                if ($teks !== '') {
                    return 'laporan';
                }

                return null;
            };
            $daftarRegulasi = collect();
            $sudahRegulasi = [];
            $tambahRegulasi = static function (array $item) use (&$daftarRegulasi, &$sudahRegulasi, $grupDariJenis): void {
                $url = trim((string) ($item['url'] ?? ''));
                $judul = trim((string) ($item['nama'] ?? ''));
                $tahun = trim((string) ($item['tahun'] ?? ''));
                $grup = $grupDariJenis((string) ($item['jenis'] ?? ''));
                if ($url === '' || $judul === '' || ! preg_match('/^\d{4}$/', $tahun) || $grup === null || isset($sudahRegulasi[$url])) {
                    return;
                }
                $sudahRegulasi[$url] = true;
                $daftarRegulasi->push([
                    'judul' => $judul,
                    'grup' => $grup,
                    'tahun' => $tahun,
                    'waktu' => mktime(0, 0, 0, 12, 31, (int) $tahun),
                    'tanggal' => 'Tahun ' . $tahun,
                    'url' => $url,
                ]);
            };
            foreach ((new \App\Services\ProdukHukumLama())->daftar() as $item) {
                $tambahRegulasi($item);
            }
            foreach ((new \App\Services\LaporanLama())->daftar() as $item) {
                $tambahRegulasi($item);
            }
            $daftarRegulasi = $daftarRegulasi->sortByDesc('waktu')->values();
            $jumlahRegulasi = [];
            foreach ($kelompokRegulasi as $kunci => $meta) {
                $jumlahRegulasi[$kunci] = $daftarRegulasi->where('grup', $kunci)->count();
            }
            $totalRegulasi = array_sum($jumlahRegulasi);
            $awalSudut = 0.0;
            $potonganDonat = [];
            foreach ($kelompokRegulasi as $kunci => $meta) {
                if ($totalRegulasi === 0 || $jumlahRegulasi[$kunci] === 0) {
                    continue;
                }
                $akhirSudut = $awalSudut + ($jumlahRegulasi[$kunci] / $totalRegulasi * 360);
                $potonganDonat[] = $meta['warna'] . ' ' . round($awalSudut, 2) . 'deg ' . round($akhirSudut, 2) . 'deg';
                $awalSudut = $akhirSudut;
            }
            $gradienDonat = $potonganDonat ? 'conic-gradient(' . implode(', ', $potonganDonat) . ')' : 'conic-gradient(#d5e0ea 0deg 360deg)';
            $tahunRegulasi = $daftarRegulasi->pluck('tahun')->unique()->sortDesc()->values();
            $tautanRegulasi = [
                'perkal' => site_url('peraturan-desa'),
                'pelur' => site_url('peraturan-desa'),
                'laporan' => site_url('laporan-kalurahan'),
                '' => site_url('peraturan-desa'),
            ];
        @endphp
        <section class="bpjs-dokumen" id="dokumen-terbaru">
            <div class="bpjs-wrap">
                <h2>Dokumen terbaru</h2>
                <div class="bpjs-dokumen-grid">
                    <article class="bpjs-regulasi" id="bpjs-regulasi">
                        <h3>Regulasi</h3>
                        <label class="bpjs-regulasi-tahun">
                            <select id="bpjs-regulasi-tahun" aria-label="Tahun regulasi">
                                <option value="">Semua tahun</option>
                                @foreach ($tahunRegulasi as $tahun)
                                    <option value="{{ $tahun }}">{{ $tahun }}</option>
                                @endforeach
                            </select>
                            <i class="fa fa-angle-down"></i>
                        </label>
                        <div class="bpjs-donat" role="img" aria-label="{{ $totalRegulasi }} dokumen regulasi">
                            <div class="bpjs-donat-cincin" style="background: {{ $gradienDonat }}"></div>
                            <div class="bpjs-donat-inti">
                                <strong data-total>{{ $totalRegulasi }}</strong>
                                <span>Dokumen</span>
                            </div>
                        </div>
                        <ul class="bpjs-regulasi-daftar">
                            @foreach ($kelompokRegulasi as $kunci => $meta)
                                <li>
                                    <button type="button" data-grup="{{ $kunci }}">
                                        <i style="background: {{ $meta['warna'] }}"></i>
                                        <span>
                                            <strong>{{ $meta['nama'] }}</strong>
                                            <small>{{ $meta['ringkas'] }}</small>
                                        </span>
                                        <em data-jumlah="{{ $kunci }}">{{ $jumlahRegulasi[$kunci] }} Dokumen</em>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                        <a class="bpjs-regulasi-semua" href="{{ $tautanRegulasi[''] }}" data-tautan-semua="{{ $tautanRegulasi[''] }}" data-tautan-laporan="{{ $tautanRegulasi['laporan'] }}">Lihat seluruh regulasi <i class="fa fa-angle-down"></i></a>
                    </article>
                    <div class="bpjs-dokumen-kanan">
                        <p class="bpjs-dokumen-kosong" @if ($daftarRegulasi->isNotEmpty()) hidden @endif>Belum ada dokumen.</p>
                        @foreach ($daftarRegulasi as $urutan => $item)
                            <article class="bpjs-dokumen-item {{ $urutan < 3 ? 'is-tampil' : '' }}" data-grup="{{ $item['grup'] }}" data-tahun="{{ $item['tahun'] }}">
                                <time><i class="fa fa-clock-o"></i> Diperbaharui pada {{ $item['tanggal'] }}</time>
                                <strong>{{ $item['judul'] }}</strong>
                                <a href="{{ $item['url'] }}" target="_blank" rel="noopener">Lihat Dokumen <i class="fa fa-file-text-o"></i></a>
                            </article>
                        @endforeach
                        <a class="bpjs-dokumen-lebih" href="{{ $tautanRegulasi[''] }}" data-tautan-semua="{{ $tautanRegulasi[''] }}" data-tautan-laporan="{{ $tautanRegulasi['laporan'] }}">Selengkapnya <i class="fa fa-angle-down"></i></a>
                    </div>
                </div>
            </div>
        </section>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var kotak = document.getElementById('bpjs-regulasi');
                if (!kotak) return;
                var warna = { perkal: '#0b6bcb', pelur: '#1eae5a', laporan: '#7b4fd6' };
                var nama = { perkal: 'Perkal', pelur: 'Pelur', laporan: 'Laporan' };
                var pilihTahun = document.getElementById('bpjs-regulasi-tahun');
                var cincin = kotak.querySelector('.bpjs-donat-cincin');
                var angka = kotak.querySelector('[data-total]');
                var keterangan = kotak.querySelector('.bpjs-donat-inti span');
                var gambar = kotak.querySelector('.bpjs-donat');
                var item = document.querySelectorAll('.bpjs-dokumen-item');
                var kosong = document.querySelector('.bpjs-dokumen-kosong');
                var tautanLanjut = document.querySelectorAll('.bpjs-regulasi-semua, .bpjs-dokumen-lebih');
                var grupAktif = '';
                var aturTautan = function () {
                    tautanLanjut.forEach(function (tautan) {
                        var tujuan = grupAktif === 'laporan'
                            ? tautan.getAttribute('data-tautan-laporan')
                            : tautan.getAttribute('data-tautan-semua');
                        if (tujuan) tautan.setAttribute('href', tujuan);
                    });
                };
                var gambarUlang = function () {
                    var tahun = pilihTahun.value;
                    var hitung = { perkal: 0, pelur: 0, laporan: 0 };
                    var urutan = 0;
                    item.forEach(function (baris) {
                        var cocokTahun = tahun === '' || baris.getAttribute('data-tahun') === tahun;
                        var cocokGrup = grupAktif === '' || baris.getAttribute('data-grup') === grupAktif;
                        var cocok = cocokTahun && cocokGrup;
                        if (cocokTahun) hitung[baris.getAttribute('data-grup')] += 1;
                        baris.classList.toggle('is-tampil', cocok && urutan < 3);
                        if (cocok) urutan += 1;
                    });
                    var total = hitung.perkal + hitung.pelur + hitung.laporan;
                    var awal = 0;
                    var potongan = [];
                    Object.keys(warna).forEach(function (kunci) {
                        if (!hitung[kunci] || !total) return;
                        var akhir = awal + (hitung[kunci] / total * 360);
                        potongan.push(warna[kunci] + ' ' + awal.toFixed(2) + 'deg ' + akhir.toFixed(2) + 'deg');
                        awal = akhir;
                    });
                    cincin.style.background = potongan.length ? 'conic-gradient(' + potongan.join(', ') + ')' : 'conic-gradient(#d5e0ea 0deg 360deg)';
                    if (grupAktif) {
                        angka.textContent = String(hitung[grupAktif]);
                        keterangan.textContent = nama[grupAktif];
                    } else {
                        angka.textContent = String(total);
                        keterangan.textContent = 'Dokumen';
                    }
                    gambar.setAttribute('aria-label', angka.textContent + ' ' + keterangan.textContent);
                    Object.keys(warna).forEach(function (kunci) {
                        var lencana = kotak.querySelector('[data-jumlah="' + kunci + '"]');
                        lencana.textContent = hitung[kunci] + ' Dokumen';
                    });
                    if (kosong) kosong.hidden = urutan !== 0;
                    aturTautan();
                };
                pilihTahun.addEventListener('change', gambarUlang);
                kotak.querySelectorAll('.bpjs-regulasi-daftar button').forEach(function (tombol) {
                    tombol.addEventListener('click', function () {
                        var kunci = tombol.getAttribute('data-grup');
                        grupAktif = grupAktif === kunci ? '' : kunci;
                        kotak.querySelectorAll('.bpjs-regulasi-daftar button').forEach(function (lain) {
                            lain.classList.toggle('is-active', lain === tombol && grupAktif !== '');
                        });
                        gambarUlang();
                    });
                });
            });
        </script>
        @php
            $aksesCepat = [
                ['JDIH Sleman', 'https://jdih.slemankab.go.id/', 'fa-gavel'],
                ['Website Kabupaten Sleman', 'https://slemankab.go.id/', 'fa-globe'],
                ['Portal Pajak PBB Sleman', 'https://simpelpbb.slemankab.go.id/', 'fa-file-text-o'],
            ];
            $agendaJson = DB::table('agenda as agenda')
                ->join('artikel as artikel', 'artikel.id', '=', 'agenda.id_artikel')
                ->where('agenda.config_id', $configId)
                ->where('artikel.enabled', 1)
                ->where(function ($query) {
                    $query->where('artikel.tipe', 'agenda')->orWhere('artikel.id_kategori', 1000);
                })
                ->orderBy('agenda.tgl_agenda')
                ->get(['artikel.judul', 'artikel.slug', 'artikel.tgl_upload', 'agenda.tgl_agenda', 'agenda.lokasi_kegiatan', 'agenda.koordinator_kegiatan'])
                ->map(function ($baris) {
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
                })->values();
        @endphp
        <section class="bpjs-akses" id="agenda-akses" data-hari="{{ \Carbon\Carbon::now()->format('Y-m-d') }}">
            <div class="bpjs-wrap bpjs-akses-grid">
                <div>
                    <div class="bpjs-akses-judul"><h2>Agenda hari ini</h2></div>
                    <article class="bpjs-agenda-kartu">
                        <div class="bpjs-agenda-tanggal">
                            <button type="button" data-arah="prev" aria-label="Hari sebelumnya"><i class="fa fa-angle-left"></i></button>
                            <strong data-tanggal></strong>
                            <button type="button" data-arah="next" aria-label="Hari berikutnya"><i class="fa fa-angle-right"></i></button>
                        </div>
                        <p class="bpjs-agenda-kosong" hidden>Belum ada agenda pada hari ini.</p>
                        <ul class="bpjs-agenda-daftar"></ul>
                        <div class="bpjs-agenda-kaki">
                            <a class="bpjs-agenda-kalender" href="{{ site_url('agenda') }}">Lihat Kalender <i class="fa fa-long-arrow-right" aria-hidden="true"></i></a>
                        </div>
                    </article>
                </div>
                <div>
                    <div class="bpjs-akses-judul"><h2>Quick access</h2></div>
                    <div class="bpjs-akses-kartu-grid">
                        @foreach ($aksesCepat as $tautan)
                            <a class="bpjs-akses-kartu" href="{{ $tautan[1] }}" target="_blank" rel="noopener noreferrer">
                                <i class="fa {{ $tautan[2] }}" aria-hidden="true"></i>
                                <strong>{{ $tautan[0] }}</strong>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
            <script type="application/json" id="bpjs-agenda-data">@json($agendaJson)</script>
        </section>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var bagian = document.getElementById('agenda-akses');
                var sumber = document.getElementById('bpjs-agenda-data');
                if (!bagian || !sumber) return;
                var data = [];
                try { data = JSON.parse(sumber.textContent || '[]'); } catch (e) { data = []; }
                var hariNama = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                var bulanNama = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                var pecah = (bagian.getAttribute('data-hari') || '').split('-');
                var aktif = new Date(Number(pecah[0]), Number(pecah[1]) - 1, Number(pecah[2]));
                var judul = bagian.querySelector('[data-tanggal]');
                var daftar = bagian.querySelector('.bpjs-agenda-daftar');
                var kosong = bagian.querySelector('.bpjs-agenda-kosong');
                var kunci = function (waktu) {
                    var bulan = String(waktu.getMonth() + 1).padStart(2, '0');
                    var hari = String(waktu.getDate()).padStart(2, '0');
                    return waktu.getFullYear() + '-' + bulan + '-' + hari;
                };
                var gambar = function () {
                    judul.textContent = hariNama[aktif.getDay()] + ', ' + String(aktif.getDate()).padStart(2, '0') + ' ' + bulanNama[aktif.getMonth()] + ' ' + aktif.getFullYear();
                    var hari = kunci(aktif);
                    var item = data.filter(function (baris) { return baris.tanggal === hari; })
                        .sort(function (a, b) { return b.jam.localeCompare(a.jam); });
                    daftar.innerHTML = '';
                    kosong.hidden = item.length !== 0;
                    item.forEach(function (baris) {
                        var li = document.createElement('li');
                        li.className = 'bpjs-agenda-item';
                        var jam = document.createElement('time');
                        jam.textContent = baris.jam;
                        var isi = document.createElement('div');
                        var tautan = document.createElement('a');
                        tautan.href = baris.url;
                        tautan.textContent = baris.judul;
                        isi.appendChild(tautan);
                        if (baris.lencana) {
                            var lencana = document.createElement('span');
                            lencana.textContent = baris.lencana;
                            isi.appendChild(lencana);
                        }
                        var rincian = document.createElement('p');
                        rincian.hidden = true;
                        (baris.rincian || []).forEach(function (kalimat, urutan) {
                            if (urutan) rincian.appendChild(document.createElement('br'));
                            rincian.appendChild(document.createTextNode(kalimat));
                        });
                        if ((baris.rincian || []).length) isi.appendChild(rincian);
                        li.appendChild(jam);
                        li.appendChild(isi);
                        if ((baris.rincian || []).length) {
                            var buka = document.createElement('button');
                            buka.type = 'button';
                            buka.setAttribute('aria-expanded', 'false');
                            buka.setAttribute('aria-label', 'Rincian agenda');
                            buka.innerHTML = '<i class="fa fa-angle-down" aria-hidden="true"></i>';
                            buka.addEventListener('click', function () {
                                var terbuka = rincian.hidden;
                                rincian.hidden = !terbuka;
                                buka.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
                                buka.classList.toggle('is-buka', terbuka);
                            });
                            li.appendChild(buka);
                        }
                        daftar.appendChild(li);
                    });
                };
                bagian.querySelectorAll('.bpjs-agenda-tanggal button').forEach(function (tombol) {
                    tombol.addEventListener('click', function () {
                        aktif.setDate(aktif.getDate() + (tombol.getAttribute('data-arah') === 'next' ? 1 : -1));
                        gambar();
                    });
                });
                gambar();
            });
        </script>
        @php
            $rekamHadir = DB::table('kehadiran_perangkat_desa')
                ->where('config_id', $configId)
                ->where('tanggal', \Carbon\Carbon::now()->toDateString())
                ->orderByDesc('id')
                ->get(['pamong_id', 'status_kehadiran'])
                ->unique('pamong_id')
                ->keyBy('pamong_id');
            $sebutanKepala = ucwords((string) setting('sebutan_kepala_desa'));
            $daftarPamong = DB::table('tweb_desa_pamong as pamong')
                ->leftJoin('tweb_penduduk as penduduk', 'penduduk.id', '=', 'pamong.id_pend')
                ->leftJoin('ref_jabatan as jabatan', 'jabatan.id', '=', 'pamong.jabatan_id')
                ->where('pamong.config_id', $configId)
                ->where('pamong.pamong_status', 1)
                ->orderBy('pamong.urut')
                ->get([
                    'pamong.pamong_id',
                    'pamong.pamong_nama',
                    'pamong.foto',
                    'pamong.pamong_sex',
                    'pamong.kehadiran',
                    'penduduk.nama as nama_penduduk',
                    'penduduk.foto as foto_penduduk',
                    'penduduk.sex as sex_penduduk',
                    'jabatan.nama as nama_jabatan',
                    'jabatan.jenis',
                ])
                ->map(function ($baris) use ($rekamHadir, $sebutanKepala) {
                    $nama = trim((string) ($baris->nama_penduduk ?: $baris->pamong_nama));
                    if ($nama === '') {
                        return null;
                    }
                    $berkas = '';
                    foreach ([(string) $baris->foto, (string) $baris->foto_penduduk] as $calon) {
                        if ($calon !== '' && is_file(FCPATH . LOKASI_USER_PICT . $calon)) {
                            $berkas = $calon;
                            break;
                        }
                    }
                    $sex = (string) ($baris->sex_penduduk ?: $baris->pamong_sex ?: 1);
                    $jabatan = trim((string) $baris->nama_jabatan);
                    $kepala = (int) $baris->jenis === 1;
                    if ($kepala) {
                        $jabatan = strtolower((string) setting('sebutan_desa')) === 'kalurahan' ? 'Lurah' : ($sebutanKepala !== '' ? $sebutanKepala : 'Kepala Desa');
                    } elseif ($jabatan === '') {
                        $jabatan = 'Staf';
                    }
                    $status = '';
                    $kelas = '';
                    if ((int) $baris->kehadiran === 1) {
                        $kode = strtolower((string) ($rekamHadir->get($baris->pamong_id)->status_kehadiran ?? ''));
                        if ($kode === 'hadir') {
                            $status = 'Hadir';
                            $kelas = 'is-hadir';
                        } elseif ($kode !== '') {
                            $status = ucwords($kode);
                            $kelas = 'is-lain';
                        } else {
                            $status = 'Belum Rekam Kehadiran';
                            $kelas = 'is-kosong';
                        }
                    }

                    return [
                        'id' => (int) $baris->pamong_id,
                        'nama' => $nama,
                        'jabatan' => $jabatan,
                        'foto' => AmbilFoto($berkas !== '' ? $berkas : null, '', $sex),
                        'kepala' => $kepala,
                        'status' => $status,
                        'kelas' => $kelas,
                    ];
                })
                ->filter()
                ->values();
            $kartuLurah = $daftarPamong->firstWhere('kepala', true) ?? $daftarPamong->first();
            $kartuPamong = $kartuLurah
                ? $daftarPamong->reject(fn ($orang) => $orang['id'] === $kartuLurah['id'])->values()
                : collect();
        @endphp
        @if ($kartuLurah)
            <section class="bpjs-aparatur" id="aparatur" aria-labelledby="bpjs-aparatur-judul">
                <span class="bpjs-aparatur-pita" id="bpjs-aparatur-judul">Aparatur</span>
                <div class="bpjs-wrap">
                    <div class="bpjs-aparatur-baris">
                        <article class="bpjs-aparatur-kartu is-tetap">
                            <img src="{{ $kartuLurah['foto'] }}" alt="Foto {{ $kartuLurah['nama'] }}">
                            <strong>{{ $kartuLurah['nama'] }}</strong>
                            <em>{{ $kartuLurah['jabatan'] }}</em>
                            @if ($kartuLurah['status'] !== '')
                                <span class="bpjs-aparatur-status {{ $kartuLurah['kelas'] }}">{{ $kartuLurah['status'] }}</span>
                            @endif
                        </article>
                        @if ($kartuPamong->isNotEmpty())
                            <div class="bpjs-aparatur-geser">
                                <button class="bpjs-aparatur-arah is-kiri" type="button" aria-label="Pamong sebelumnya"><i class="fa fa-angle-left"></i></button>
                                <div class="bpjs-aparatur-jendela">
                                    <div class="bpjs-aparatur-jalur">
                                        @foreach ($kartuPamong as $orang)
                                            <article class="bpjs-aparatur-kartu">
                                                <img src="{{ $orang['foto'] }}" alt="Foto {{ $orang['nama'] }}">
                                                <strong>{{ $orang['nama'] }}</strong>
                                                <em>{{ $orang['jabatan'] }}</em>
                                                @if ($orang['status'] !== '')
                                                    <span class="bpjs-aparatur-status {{ $orang['kelas'] }}">{{ $orang['status'] }}</span>
                                                @endif
                                            </article>
                                        @endforeach
                                    </div>
                                </div>
                                <button class="bpjs-aparatur-arah is-kanan" type="button" aria-label="Pamong berikutnya"><i class="fa fa-angle-right"></i></button>
                            </div>
                        @endif
                    </div>
                    <div class="bpjs-aparatur-kaki">
                        <a href="{{ site_url('pemerintah') }}">Lihat Aparatur <i class="fa fa-long-arrow-right" aria-hidden="true"></i></a>
                    </div>
                </div>
            </section>
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    var bagian = document.getElementById('aparatur');
                    if (!bagian) return;
                    var jendela = bagian.querySelector('.bpjs-aparatur-jendela');
                    var jalur = bagian.querySelector('.bpjs-aparatur-jalur');
                    if (!jendela || !jalur) return;
                    var kartu = Array.prototype.slice.call(jalur.children);
                    var indeks = 0;
                    var langkah = function () {
                        if (!kartu.length) return 0;
                        var gaya = getComputedStyle(jalur);
                        var celah = parseFloat(gaya.columnGap || gaya.gap) || 14;
                        return kartu[0].getBoundingClientRect().width + celah;
                    };
                    var batas = function () {
                        var ukuran = langkah();
                        if (!ukuran) return 0;
                        var nampak = Math.max(1, Math.floor((jendela.clientWidth + 8) / ukuran));
                        return Math.max(0, kartu.length - nampak);
                    };
                    var gambar = function () {
                        indeks = Math.max(0, Math.min(batas(), indeks));
                        jalur.style.transform = 'translateX(' + (-indeks * langkah()) + 'px)';
                    };
                    bagian.querySelector('.is-kanan').addEventListener('click', function () {
                        indeks = indeks >= batas() ? 0 : indeks + 1;
                        gambar();
                    });
                    bagian.querySelector('.is-kiri').addEventListener('click', function () {
                        indeks = indeks <= 0 ? batas() : indeks - 1;
                        gambar();
                    });
                    window.addEventListener('resize', gambar);
                    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                        setInterval(function () {
                            if (bagian.matches(':hover') || batas() === 0) return;
                            indeks = indeks >= batas() ? 0 : indeks + 1;
                            gambar();
                        }, 3200);
                    }
                });
            </script>
        @endif
        @php
            $warnaPadukuhan = ['#0e7480', '#0b6bcb', '#1e9b4a', '#e07a00', '#7b4fd6', '#d0126a', '#148f9a', '#3d6b4f', '#c2410c', '#1d4ed8', '#0f766e'];
            $pusatPadukuhan = DB::table('tweb_wil_clusterdesa')
                ->where('config_id', $configId)
                ->where('rt', '0')
                ->where('rw', '0')
                ->get(['dusun', 'lat', 'lng'])
                ->keyBy(fn ($baris) => strtoupper((string) $baris->dusun));
            $daftarPadukuhan = DB::table('tweb_wil_clusterdesa as wilayah')
                ->leftJoin('tweb_penduduk as penduduk', function ($join) use ($configId) {
                    $join->on('penduduk.id_cluster', '=', 'wilayah.id')
                        ->where('penduduk.config_id', $configId)
                        ->where('penduduk.status_dasar', 1);
                })
                ->where('wilayah.config_id', $configId)
                ->where('wilayah.rt', '<>', '0')
                ->groupBy('wilayah.dusun')
                ->orderByDesc(DB::raw('COUNT(penduduk.id)'))
                ->get(['wilayah.dusun', DB::raw('COUNT(penduduk.id) as penduduk')])
                ->values()
                ->map(function ($baris, $urutan) use ($pusatPadukuhan, $warnaPadukuhan) {
                    $kunci = strtoupper((string) $baris->dusun);
                    $pusat = $pusatPadukuhan->get($kunci);

                    return [
                        'nama' => ucwords(strtolower((string) $baris->dusun)),
                        'penduduk' => (int) $baris->penduduk,
                        'lat' => $pusat ? (float) $pusat->lat : null,
                        'lng' => $pusat ? (float) $pusat->lng : null,
                        'warna' => $warnaPadukuhan[$urutan % count($warnaPadukuhan)],
                    ];
                });
            $bentukWilayah = [];
            if (is_array($batasWilayah)) {
                foreach ($batasWilayah as $bagian) {
                    if (! is_array($bagian)) {
                        continue;
                    }
                    if (isset($bagian[0][0]) && is_numeric($bagian[0][0])) {
                        $bentukWilayah[] = $bagian;
                        continue;
                    }
                    $cincin = [];
                    foreach ($bagian as $lingkar) {
                        if (is_array($lingkar) && isset($lingkar[0][0]) && is_numeric($lingkar[0][0])) {
                            $cincin[] = $lingkar;
                        }
                    }
                    if ($cincin !== []) {
                        $bentukWilayah[] = count($cincin) === 1 ? $cincin[0] : $cincin;
                    }
                }
            }
            $lintangKantor = (float) ($desa['lat'] ?? 0);
            $bujurKantor = (float) ($desa['lng'] ?? 0);
            $tautanPeta = 'https://www.google.com/maps?q=' . $lintangKantor . ',' . $bujurKantor;
            $sebutanWilayah = strtolower((string) setting('sebutan_dusun'));
            $dataLokasi = [
                'kantor' => [
                    'lat' => $lintangKantor,
                    'lng' => $bujurKantor,
                    'nama' => 'Kantor ' . ucwords(setting('sebutan_desa')) . ' ' . $desa['nama_desa'],
                ],
                'padukuhan' => $daftarPadukuhan,
                'batas' => $bentukWilayah,
            ];
        @endphp
        <section class="bpjs-lokasi" id="lokasi" aria-labelledby="bpjs-lokasi-judul">
            <div class="bpjs-wrap">
                <div class="bpjs-lokasi-atas">
                    <div>
                        <p class="bpjs-lokasi-kicker">Lokasi</p>
                        <h2 id="bpjs-lokasi-judul">Peta wilayah {{ strtolower(setting('sebutan_desa')) }}</h2>
                        <p>{{ ucwords(setting('sebutan_desa')) }} {{ $desa['nama_desa'] }} memiliki {{ $daftarPadukuhan->count() }} {{ $sebutanWilayah }} yang tersebar di wilayah seluas {{ number_format($luasHa, 2, ',', '.') }} hektare.</p>
                    </div>
                    <div class="bpjs-lokasi-angka">
                        <div>
                            <strong>{{ $daftarPadukuhan->count() }}</strong>
                            <span>{{ ucwords($sebutanWilayah) }}</span>
                        </div>
                        <div>
                            <strong>{{ number_format($jumlahPenduduk, 0, ',', '.') }}</strong>
                            <span>Penduduk</span>
                        </div>
                        <div>
                            <strong>{{ number_format($luasHa, 0, ',', '.') }}</strong>
                            <span>Hektare</span>
                        </div>
                    </div>
                </div>
                <div class="bpjs-lokasi-peta">
                    <div id="bpjs-peta" role="region" aria-label="Peta wilayah {{ $desa['nama_desa'] }}"></div>
                    <aside class="bpjs-lokasi-kantor">
                        <p>Kantor {{ ucwords(setting('sebutan_desa')) }} {{ $desa['nama_desa'] }}</p>
                        <strong>{{ $desa['alamat_kantor'] }}</strong>
                        @if (!empty($desa['telepon']))
                            <span><i class="fa fa-phone" aria-hidden="true"></i> {{ $desa['telepon'] }}</span>
                        @endif
                        <a href="{{ $tautanPeta }}" target="_blank" rel="noopener noreferrer">Buka di Google Maps <i class="fa fa-long-arrow-right" aria-hidden="true"></i></a>
                    </aside>
                </div>
                <div class="bpjs-lokasi-dusun-grid">
                    @foreach ($daftarPadukuhan as $padukuhan)
                        <button class="bpjs-lokasi-dusun" type="button" data-nama="{{ $padukuhan['nama'] }}">
                            <i style="background: {{ $padukuhan['warna'] }}"></i>
                            <strong>{{ $padukuhan['nama'] }}</strong>
                            <em>{{ number_format($padukuhan['penduduk'], 0, ',', '.') }}</em>
                        </button>
                    @endforeach
                </div>
            </div>
            <script type="application/json" id="bpjs-lokasi-data">@json($dataLokasi)</script>
        </section>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var sumber = document.getElementById('bpjs-lokasi-data');
                var kotak = document.getElementById('bpjs-peta');
                if (!sumber || !kotak || typeof L === 'undefined') return;
                var data = JSON.parse(sumber.textContent || '{}');
                var peta = L.map(kotak, { scrollWheelZoom: false, zoomControl: true });
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap'
                }).addTo(peta);
                var pusat = data.kantor && data.kantor.lat ? [data.kantor.lat, data.kantor.lng] : [-7.69, 110.48];
                peta.setView(pusat, 13);
                var grup = L.featureGroup();
                (data.batas || []).forEach(function (bentuk) {
                    L.polygon(bentuk, {
                        color: '#0e7480',
                        weight: 2,
                        fillColor: '#0e7480',
                        fillOpacity: 0.16
                    }).addTo(grup);
                });
                if ((data.batas || []).length) grup.addTo(peta);
                var penanda = {};
                (data.padukuhan || []).forEach(function (item) {
                    if (item.lat === null || item.lng === null) return;
                    var titik = L.circleMarker([item.lat, item.lng], {
                        radius: 7,
                        color: '#fff',
                        weight: 2,
                        fillColor: item.warna,
                        fillOpacity: 1
                    }).addTo(peta);
                    titik.bindTooltip(item.nama + ' · ' + Number(item.penduduk).toLocaleString('id-ID') + ' penduduk', { direction: 'top' });
                    penanda[item.nama] = titik;
                });
                if (data.kantor && data.kantor.lat && data.kantor.lng) {
                    L.marker([data.kantor.lat, data.kantor.lng], {
                        icon: L.divIcon({ className: 'bpjs-lokasi-pin', iconSize: [18, 18], iconAnchor: [9, 9] })
                    }).addTo(peta).bindTooltip(data.kantor.nama, { direction: 'top' });
                }
                if ((data.batas || []).length) {
                    peta.fitBounds(grup.getBounds(), { padding: [28, 28] });
                } else if (data.kantor) {
                    peta.setView([data.kantor.lat, data.kantor.lng], 14);
                }
                document.querySelectorAll('.bpjs-lokasi-dusun').forEach(function (tombol) {
                    tombol.addEventListener('click', function () {
                        document.querySelectorAll('.bpjs-lokasi-dusun').forEach(function (lain) {
                            lain.classList.toggle('is-aktif', lain === tombol);
                        });
                        var titik = penanda[tombol.getAttribute('data-nama')];
                        if (!titik) return;
                        peta.flyTo(titik.getLatLng(), 15, { duration: 0.7 });
                        titik.openTooltip();
                    });
                });
                setTimeout(function () { peta.invalidateSize(); }, 200);
            });
        </script>
        @php
            $angkaKontak = preg_replace('/\D+/', '', (string) ($desa['telepon'] ?? ''));
            if (str_starts_with($angkaKontak, '0')) {
                $angkaKontak = '62' . substr($angkaKontak, 1);
            }
            $tautanKontak = $angkaKontak !== ''
                ? 'https://wa.me/' . $angkaKontak . '?text=' . rawurlencode('Halo, saya ingin menghubungi Kalurahan ' . $desa['nama_desa'] . '.')
                : (! empty($desa['email_desa']) ? 'mailto:' . $desa['email_desa'] : site_url('pengaduan'));
        @endphp
        <section class="bpjs-promo" aria-labelledby="bpjs-promo-judul">
            <div class="bpjs-wrap">
                <h2 id="bpjs-promo-judul">Ruang promosi kalurahan</h2>
                <p>Sampaikan kegiatan, usaha warga, dan kerja sama kepada {{ ucwords(setting('sebutan_desa')) }} {{ $desa['nama_desa'] }}.</p>
                <a href="{{ $tautanKontak }}" @if (str_starts_with($tautanKontak, 'http')) target="_blank" rel="noopener noreferrer" @endif>Hubungi Kami <i class="fa fa-long-arrow-right" aria-hidden="true"></i></a>
            </div>
        </section>
    @else
        <section class="bpjs-content">
        <div class="bpjs-wrap">
        <div class="bpjs-card">
            <h1 class="bpjs-page-title">{{ $judulHalaman }}</h1>
            @if ($artikel->count() > 0)
                @foreach ($artikel as $post)
                    @include('theme::partials.artikel.list', ['post' => $post])
                @endforeach
                @include('theme::commons.page')
            @else
                @include('theme::partials.artikel.empty', ['title' => $judulHalaman])
            @endif
        </div>
        </div>
        </section>
    @endif
@endsection
