{{-- Props: activity, image, number (urutan tampil), bag (error validasi foto ini). Dipakai di dalam x-data="galleryOrder". --}}
@props(['activity', 'image', 'number', 'bag'])

<article
    :style="{ order: ids.indexOf({{ $image->id }}) }"
    @dragover.prevent
    @drop.prevent="dropOn({{ $image->id }})"
    :class="dragging === {{ $image->id }} ? 'opacity-50' : ''"
    class="flex flex-col overflow-hidden rounded border border-gray-200 bg-white shadow-sm"
>
    <div
        draggable="true"
        role="button"
        tabindex="0"
        aria-label="Lihat foto {{ $number }}"
        @keydown.enter.prevent="openPhoto({{ $image->id }})"
        @keydown.space.prevent="openPhoto({{ $image->id }})"
        @dragstart="dragging = {{ $image->id }}"
        @dragend="dragging = null"
        class="group relative aspect-[4/3] cursor-zoom-in bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary"
        title="Klik untuk pratinjau, seret untuk mengurutkan"
    >
        <img src="{{ $image->image_url }}" alt="{{ $image->caption ?: 'Foto '.$number }}" class="absolute inset-0 h-full w-full object-cover" loading="lazy" draggable="false" @click="openPhoto({{ $image->id }})">

        {{-- Ikon zoom saat hover (sama seperti dokumentasi di halaman publik) --}}
        <span class="pointer-events-none absolute inset-0 flex items-center justify-center bg-black/0 transition-colors duration-300 group-hover:bg-black/25">
            <span class="flex h-10 w-10 scale-90 items-center justify-center rounded-full bg-white/90 text-secondary-dark opacity-0 transition-all duration-300 group-hover:scale-100 group-hover:opacity-100">
                <x-ui.icon name="zoom-plus" class="h-5 w-5" />
            </span>
        </span>

        <span class="absolute left-2 top-2 rounded-sm bg-black/60 px-2 py-0.5 text-xs font-semibold text-white" x-text="ids.indexOf({{ $image->id }}) + 1"></span>

        <div class="absolute right-2 top-2 flex gap-1">
            <button type="button" @click="move({{ $image->id }}, -1)" :disabled="ids.indexOf({{ $image->id }}) === 0" aria-label="Geser ke depan" class="flex h-7 w-7 items-center justify-center rounded-sm bg-white/90 text-gray-700 hover:bg-white disabled:opacity-40">
                <x-ui.icon name="back" class="h-3.5 w-3.5" />
            </button>
            <button type="button" @click="move({{ $image->id }}, 1)" :disabled="ids.indexOf({{ $image->id }}) === ids.length - 1" aria-label="Geser ke belakang" class="flex h-7 w-7 items-center justify-center rounded-sm bg-white/90 text-gray-700 hover:bg-white disabled:opacity-40">
                <x-ui.icon name="next" class="h-3.5 w-3.5" />
            </button>
        </div>
    </div>

    <div class="mt-auto p-3" x-data="{ dirty: {{ $bag->any() ? 'true' : 'false' }}, fileName: '' }">
        <form
            id="update-{{ $image->id }}"
            method="POST"
            data-confirm-title="Terapkan perubahan foto?"
            data-confirm-message="Perubahan pada foto ini langsung diterapkan ke website."
            data-confirm-label="Ya, simpan"
            action="{{ route('admin.gallery.update', [$activity, $image]) }}"
            enctype="multipart/form-data"
            data-unsaved-guard
            {{ $bag->any() ? 'data-unsaved-dirty' : '' }}
        >
            @csrf
            @method('PATCH')

            <textarea
                name="caption"
                rows="2"
                maxlength="255"
                placeholder="Deskripsi singkat foto..."
                aria-label="Deskripsi singkat foto {{ $number }}"
                @input="dirty = true"
                @keydown.ctrl.enter.prevent="$el.form.requestSubmit()"
                class="block w-full resize-none rounded border border-gray-300 bg-white px-2.5 py-2 text-[13px] leading-snug text-gray-900 placeholder:text-gray-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
            >{{ $bag->any() ? old('caption', $image->caption) : $image->caption }}</textarea>

            <p x-show="fileName" x-cloak class="mt-1.5 truncate text-xs text-amber-700">Foto pengganti: <span x-text="fileName" class="font-medium"></span> — tekan Simpan untuk menerapkan.</p>

            <div class="mt-2 flex items-center gap-1.5">
                {{-- Ganti foto: pilih file, lalu tekan Simpan (dengan konfirmasi) --}}
                <label class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded border border-gray-300 bg-white px-2.5 text-xs font-semibold text-gray-600 transition focus-within:ring-2 focus-within:ring-primary hover:border-primary hover:text-primary">
                    <x-ui.icon name="upload" class="h-3.5 w-3.5" />
                    Ganti
                    <span class="sr-only">foto {{ $number }}</span>
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="dirty = true; fileName = $el.files[0]?.name ?? ''">
                </label>

                {{-- Hapus: mengirim form terpisah di bawah (atribut form) --}}
                <button type="submit" form="delete-{{ $image->id }}" aria-label="Hapus foto {{ $number }}" class="inline-flex h-8 items-center gap-1.5 rounded border border-gray-300 bg-white px-2.5 text-xs font-semibold text-gray-600 transition hover:border-primary hover:bg-primary-light hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                    <x-ui.icon name="trash" class="h-3.5 w-3.5" />
                    Hapus
                </button>

                {{-- Simpan deskripsi: muncul hanya setelah deskripsi diubah --}}
                <button type="submit" x-show="dirty" x-cloak title="Simpan deskripsi" aria-label="Simpan deskripsi" class="ml-auto inline-flex h-8 items-center gap-1.5 rounded bg-primary px-3 text-xs font-semibold text-white transition hover:bg-primary-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1">
                    Simpan
                </button>
            </div>
        </form>

        <form id="delete-{{ $image->id }}" method="POST" action="{{ route('admin.gallery.destroy', [$activity, $image]) }}" data-confirm-title="Hapus foto?" data-confirm-message="Foto ini akan dihapus permanen dari galeri. Tindakan ini tidak dapat dibatalkan." data-confirm-label="Ya, hapus" class="hidden">
            @csrf
            @method('DELETE')
        </form>

        <x-ui.error :messages="array_merge($bag->get('caption'), $bag->get('image'))" class="mt-2 text-xs" />
    </div>
</article>
