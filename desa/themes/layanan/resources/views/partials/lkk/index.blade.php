@extends('theme::layouts.right-sidebar')

@section('content')
    <div class="single_page_area">
        <div class="box-body">
            <div class="row">
                @unless ($lembagaAktif)
                    <div class="col-sm-3">
                        <label for="list_lembaga">Lembaga</label>
                        <select class="form-control input-sm" id="list_lembaga" name="lembaga">
                            <option selected value="">Semua</option>
                            @foreach ($lembaga as $item)
                                <option value="{{ $item }}">{{ $item }}</option>
                            @endforeach
                        </select>
                    </div>
                @endunless
                <div class="col-sm-3">
                    <label for="list_tahun">Periode</label>
                    <select class="form-control input-sm" id="list_tahun" name="tahun">
                        <option selected value="">Semua</option>
                        @foreach ($tahun as $item)
                            <option value="{{ $item }}">{{ $item }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-3">
                    <label for="list_status">Status</label>
                    <select class="form-control input-sm" id="list_status" name="status">
                        <option selected value="">Semua</option>
                        @foreach ($status as $item)
                            <option value="{{ $item }}">{{ $item }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <hr>
            <div class="table-responsive">
                <table class="table table-striped table-bordered" id="tabelData">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Judul</th>
                            @unless ($lembagaAktif)
                                <th>Lembaga</th>
                            @endunless
                            <th>Periode</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daftar as $item)
                            <tr>
                                <td class="text-center"></td>
                                <td>{{ $item['nama'] }}</td>
                                @unless ($lembagaAktif)
                                    <td>{{ $item['lembaga'] }}</td>
                                @endunless
                                <td class="text-center">{{ $item['tahun'] }}</td>
                                <td class="text-center">{{ $item['status'] }}</td>
                                <td>
                                    <a class="btn btn-primary btn-block" href="{{ $item['url'] }}" target="_blank" rel="noopener">Lihat</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            var denganLembaga = {{ $lembagaAktif ? 'false' : 'true' }};
            var kolomPeriode = denganLembaga ? 3 : 2;
            var kolomStatus = denganLembaga ? 4 : 3;
            var kolomAksi = denganLembaga ? 5 : 4;

            var tabelData = $('#tabelData').DataTable({
                autoWidth: false,
                ordering: true,
                order: [[kolomPeriode, 'desc']],
                columnDefs: [{
                    targets: [0, kolomAksi],
                    orderable: false,
                    searchable: false
                }],
                language: {
                    emptyTable: 'Belum ada data LKK.',
                    zeroRecords: 'Belum ada data LKK pada filter ini.',
                    search: 'Cari',
                    lengthMenu: 'Tampilkan _MENU_',
                    info: 'Menampilkan _START_–_END_ dari _TOTAL_',
                    infoEmpty: 'Tidak ada data',
                    infoFiltered: '',
                    paginate: {
                        previous: 'Sebelumnya',
                        next: 'Berikutnya'
                    }
                },
                drawCallback: function() {
                    var api = this.api();
                    api.column(0, {
                        search: 'applied',
                        order: 'applied'
                    }).nodes().each(function(cell, i) {
                        cell.innerHTML = api.page.info().start + i + 1;
                    });
                }
            });

            $('#list_lembaga, #list_tahun, #list_status').on('change', function() {
                var saring = function(nilai) {
                    return nilai ? '^' + nilai.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '$' : '';
                };

                if (denganLembaga) {
                    tabelData.column(2).search(saring($('#list_lembaga').val()), true, false);
                }
                tabelData.column(kolomPeriode).search(saring($('#list_tahun').val()), true, false);
                tabelData.column(kolomStatus).search(saring($('#list_status').val()), true, false).draw();
            });
        });
    </script>
@endpush
