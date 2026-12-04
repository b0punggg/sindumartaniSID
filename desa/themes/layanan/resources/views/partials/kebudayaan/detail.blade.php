@extends('theme::layouts.full-content')

@section('content')
    <article class="bpjs-budaya-detail">
        <p><a href="{{ site_url('kebudayaan?kategori=' . $item['kategori']) }}">{{ $kategori }}</a></p>
        <h2>{{ $item['nama'] }}</h2>
        <div class="bpjs-budaya-isi">
            {!! $item['isi'] !!}
        </div>
    </article>
@endsection
