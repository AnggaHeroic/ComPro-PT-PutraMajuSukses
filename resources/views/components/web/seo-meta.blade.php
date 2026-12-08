{{-- Props: title, description (sudah di-escape oleh @section). $siteInfo disuplai view composer.
     Canonical, Open Graph, dan data terstruktur perusahaan. JSON_HEX_TAG mencegah isian admin menutup tag script. --}}
@props(['title', 'description'])

<link rel="canonical" href="{{ url()->current() }}">
<meta property="og:type" content="website">
<meta property="og:locale" content="id_ID">
<meta property="og:site_name" content="{{ $siteInfo('company_logo_alt') }}">
<meta property="og:title" content="{!! $title !!}">
<meta property="og:description" content="{!! $description !!}">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ url($siteInfo->image('company_logo')) }}">
<meta name="twitter:card" content="summary">
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    'name' => $siteInfo('company_logo_alt'),
    'url' => route('home'),
    'logo' => url($siteInfo->image('company_logo')),
    'email' => $siteInfo('contact_email'),
    'telephone' => $siteInfo('contact_phone'),
    'address' => $siteInfo('contact_address'),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
