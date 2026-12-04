@extends('admin.layouts.index')

@section('title')
    <h1>Kebudayaan</h1>
@endsection

@section('breadcrumb')
    <li class="active">Kebudayaan</li>
@endsection

@section('content')
    @include('admin.layouts.components.notifikasi')
    <div class="box box-info">
        <div class="box-header with-border">
            @if ($bolehUbah)
                <a href="{{ ci_route('data_kebudayaan.form') }}" class="btn btn-social btn-success btn-sm"><i class="fa fa-plus"></i> Tambah</a>
            @endif
            <form method="get" action="{{ ci_route('data_kebudayaan.index') }}" class="form-inline pull-right">
                <select name="kategori" class="form-control input-sm" onchange="this.form.submit()">
                    <option value="">Semua kategori</option>
                    @foreach ($kategori as $kode => $nama)
                        <option value="{{ $kode }}" @selected($aktif === $kode)>{{ $nama }}</option>
                    @endforeach
                </select>
            </form>
        </div>
        <div class="box-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Kategori</th>
                            <th>Lokasi</th>
                            <th>Tampil</th>
                            @if ($bolehUbah || $bolehHapus)
                                <th>Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($daftar as $item)
                            <tr>
                                <td>{{ $item->nama }}</td>
                                <td>{{ $kategori[$item->kategori] ?? '' }}</td>
                                <td>{{ $item->lokasi }}</td>
                                <td>{{ $item->tampil ? 'Ya' : 'Tidak' }}</td>
                                @if ($bolehUbah || $bolehHapus)
                                    <td style="white-space: nowrap;">
                                        @if ($bolehUbah)
                                            <a href="{{ ci_route('data_kebudayaan.form', $item->id) }}" class="btn btn-warning btn-sm">Ubah</a>
                                        @endif
                                        @if ($bolehHapus)
                                            {!! form_open(ci_route('data_kebudayaan.hapus', $item->id), 'style="display:inline" onsubmit="return confirm(\'Hapus data ini?\')"') !!}
                                            <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                            {!! form_close() !!}
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">Belum ada data kebudayaan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
