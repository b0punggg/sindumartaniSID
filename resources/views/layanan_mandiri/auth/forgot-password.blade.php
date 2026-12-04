@extends('layanan_mandiri.auth.index')

@section('content')
    <form id="validasi" action="<?= ci_route('layanan-mandiri.cek-pin') ?>" method="post" class="login-form">
        <div class="form-group form-login">
            <input
                type="text"
                autocomplete="off"
                value=""
                class="form-control required nik <?= jecho($cek_anjungan['keyboard'] == 1, true, 'kbvnumber') ?>"
                name="nik"
                placeholder="NIK"
                maxlength="16"
            >
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-block bg-green" name="via" value="whatsapp"><b>WhatsApp</b></button>
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-block bg-green" name="via" value="email"><b>Email</b></button>
        </div>
        <div class="login-alt-links">
            <a href="<?= site_url('layanan-mandiri/masuk') ?>">Masuk</a>
            <a href="<?= site_url('layanan-mandiri/masuk-ektp') ?>">Masuk e-KTP</a>
        </div>
    </form>
@endsection
