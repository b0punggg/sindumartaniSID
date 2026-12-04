@extends('theme::layouts.full-content')

@section('content')
    <div class="bpjs-kalender" data-hari="{{ $hariIni }}">
        <section class="bpjs-kalender-bulan">
            <div class="bpjs-kalender-nav">
                <button type="button" data-bulan="prev" aria-label="Bulan sebelumnya"><i class="fa fa-angle-double-left"></i></button>
                <strong data-bulan-judul></strong>
                <button type="button" data-bulan="next" aria-label="Bulan berikutnya"><i class="fa fa-angle-double-right"></i></button>
            </div>
            <div class="bpjs-kalender-hari" aria-hidden="true">
                <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
            </div>
            <div class="bpjs-kalender-grid"></div>
        </section>
        <section class="bpjs-kalender-daftar">
            <div class="bpjs-kalender-nav">
                <button type="button" data-hari="prev" aria-label="Hari sebelumnya"><i class="fa fa-angle-double-left"></i></button>
                <strong data-hari-judul></strong>
                <button type="button" data-hari="next" aria-label="Hari berikutnya"><i class="fa fa-angle-double-right"></i></button>
            </div>
            <p class="bpjs-kalender-kosong" hidden>Belum ada agenda pada hari ini.</p>
            <ul></ul>
        </section>
        <script type="application/json" id="bpjs-kalender-data">@json($agenda)</script>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var kotak = document.querySelector('.bpjs-kalender');
            var sumber = document.getElementById('bpjs-kalender-data');
            if (!kotak || !sumber) return;
            var data = [];
            try { data = JSON.parse(sumber.textContent || '[]'); } catch (e) { data = []; }
            var hariNama = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            var bulanNama = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            var pecah = (kotak.getAttribute('data-hari') || '').split('-');
            var aktif = new Date(Number(pecah[0]), Number(pecah[1]) - 1, Number(pecah[2]));
            var judulBulan = kotak.querySelector('[data-bulan-judul]');
            var judulHari = kotak.querySelector('[data-hari-judul]');
            var grid = kotak.querySelector('.bpjs-kalender-grid');
            var daftar = kotak.querySelector('.bpjs-kalender-daftar ul');
            var kosong = kotak.querySelector('.bpjs-kalender-kosong');
            var kunci = function (waktu) {
                return waktu.getFullYear() + '-' + String(waktu.getMonth() + 1).padStart(2, '0') + '-' + String(waktu.getDate()).padStart(2, '0');
            };
            var adaAgenda = function (nilai) {
                return data.some(function (baris) { return baris.tanggal === nilai; });
            };
            var gambarDaftar = function () {
                judulHari.textContent = hariNama[aktif.getDay()] + ', ' + String(aktif.getDate()).padStart(2, '0') + ' ' + bulanNama[aktif.getMonth()] + ' ' + aktif.getFullYear();
                var hari = kunci(aktif);
                var item = data.filter(function (baris) { return baris.tanggal === hari; })
                    .sort(function (a, b) { return b.jam.localeCompare(a.jam); });
                daftar.innerHTML = '';
                kosong.hidden = item.length !== 0;
                item.forEach(function (baris) {
                    var li = document.createElement('li');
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
            var gambarBulan = function () {
                judulBulan.textContent = bulanNama[aktif.getMonth()] + ' ' + aktif.getFullYear();
                grid.innerHTML = '';
                var awal = new Date(aktif.getFullYear(), aktif.getMonth(), 1);
                var mundur = (awal.getDay() + 6) % 7;
                var mulai = new Date(awal);
                mulai.setDate(1 - mundur);
                for (var i = 0; i < 42; i++) {
                    var tanggal = new Date(mulai);
                    tanggal.setDate(mulai.getDate() + i);
                    var tombol = document.createElement('button');
                    tombol.type = 'button';
                    tombol.textContent = String(tanggal.getDate());
                    tombol.setAttribute('data-tanggal', kunci(tanggal));
                    if (tanggal.getMonth() !== aktif.getMonth()) tombol.classList.add('is-luar');
                    if (kunci(tanggal) === kunci(aktif)) tombol.classList.add('is-pilih');
                    if (adaAgenda(kunci(tanggal))) tombol.classList.add('is-ada');
                    tombol.addEventListener('click', function () {
                        var potong = this.getAttribute('data-tanggal').split('-');
                        aktif = new Date(Number(potong[0]), Number(potong[1]) - 1, Number(potong[2]));
                        gambarBulan();
                        gambarDaftar();
                    });
                    grid.appendChild(tombol);
                }
            };
            kotak.querySelector('[data-bulan="prev"]').addEventListener('click', function () {
                aktif = new Date(aktif.getFullYear(), aktif.getMonth() - 1, 1);
                gambarBulan();
                gambarDaftar();
            });
            kotak.querySelector('[data-bulan="next"]').addEventListener('click', function () {
                aktif = new Date(aktif.getFullYear(), aktif.getMonth() + 1, 1);
                gambarBulan();
                gambarDaftar();
            });
            kotak.querySelector('[data-hari="prev"]').addEventListener('click', function () {
                aktif.setDate(aktif.getDate() - 1);
                gambarBulan();
                gambarDaftar();
            });
            kotak.querySelector('[data-hari="next"]').addEventListener('click', function () {
                aktif.setDate(aktif.getDate() + 1);
                gambarBulan();
                gambarDaftar();
            });
            gambarBulan();
            gambarDaftar();
        });
    </script>
@endpush
