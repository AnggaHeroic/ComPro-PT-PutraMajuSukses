{{-- Props: variant (success|warning). Slot = teks status. --}}
@props(['variant' => 'success'])

<span {{ $attributes->class(['rounded-sm px-2 py-0.5 text-xs font-medium', $variant === 'warning' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800']) }}>{{ $slot }}</span>
