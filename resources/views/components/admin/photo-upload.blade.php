{{-- Props: action (URL tujuan unggah). Tombol aktif setelah ada file dipilih. --}}
@props(['action'])

<form
    method="POST"
    action="{{ $action }}"
    enctype="multipart/form-data"
    data-unsaved-guard
    data-confirm-title="Unggah foto?"
    data-confirm-message="Foto yang dipilih akan ditambahkan ke galeri dan tampil di website."
    data-confirm-label="Ya, unggah"
    x-data="{ count: 0 }"
    class="flex flex-wrap items-start gap-3"
>
    @csrf
    <div class="min-w-0 flex-1">
        <input
            type="file"
            name="images[]"
            multiple
            required
            accept="image/jpeg,image/png,image/webp"
            @change="count = $event.target.files.length"
            class="block w-full text-sm text-gray-600 file:mr-3 file:rounded file:border file:border-gray-300 file:bg-white file:px-3 file:py-2 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-50"
        >
        <x-ui.error :messages="array_unique(array_merge($errors->get('images'), \Illuminate\Support\Arr::flatten($errors->get('images.*'))))" class="mt-2" />
    </div>

    <x-ui.button x-bind:disabled="count === 0">
        Unggah <span x-show="count > 0" x-text="'(' + count + ')'"></span>
    </x-ui.button>
</form>
