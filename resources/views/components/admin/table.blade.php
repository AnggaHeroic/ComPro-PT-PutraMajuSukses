{{-- Props: tidak ada. Slot = <thead> dan <tbody>. --}}
<table {{ $attributes->merge(['class' => 'min-w-full divide-y divide-gray-200 text-sm']) }}>
    {{ $slot }}
</table>
