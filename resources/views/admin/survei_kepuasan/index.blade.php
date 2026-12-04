@extends('admin.layouts.index')

@section('title')
    <h1>Survei Kepuasan Masyarakat</h1>
@endsection

@section('breadcrumb')
    <li class="active">Survei Kepuasan Masyarakat</li>
@endsection

@section('content')
    @include('admin.layouts.components.notifikasi')
    <div class="box box-info">
        <div class="box-header with-border">
            <h3 class="box-title">
                @if ($ringkas['nilai'] === null)
                    Belum ada jawaban
                @else
                    Nilai {{ number_format($ringkas['nilai'], 2, ',', '.') }} · {{ $ringkas['mutu'] }} · {{ number_format($ringkas['jumlah'], 0, ',', '.') }} responden
                @endif
            </h3>
        </div>
        <div class="box-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Tahun</th>
                            <th>Layanan</th>
                            <th>Umur</th>
                            <th>Jenis kelamin</th>
                            <th>Pendidikan</th>
                            <th>Pekerjaan</th>
                            <th>Nilai</th>
                            <th>Saran</th>
                            @if ($bolehHapus)
                                <th>Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($jawaban as $baris)
                            @php
                                $rata = ($baris->u1 + $baris->u2 + $baris->u3 + $baris->u4 + $baris->u5 + $baris->u6 + $baris->u7 + $baris->u8 + $baris->u9) / 9;
                            @endphp
                            <tr>
                                <td>{{ date('d-m-Y H:i', strtotime($baris->created_at)) }}</td>
                                <td>{{ $baris->tahun }}</td>
                                <td>{{ $baris->jenis_layanan }}</td>
                                <td>{{ $baris->umur }}</td>
                                <td>{{ $baris->jenis_kelamin }}</td>
                                <td>{{ $baris->pendidikan }}</td>
                                <td>{{ $baris->pekerjaan }}</td>
                                <td>{{ number_format($rata * 25, 2, ',', '.') }}</td>
                                <td>{{ $baris->saran }}</td>
                                @if ($bolehHapus)
                                    <td>
                                        {!! form_open(ci_route('survei_kepuasan.hapus', $baris->id), 'onsubmit="return confirm(\'Hapus jawaban ini?\')"') !!}
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                        {!! form_close() !!}
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $bolehHapus ? 10 : 9 }}">Belum ada jawaban survei.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
