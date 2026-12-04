@extends('theme::layouts.right-sidebar')

@section('content')
    <div class="single_page_area">
        <div class="box-body">
            <div class="row">
                <div class="col-sm-3">
                    <label for="list_tahun">Tahun</label>
                    <select class="form-control input-sm" id="list_tahun" name="tahun">
                        <option selected value="">Semua</option>
                        @foreach ($tahun as $item)
                            <option value="{{ $item }}">{{ $item }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-3">
                    <label for="list_kategori">Jenis Peraturan</label>
                    <select class="form-control input-sm" id="list_kategori" name="kategori">
                        <option selected value="">Semua</option>
                        @foreach ($jenis as $item)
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
                            <th>Judul Produk Hukum</th>
                            <th>Jenis Peraturan</th>
                            <th>Tahun</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daftar as $item)
                            <tr>
                                <td class="text-center"></td>
                                <td>{{ $item['nama'] }}</td>
                                <td>{{ $item['jenis'] }}</td>
                                <td class="text-center">{{ $item['tahun'] }}</td>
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
            var tabelData = $('#tabelData').DataTable({
                autoWidth: false,
                ordering: true,
                order: [[3, 'desc']],
                columnDefs: [{
                    targets: [0, 4],
                    orderable: false,
                    searchable: false
                }],
                language: {
                    emptyTable: 'Belum ada produk hukum.',
                    zeroRecords: 'Belum ada produk hukum pada filter ini.',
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

            $('#list_tahun, #list_kategori').on('change', function() {
                var saring = function(nilai) {
                    return nilai ? '^' + nilai.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '$' : '';
                };

                tabelData.column(2).search(saring($('#list_kategori').val()), true, false);
                tabelData.column(3).search(saring($('#list_tahun').val()), true, false).draw();
            });
        });
    </script>
@endpush
