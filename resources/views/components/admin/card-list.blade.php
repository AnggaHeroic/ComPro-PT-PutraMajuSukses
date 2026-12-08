{{-- Props: name (wajib), items, itemLabel, maxTitle, maxText, maxItems, minItems, singleLine, titlePlaceholder, textPlaceholder. Daftar butir berjudul yang bisa ditambah dan dihapus. --}}
@props([
    'name',
    'items' => [],
    'itemLabel' => 'Butir',
    'maxTitle' => 60,
    'maxText' => 300,
    'maxItems' => 10,
    'minItems' => 1,
    // Untuk isi pendek (satu baris, mis. data perusahaan) isi memakai kolom teks biasa, bukan kotak teks besar.
    'singleLine' => false,
    'titlePlaceholder' => 'Judul',
    'textPlaceholder' => 'Uraian',
])

{{-- Daftar kartu (judul + uraian) yang bisa ditambah, dihapus, dan diurutkan. Kartu yang kosong total dibuang saat disimpan. --}}
<div
    x-data="{
        items: @js(array_values((array) $items)),
        move(from, to) {
            if (to < 0 || to >= this.items.length) return;
            this.items.splice(to, 0, this.items.splice(from, 1)[0]);
        },
    }"
    class="space-y-3"
>
    <template x-for="(item, index) in items" :key="index">
        <div class="rounded border border-gray-200 bg-gray-50 p-3">
            <div class="mb-2 flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $itemLabel }} <span x-text="index + 1"></span></span>

                <div class="flex items-center gap-1">
                    <button type="button" @click="move(index, index - 1)" :disabled="index === 0" aria-label="Naikkan" class="rounded border border-gray-300 bg-white p-1 text-gray-500 hover:bg-gray-100 disabled:opacity-30">
                        <x-ui.icon name="chevron-up" class="h-4 w-4" />
                    </button>
                    <button type="button" @click="move(index, index + 1)" :disabled="index === items.length - 1" aria-label="Turunkan" class="rounded border border-gray-300 bg-white p-1 text-gray-500 hover:bg-gray-100 disabled:opacity-30">
                        <x-ui.icon name="chevron-down" class="h-4 w-4" />
                    </button>
                    <button type="button" @click="items.splice(index, 1)" :disabled="items.length <= {{ $minItems }}" aria-label="Hapus {{ $itemLabel }}" class="ml-1 inline-flex items-center gap-1 rounded border border-red-200 bg-white px-1.5 py-1 text-xs font-medium text-red-700 hover:bg-red-50 disabled:opacity-30">
                        <x-ui.icon name="trash-simple" class="h-3.5 w-3.5" />
                        Hapus
                    </button>
                </div>
            </div>

            <input
                type="text"
                :name="'{{ $name }}[' + index + '][title]'"
                x-model="item.title"
                maxlength="{{ $maxTitle }}"
                placeholder="{{ $titlePlaceholder }}"
                aria-label="Judul {{ mb_strtolower($itemLabel) }}"
                class="block w-full rounded border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-900 shadow-sm placeholder:text-gray-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
            >
            @if ($singleLine)
                <input
                    type="text"
                    :name="'{{ $name }}[' + index + '][text]'"
                    x-model="item.text"
                    maxlength="{{ $maxText }}"
                    placeholder="{{ $textPlaceholder }}"
                    aria-label="Isi {{ mb_strtolower($itemLabel) }}"
                    class="mt-2 block w-full rounded border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder:text-gray-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                >
            @else
            <textarea
                :name="'{{ $name }}[' + index + '][text]'"
                x-model="item.text"
                rows="3"
                maxlength="{{ $maxText }}"
                placeholder="{{ $textPlaceholder }}"
                aria-label="Uraian {{ mb_strtolower($itemLabel) }}"
                class="mt-2 block w-full rounded border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder:text-gray-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
            ></textarea>
            @endif
        </div>
    </template>

    <button
        type="button"
        @click="items.push({ title: '', text: '' })"
        :disabled="items.length >= {{ $maxItems }}"
        class="inline-flex items-center gap-1.5 rounded border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-40"
    >
        <x-ui.icon name="plus" class="h-4 w-4" />
        Tambah {{ $itemLabel }}
    </button>
    <p class="text-xs text-gray-500">Maksimal {{ $maxItems }} kartu. Kartu yang dikosongkan seluruhnya tidak disimpan.</p>
</div>
