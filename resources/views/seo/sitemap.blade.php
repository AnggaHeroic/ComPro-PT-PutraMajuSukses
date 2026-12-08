{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
{{-- Variabel: $urls (daftar alamat halaman publik). Dibaca mesin pencari. --}}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($urls as $url)
    <url><loc>{{ $url }}</loc></url>
@endforeach
</urlset>
