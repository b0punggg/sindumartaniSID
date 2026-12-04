@extends('admin.layouts.index')

@section('title')
    <h1>{{ $item ? 'Ubah' : 'Tambah' }} Data Kebudayaan</h1>
@endsection

@section('breadcrumb')
    <li><a href="{{ ci_route('data_kebudayaan.index') }}">Kebudayaan</a></li>
    <li class="active">{{ $item ? 'Ubah' : 'Tambah' }}</li>
@endsection

@section('content')
    @include('admin.layouts.components.notifikasi')
    <div class="box box-info">
        <div class="box-body">
            {!! form_open_multipart(ci_route('data_kebudayaan.simpan', $item->id ?? ''), 'class="form-horizontal"') !!}
            <div class="form-group">
                <label class="col-sm-3 control-label">Nama</label>
                <div class="col-sm-6">
                    <input type="text" name="nama" class="form-control" maxlength="150" required value="{{ $item->nama ?? '' }}">
                </div>
            </div>
            <div class="form-group">
                <label class="col-sm-3 control-label">Kategori</label>
                <div class="col-sm-6">
                    <select name="kategori" class="form-control" required>
                        <option value="">Pilih kategori</option>
                        @foreach ($kategori as $kode => $nama)
                            <option value="{{ $kode }}" @selected(($item->kategori ?? '') === $kode)>{{ $nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="col-sm-3 control-label">Lokasi</label>
                <div class="col-sm-6">
                    <input type="text" name="lokasi" class="form-control" maxlength="150" value="{{ $item->lokasi ?? '' }}" placeholder="Padukuhan atau tempat">
                </div>
            </div>
            <div class="form-group">
                <label class="col-sm-3 control-label">Keterangan</label>
                <div class="col-sm-6">
                    <textarea name="keterangan" class="form-control" rows="6" maxlength="5000">{{ $item->keterangan ?? '' }}</textarea>
                </div>
            </div>
            <div class="form-group">
                <label class="col-sm-3 control-label">Foto</label>
                <div class="col-sm-6">
                    <input type="file" name="foto" accept=".jpg,.jpeg,.png,.webp">
                    <p class="help-block">JPG, PNG, atau WebP, paling besar 2 MB. Kosongkan jika foto tidak diganti.</p>
                    @if (! empty($item->foto) && is_file(FCPATH . 'desa/upload/kebudayaan/' . $item->foto))
                        <img src="{{ base_url('desa/upload/kebudayaan/' . $item->foto) }}" alt="" style="max-width: 220px; margin-top: 8px;">
                    @endif
                </div>
            </div>
            <div class="form-group">
                <label class="col-sm-3 control-label">Tampil di situs</label>
                <div class="col-sm-6">
                    <input type="checkbox" name="tampil" value="1" @checked(! $item || $item->tampil)> Ya
                </div>
            </div>
            <div class="form-group">
                <div class="col-sm-offset-3 col-sm-6">
                    <button type="submit" class="btn btn-social btn-info btn-sm"><i class="fa fa-check"></i> Simpan</button>
                    <a href="{{ ci_route('data_kebudayaan.index') }}" class="btn btn-social btn-default btn-sm"><i class="fa fa-arrow-left"></i> Kembali</a>
                </div>
            </div>
            {!! form_close() !!}
        </div>
    </div>
@endsection
