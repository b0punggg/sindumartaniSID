@php
    $anakMenu = $item->childrens->filter(fn ($anak) => trim((string) $anak->nama) !== '');
    $tautanMenu = $item->link === '#' ? ($anakMenu->first()->link_url ?? '#') : $item->link_url;
@endphp
<li>
    <a href="{{ $tautanMenu }}">{{ $item->nama }}</a>
    @if ($anakMenu->isNotEmpty())
        <button class="bpjs-menu-panah" type="button" aria-expanded="false" aria-label="Buka submenu {{ $item->nama }}"></button>
        <ul class="dropdown-menu">
            @foreach ($anakMenu as $anak)
                @include('theme::partials.menu_item', ['item' => $anak])
            @endforeach
        </ul>
    @endif
</li>
