{{-- Props: tidak ada ($schema disuplai view composer). Data terstruktur perusahaan (JSON-LD); tidak tampil di halaman. JSON_HEX_TAG mencegah isian admin menutup tag script. --}}
<script type="application/ld+json">{!! json_encode($schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
