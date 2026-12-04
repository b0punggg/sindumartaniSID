@extends('theme::template')

@section('layout')
    <section class="bpjs-berita">
        <div class="bpjs-wrap">
            <header class="bpjs-berita-judul">
                <h1>Berita</h1>
            </header>

            @if ($unggulan->isEmpty())
                <p class="bpjs-berita-kosong">Belum ada berita.</p>
            @else
                <div class="bpjs-berita-atas {{ $populer->isEmpty() ? 'is-penuh' : '' }}">
                    <div class="bpjs-berita-sorotan">
                        @foreach ($unggulan as $item)
                            <article class="bpjs-berita-slide {{ $loop->first ? 'is-aktif' : '' }}">
                                <a href="{{ $item['url'] }}">
                                    @if ($item['gambar'])
                                        <img src="{{ $item['gambar'] }}" alt="">
                                    @else
                                        <span class="bpjs-berita-tanpa"><i class="fa fa-newspaper-o"></i></span>
                                    @endif
                                    <span class="bpjs-berita-teks">
                                        <em>{{ $item['kategori'] }}</em>
                                        <strong>{{ $item['judul'] }}</strong>
                                        <time>Dipost pada tanggal {{ $item['tanggal'] }}</time>
                                    </span>
                                </a>
                            </article>
                        @endforeach
                        @if ($unggulan->count() > 1)
                            <button class="bpjs-berita-panah is-kiri" type="button" aria-label="Berita sebelumnya"><i class="fa fa-angle-left"></i></button>
                            <button class="bpjs-berita-panah is-kanan" type="button" aria-label="Berita berikutnya"><i class="fa fa-angle-right"></i></button>
                        @endif
                    </div>

                    @if ($populer->isNotEmpty())
                        <aside class="bpjs-berita-populer">
                            <h2>Berita terbaru</h2>
                            <ul>
                                @foreach ($populer as $item)
                                    <li>
                                        <a href="{{ $item['url'] }}">
                                            <span class="bpjs-berita-mini">
                                                @if ($item['gambar'])
                                                    <img src="{{ $item['gambar'] }}" alt="">
                                                @else
                                                    <i class="fa fa-newspaper-o"></i>
                                                @endif
                                            </span>
                                            <span>
                                                <strong>{{ $item['judul'] }}</strong>
                                                <time><i class="fa fa-clock-o"></i> {{ $item['tanggal'] }}</time>
                                            </span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </aside>
                    @endif
                </div>
            @endif

            @if ($lainnya->isNotEmpty())
                <div class="bpjs-berita-lain">
                    <h2>Berita lainnya</h2>
                    <div class="bpjs-berita-kisi">
                        @foreach ($lainnya as $item)
                            <a href="{{ $item['url'] }}">
                                <span class="bpjs-berita-kisi-gambar">
                                    @if ($item['gambar'])
                                        <img src="{{ $item['gambar'] }}" alt="">
                                    @else
                                        <i class="fa fa-newspaper-o"></i>
                                    @endif
                                </span>
                                <em>{{ $item['kategori'] }}</em>
                                <strong>{{ $item['judul'] }}</strong>
                                <time>{{ $item['tanggal'] }}</time>
                            </a>
                        @endforeach
                    </div>
                    @if ($lainnya->lastPage() > 1)
                        <nav class="bpjs-berita-halaman" aria-label="Halaman berita">
                            @if ($lainnya->onFirstPage())
                                <span>Sebelumnya</span>
                            @else
                                <a href="{{ $lainnya->previousPageUrl() }}">Sebelumnya</a>
                            @endif
                            <strong>Halaman {{ $lainnya->currentPage() }} dari {{ $lainnya->lastPage() }}</strong>
                            @if ($lainnya->hasMorePages())
                                <a href="{{ $lainnya->nextPageUrl() }}">Berikutnya</a>
                            @else
                                <span>Berikutnya</span>
                            @endif
                        </nav>
                    @endif
                </div>
            @endif
        </div>
    </section>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var kotak = document.querySelector('.bpjs-berita-sorotan');
            if (!kotak) return;
            var slide = Array.prototype.slice.call(kotak.querySelectorAll('.bpjs-berita-slide'));
            var indeks = 0;
            var tampil = function (berikut) {
                indeks = (berikut + slide.length) % slide.length;
                slide.forEach(function (el, urut) {
                    el.classList.toggle('is-aktif', urut === indeks);
                });
            };
            var kiri = kotak.querySelector('.is-kiri');
            var kanan = kotak.querySelector('.is-kanan');
            if (kiri) kiri.addEventListener('click', function () { tampil(indeks - 1); });
            if (kanan) kanan.addEventListener('click', function () { tampil(indeks + 1); });
        });
    </script>
@endsection
