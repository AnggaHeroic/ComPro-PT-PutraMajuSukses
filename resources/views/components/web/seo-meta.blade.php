{{-- Props: title, description (sudah di-escape oleh @section), shareImage (URL; kosong = logo). $siteInfo disuplai view composer.
     Judul, deskripsi, canonical, Open Graph, dan Twitter card. --}}
@props(['title' => '', 'description' => '', 'shareImage' => ''])

<title>@if ($title){!! $title !!} — @endif{{ $siteInfo('company_logo_alt') }}</title>
<meta name="description" content="{!! $description !!}">
<link rel="canonical" href="{{ url()->current() }}">
<meta property="og:type" content="website">
<meta property="og:locale" content="id_ID">
<meta property="og:site_name" content="{{ $siteInfo('company_logo_alt') }}">
<meta property="og:title" content="@if ($title){!! $title !!} — @endif{{ $siteInfo('company_logo_alt') }}">
<meta property="og:description" content="{!! $description !!}">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ url($shareImage ?: $siteInfo->image('company_logo')) }}">
<meta name="twitter:card" content="summary_large_image">
