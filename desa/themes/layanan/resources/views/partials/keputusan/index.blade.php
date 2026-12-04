@extends('theme::layouts.right-sidebar')
@include('theme::commons.asset_sweetalert')

@section('content')
    <div class="single_page_area">
        <div class="box-body">
            <div class="row">
                <div class="col-sm-3">
                    <label for="list_tahun">Tahun</label>
                    <select class="form-control input-sm" id="list_tahun" name="tahun">
                        <option selected value="">Semua</option>
                    </select>
                </div>
            </div>
            <hr>
            <div class="table-responsive">
                <table class="table table-striped table-bordered" id="tabelData">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Judul Keputusan</th>
                            <th>Tahun</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            $.get('{{ route('api.tahun-keputusan-lurah') }}', function(data) {
                var selectTahun = $('#list_tahun');
                (data.data || []).forEach(function(item) {
                    selectTahun.append('<option value="' + item + '">' + item + '</option>');
                });
            });

            var tabelData = $('#tabelData').DataTable({
                processing: true,
                serverSide: true,
                autoWidth: false,
                ordering: true,
                ajax: {
                    url: `{{ route('api.keputusan-lurah') }}`,
                    method: 'GET',
                    data: function(row) {
                        var tahun = $('#list_tahun').val();
                        var params = {
                            "page[size]": row.length,
                            "page[number]": (row.start / row.length) + 1,
                            "filter[search]": row.search.value,
                            "sort": `${row.order[0]?.dir === "asc" ? "" : "-"}${row.columns[row.order[0]?.column]?.name}`
                        };

                        if (tahun) {
                            params['filter[tahun]'] = tahun;
                        }

                        return params;
                    },
                    dataSrc: function(json) {
                        json.recordsTotal = json.meta.pagination.total;
                        json.recordsFiltered = json.meta.pagination.total;
                        return json.data;
                    },
                    error: function(xhr) {
                        console.error('AJAX Error:', xhr.responseText);
                        Swal.fire('Error', 'Terjadi kesalahan saat memuat data.', 'error');
                    }
                },
                columns: [{
                        data: null,
                        searchable: false,
                        orderable: false,
                        className: 'text-center'
                    },
                    {
                        data: 'nama',
                        name: 'nama',
                        render: (data, type, row) => row.attributes.nama
                    },
                    {
                        data: 'tahun',
                        name: 'tahun',
                        className: 'text-center',
                        render: (data, type, row) => row.attributes.tahun || '-'
                    },
                    {
                        data: null,
                        searchable: false,
                        orderable: false,
                        render: (data, type, row) => {
                            if (row.attributes.satuan || row.attributes.url) {
                                return `<button class="btn btn-primary btn-block lihat-dokumen"
                                        data-nama="${row.attributes.nama}"
                                        data-url="${row.attributes.url || ''}"
                                        data-file="${row.attributes.satuan || ''}">
                                        Lihat
                                    </button>`;
                            }
                            return '';
                        }
                    }
                ],
                order: [
                    [2, 'desc']
                ],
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

            $(document).on('change', '#list_tahun', function() {
                tabelData.ajax.reload();
            });

            $(document).on('click', '.lihat-dokumen', function() {
                var nama = $(this).data('nama');
                var file = $(this).data('url') || $(this).data('file');

                nama = String(nama).toLowerCase().replace(/ /g, '-').replace(/[^\w-]+/g, '');

                if (!file) {
                    Swal.fire('Error', 'File tidak ditemukan.', 'error');
                    return;
                }

                Swal.fire({
                    title: '<h4 style="margin-bottom: 10px;">Lihat</h4>',
                    html: `
                        <div style="display: flex; flex-direction: column; align-items: center; width: 100%; gap: 15px;">
                            <iframe src="${file}" style="width: 100%; min-height: 400px; border: 1px solid #ddd; border-radius: 5px;"></iframe>
                        </div>
                    `,
                    width: '60%',
                    heightAuto: true,
                    showCloseButton: true,
                    showConfirmButton: false
                });
            });
        });
    </script>
@endpush
