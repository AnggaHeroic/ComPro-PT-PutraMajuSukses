{{-- Props: name (wajib), label. Isian password dengan tombol tampilkan/sembunyikan. Atribut lain diteruskan ke input. --}}
@props(['name', 'label' => null])

<div x-data="{ show: false }">
    @if ($label)
        <x-ui.label :for="$name" :value="$label" />
    @endif
    <div class="relative">
        <x-ui.input :id="$name" :name="$name" type="password" x-bind:type="show ? 'text' : 'password'" {{ $attributes->merge(['class' => 'pe-16']) }} />
        <button type="button" @click="show = ! show" class="absolute inset-y-0 inset-e-0 px-3.5 text-xs font-medium text-gray-500 hover:text-primary focus:outline-none" x-text="show ? 'Sembunyikan' : 'Tampilkan'">Tampilkan</button>
    </div>
    <x-ui.error :messages="$errors->get($name)" class="mt-2" />
</div>
