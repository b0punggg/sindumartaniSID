@extends('layanan_mandiri.auth.index')

@section('content')
    <form id="validasi" class="login-form" action="<?= site_url('layanan-mandiri/reset-password') ?>" method="post">
        @if (isset($telepon))
            <input type="hidden" name="telepon" value="<?= $telepon ?>">
        @elseif (isset($telegram))
            <input type="hidden" name="telegram" value="<?= $telegram ?>">
        @else
            <input type="hidden" name="email" value="<?= $email ?>">
        @endif
        <input type="hidden" name="token" value="<?= $token ?>">
        <div class="form-group">
            <input
                name="pin"
                type="password"
                placeholder="PIN"
                autocomplete="off"
                class="form-control required"
                minlength="6"
                maxlength="6"
            >
        </div>
        <div class="form-group">
            <input
                name="pin_confirmation"
                type="password"
                placeholder="Konfirmasi PIN"
                autocomplete="off"
                class="form-control required"
                minlength="6"
                maxlength="6"
            >
        </div>
        <div class="form-group">
            <button type="submit" class="btn"><b>Reset PIN</b></button>
        </div>
    </form>
@endsection
