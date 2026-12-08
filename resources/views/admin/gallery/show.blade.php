@extends('layouts.app')

@section('header')
        <h1 class="font-display font-bold text-gray-900" title="{{ $activity->name }}">{{ $activity->name }}</h1>
        <p class="text-gray-500">
            {{ $activity->category->name }}
            &middot; {{ $images->count() }} foto (maksimal {{ $maxPerActivity }})
        </p>
@endsection

@section('actions')
        <x-ui.button variant="secondary" size="sm" :href="route('admin.activities.edit', $activity)">Edit aktivitas</x-ui.button>
        @if ($publicUrl)
            <x-ui.button variant="secondary" size="sm" :href="$publicUrl" target="_blank" rel="noopener">Lihat di website
                <x-ui.icon name="external" class="h-3.5 w-3.5" />
            </x-ui.button>
        @endif
        <x-admin.back :href="route('admin.gallery.index', ['category' => $activity->service_category_id])" />
@endsection

@section('content')
    {{-- Unggah foto --}}
    <x-admin.card title="Tambah foto" :description="'Pilih hingga '.$maxPerUpload.' foto sekaligus dengan format JPG, PNG, atau WebP. Ukuran maksimal '.number_format(config('images.max_upload_kb') / 1024, 0).' MB per foto. Foto akan otomatis dikonversi ke WebP dan dikompres.'" class="mb-8">
        <x-admin.photo-upload :action="route('admin.gallery.store', $activity)" />
    </x-admin.card>

    {{-- Daftar foto --}}
    @if ($images->isEmpty())
        <div class="rounded border border-dashed border-gray-300 px-6 py-14 text-center">
            <p class="font-medium text-gray-700">Galeri masih kosong</p>
            <p class="mt-1 text-sm text-gray-500">Halaman aktivitas di website tetap tampil normal tanpa bagian galeri. Unggah foto di atas untuk menambahkannya.</p>
        </div>
    @else
        <div x-data="galleryOrder(@js($images->pluck('id')->all()), @js($images->pluck('image_url', 'id')))">
            <form method="POST" action="{{ route('admin.gallery.reorder', $activity) }}" data-unsaved-guard data-confirm-title="Simpan urutan foto?" data-confirm-message="Urutan baru langsung dipakai di website." data-confirm-label="Ya, simpan" class="mb-4 flex flex-wrap items-center justify-between gap-3">
                @csrf
                @method('PUT')

                <p class="text-sm text-gray-500">Klik foto untuk pratinjau. Seret foto atau gunakan tombol panah untuk mengurutkan; urutan ini dipakai di website.</p>

                <template x-for="id in ids" :key="id">
                    <input type="hidden" name="order[]" :value="id">
                </template>

                <div class="flex items-center gap-3">
                    <span x-show="dirty" x-cloak class="text-xs text-amber-700">Urutan belum disimpan</span>
                    <x-ui.button x-bind:disabled="! dirty">Simpan urutan</x-ui.button>
                </div>
            </form>

            @error('order')
                <p class="mb-3 text-sm text-primary">{{ $message }}</p>
            @enderror

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($images as $image)
                    <x-admin.photo-card :activity="$activity" :image="$image" :number="$loop->iteration" :bag="$errors->getBag('image'.$image->id)" />
                @endforeach
            </div>

            {{-- Pratinjau foto (komponen yang sama dengan halaman publik) --}}
            <x-web.img-lightbox :images="$images->pluck('image_url')->all()" />
        </div>
    @endif
@endsection
