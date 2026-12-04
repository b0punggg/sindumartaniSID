@extends('theme::layouts.full-content')

@section('content')
    <div class="bpjs-media">
        @if (! empty($instagram['unggahan']))
            <section class="bpjs-ig" aria-label="Instagram Kalurahan Sindumartani">
                <div class="bpjs-ig-atas">
                    <p>Di Instagram, Kalurahan Sindumartani membagikan kabar kegiatan, layanan, dan informasi warga. Akun resminya <a href="{{ $instagram['profil'] }}" target="_blank" rel="noopener">@kalurahan_sindumartani</a>.</p>
                    @if ($instagram['pengikut'])
                        <div>
                            <strong>{{ number_format($instagram['pengikut'], 0, ',', '.') }}</strong>
                            <span>pengikut</span>
                        </div>
                    @endif
                </div>
                <div class="bpjs-ig-kartu">
                    @foreach ($instagram['unggahan'] as $item)
                        <article>
                            @if ($item['gambar'])
                                <img src="{{ $item['gambar'] }}" alt="">
                            @endif
                            <div>
                                <h2>{{ $item['judul'] }}</h2>
                                <p>{{ \Illuminate\Support\Str::limit($item['ringkas'], 140) }}</p>
                                <a href="{{ $item['tautan'] }}" target="_blank" rel="noopener">Lihat unggahan <i class="fa fa-arrow-right"></i></a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
        <section class="bpjs-media-video">
            <div class="bpjs-media-kepala">
                <div>
                    <h2>Video</h2>
                    <a class="bpjs-media-sumber" href="https://www.youtube.com/@kalurahan_sindumartani" target="_blank" rel="noopener">YouTube @kalurahan_sindumartani</a>
                </div>
                @if ($video->isNotEmpty())
                    <div class="bpjs-media-arah">
                        <button type="button" data-geser="prev" aria-label="Video sebelumnya"><i class="fa fa-angle-left"></i></button>
                        <button type="button" data-geser="next" aria-label="Video berikutnya"><i class="fa fa-angle-right"></i></button>
                    </div>
                @endif
            </div>
            @if ($video->isEmpty())
                <p class="bpjs-media-kosong">Belum ada video dari kanal YouTube atau galeri kalurahan.</p>
            @else
                <div class="bpjs-media-jalur">
                    <div class="bpjs-media-rel">
                        @foreach ($video as $item)
                            <article class="bpjs-media-kartu">
                                <div class="bpjs-media-layar">
                                    <iframe src="https://www.youtube.com/embed/{{ $item['id'] }}" title="{{ $item['judul'] }}" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy"></iframe>
                                </div>
                                <h3>{{ $item['judul'] }}</h3>
                            </article>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        <section class="bpjs-media-foto" id="galeri-foto">
            <div class="bpjs-media-kepala">
                <h2>Galeri Foto</h2>
            </div>
            @if ($foto->isEmpty())
                <p class="bpjs-media-kosong">Belum ada foto kegiatan.</p>
            @else
                <div class="bpjs-media-grid">
                    @foreach ($foto as $item)
                        <a class="bpjs-media-foto-kartu" href="{{ $item['url'] }}">
                            @if ($item['gambar'])
                                <img src="{{ $item['gambar'] }}" alt="{{ $item['judul'] }}">
                            @else
                                <div class="bpjs-media-tanpa" aria-hidden="true"><i class="fa fa-camera"></i></div>
                            @endif
                            <span>
                                <strong>{{ $item['judul'] }}</strong>
                                <em>{{ $item['tanggal'] }}</em>
                            </span>
                        </a>
                    @endforeach
                </div>
                @if ($jumlahHalaman > 1)
                    <nav class="bpjs-berita-halaman" aria-label="Halaman galeri foto">
                        @if ($halaman <= 1)
                            <span>Sebelumnya</span>
                        @else
                            <a href="{{ site_url('media') }}?halaman={{ $halaman - 1 }}#galeri-foto">Sebelumnya</a>
                        @endif
                        <strong>Halaman {{ $halaman }} dari {{ $jumlahHalaman }}</strong>
                        @if ($halaman >= $jumlahHalaman)
                            <span>Berikutnya</span>
                        @else
                            <a href="{{ site_url('media') }}?halaman={{ $halaman + 1 }}#galeri-foto">Berikutnya</a>
                        @endif
                    </nav>
                @endif
            @endif
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var jalur = document.querySelector('.bpjs-media-jalur');
            if (!jalur) return;
            var rel = jalur.querySelector('.bpjs-media-rel');
            var kartu = rel.children;
            var indeks = 0;
            var jeda = false;
            var tombol = document.querySelectorAll('.bpjs-media-arah button');
            var terlihat = function () {
                return window.innerWidth <= 760 ? 1 : 3;
            };
            var batasGeser = function () {
                return Math.max(0, kartu.length - terlihat());
            };
            var gambar = function () {
                if (!kartu.length) return;
                var batas = batasGeser();
                if (indeks > batas) indeks = 0;
                if (indeks < 0) indeks = batas;
                var lebar = kartu[0].getBoundingClientRect().width;
                var celah = parseFloat(getComputedStyle(rel).columnGap || getComputedStyle(rel).gap) || 0;
                rel.style.transform = 'translateX(' + (-indeks * (lebar + celah)) + 'px)';
                tombol.forEach(function (item) {
                    item.disabled = batas === 0;
                });
            };
            var geser = function (arah) {
                if (batasGeser() === 0) return;
                indeks += arah;
                gambar();
            };
            tombol.forEach(function (item) {
                item.addEventListener('click', function () {
                    geser(item.getAttribute('data-geser') === 'next' ? 1 : -1);
                });
            });
            jalur.addEventListener('mouseenter', function () { jeda = true; });
            jalur.addEventListener('mouseleave', function () { jeda = false; });
            window.addEventListener('resize', gambar);
            gambar();
            window.setInterval(function () {
                if (jeda || document.hidden) return;
                geser(1);
            }, 4500);
        });
    </script>
@endpush
