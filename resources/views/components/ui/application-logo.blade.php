{{-- Props: tidak ada ($info disuplai view composer). Logo perusahaan; atribut diteruskan ke <img>. --}}
<img src="{{ $info->image('company_logo') }}" alt="{{ $info('company_logo_alt') }}" {{ $attributes }}>
