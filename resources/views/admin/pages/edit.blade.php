@extends('layouts.app')

@section('header')
        <x-admin.page-header :title="'Konten '.$definition['label']">
            {{ $definition['description'] }}
            <x-slot:meta>
                <x-admin.last-changed :subject="'page:'.$page" :since="$lastUpdatedAt" class="lg:border-l lg:border-gray-300 lg:pl-3" />
            </x-slot:meta>
        </x-admin.page-header>
@endsection

@section('actions')
        <x-admin.back :href="route('admin.pages.index')" />
        @if (Route::has($page))
            <x-ui.button variant="secondary" :href="route($page)" target="_blank" rel="noopener" size="sm" class="max-sm:hidden">Lihat halaman</x-ui.button>
        @endif
@endsection

@section('content')
    <form
        method="POST"
        action="{{ route('admin.pages.update', $page) }}"
        enctype="multipart/form-data"
        data-unsaved-guard
        {{ collect($errors->getBags())->contains(fn ($bag) => $bag->any()) ? 'data-unsaved-dirty' : '' }}
        class="[&_.shadow-sm]:shadow-none [&_.form-control]:shadow-none [&_section]:rounded-sm [&_header]:rounded-t-sm [&_input]:rounded-sm [&_textarea]:rounded-sm [&_button]:rounded-sm"
        x-data="pageEditor({
            active: @js($initialSection),
            sections: @js($sectionKeys),
        })"
        @invalid.capture="onInvalid($event)"
    >
        @csrf
        @method('PUT')
        {{-- Bagian yang sedang dibuka bukan isian: tidak dihitung sebagai perubahan --}}
        <input type="hidden" name="bagian" :value="active" data-unsaved-ignore>

        <div class="max-w-3xl">
            <div class="min-w-0" x-ref="top">

                {{-- Pilih bagian --}}
                <div class="rounded-sm border border-gray-300 bg-white p-4 sm:p-5">
                    <h2 class="text-sm font-semibold text-gray-900">Bagian halaman</h2>
                    <p class="mt-0.5 text-xs leading-5 text-gray-500">Pilih bagian yang ingin diubah. Perubahan di semua bagian disimpan sekaligus saat Anda menekan Simpan.</p>

                    {{-- Ponsel: kotak sama lebar dua kolom (sisa ganjil melebar penuh); layar lebar: berderet mengikuti panjang teks --}}
                    <div class="mt-4 grid grid-cols-2 gap-2 sm:flex sm:flex-wrap" role="tablist" aria-label="Bagian halaman">
                        @foreach ($definition['sections'] as $sectionKey => $section)
                            <button
                                type="button"
                                role="tab"
                                id="tab-{{ $sectionKey }}"
                                @click="select('{{ $sectionKey }}')"
                                :aria-selected="active === '{{ $sectionKey }}'"
                                :class="active === '{{ $sectionKey }}' ? 'border-primary bg-primary text-white' : 'border-gray-300 bg-white text-gray-700 hover:border-gray-400 hover:bg-gray-50'"
                                class="flex min-h-11 items-center gap-2 rounded-sm border px-3 py-2 text-left text-sm font-medium leading-tight transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1 max-sm:[&:last-child:nth-child(odd)]:col-span-2 sm:min-h-0 sm:py-1.5"
                            >
                                <span
                                    :class="active === '{{ $sectionKey }}' ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-500'"
                                    class="flex h-5 min-w-5 shrink-0 items-center justify-center rounded-sm text-[11px] font-bold"
                                    aria-hidden="true"
                                >{{ $loop->iteration }}</span>
                                {{ $section['label'] }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Form per bagian: hanya bagian aktif yang tampil (semua tetap ikut terkirim saat Simpan) --}}
                <div class="mt-4">
                    @foreach ($definition['sections'] as $sectionKey => $section)
                        <div x-show="active === '{{ $sectionKey }}'" x-cloak data-section="{{ $sectionKey }}" role="tabpanel" aria-labelledby="tab-{{ $sectionKey }}">
                            <x-admin.card :title="$section['label']" :description="$section['description'] ?? null">
                                @if (in_array($sectionKey, $noPreview, true))
                                    <p class="mb-5 rounded bg-gray-50 px-3 py-2 text-xs text-gray-500">Bagian ini tidak tampil di halaman; hanya dibaca mesin pencari.</p>
                                @endif

                                @unless (in_array($sectionKey, $noPreview, true))
                                    <x-admin.section-preview :url="route('admin.pages.preview', ['page' => $page, 'section' => $sectionKey])" :section="$sectionKey" />
                                @endunless

                                <div class="mb-5 flex items-center gap-3">
                                    <h3 class="text-sm font-semibold text-gray-900">Konten bagian ini</h3>
                                    <span class="h-px flex-1 bg-gray-200" aria-hidden="true"></span>
                                </div>

                                <div class="space-y-6">
                                    @foreach ($section['fields'] as $key => $field)
                                        <x-admin.content-field :key-name="$key" :field="$field" :content="$content" />
                                    @endforeach
                                </div>
                            </x-admin.card>

                            {{-- Pindah antar bagian --}}
                            <div class="mt-4 flex items-center justify-between gap-3 text-sm">
                                @if (! $loop->first)
                                    <button type="button" @click="select('{{ $sectionKeys[$loop->index - 1] }}')" class="inline-flex items-center gap-1 font-medium text-gray-600 transition hover:text-primary focus:outline-none focus-visible:text-primary" title="{{ $definition['sections'][$sectionKeys[$loop->index - 1]]['label'] }}">
                                        <x-ui.icon name="chevron-left" class="h-4 w-4" />
                                        Sebelumnya
                                    </button>
                                @else
                                    <span></span>
                                @endif
                                @if (! $loop->last)
                                    <button type="button" @click="select('{{ $sectionKeys[$loop->index + 1] }}')" class="inline-flex items-center gap-1 font-medium text-gray-600 transition hover:text-primary focus:outline-none focus-visible:text-primary" title="{{ $definition['sections'][$sectionKeys[$loop->index + 1]]['label'] }}">
                                        Berikutnya
                                        <x-ui.icon name="chevron-right" class="h-4 w-4" />
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>

        <x-admin.form-actions :cancel="route('admin.pages.index')" />
    </form>

    {{-- Setelan default halaman --}}
    <section class="mt-8 rounded-sm border border-gray-300 bg-white">
        <header class="border-b border-gray-300 bg-gray-50 px-4 py-3 sm:px-5">
            <h2 class="text-sm font-semibold text-gray-900">Setelan default</h2>
            <p class="mt-0.5 text-xs leading-5 text-gray-500">
                @if ($content->hasCustomDefaults())
                    Setelan default halaman ini ditetapkan oleh admin pada {{ $content->defaultsUpdatedAt()->locale('id')->translatedFormat('d M Y, H:i') }}.
                @else
                    Halaman ini memakai setelan default bawaan sistem.
                @endif
                Setelan default adalah acuan konten halaman ini: "Setel default" menjadikan konten tersimpan saat ini sebagai acuan baru, dan "Reset default" mengembalikan seluruh konten ke acuan tersebut.
            </p>
        </header>

        <div class="flex flex-wrap items-start gap-3 p-4 sm:p-5">
            <form
                method="POST"
                action="{{ route('admin.pages.default.set', $page) }}"
                data-confirm-title="Setel default?"
                data-confirm-message="Konten halaman {{ $definition['label'] }} yang sudah tersimpan akan dijadikan setelan default baru."
                data-confirm-caution="Setelan default yang lama akan diganti. Perubahan di form yang belum disimpan tidak ikut. Tampilan website tidak berubah."
                data-confirm-label="Lanjutkan"
                data-confirm-second-title="Yakin menyetel default baru?"
                data-confirm-second-message="Setelan default baru mencakup seluruh konten halaman {{ $definition['label'] }} di website publik (teks, judul, daftar, dan foto) dan menggantikan setelan default sebelumnya."
                data-confirm-second-label="Ya, setel default"
                data-confirm-second-tone="primary"
            >
                @csrf
                <x-ui.button variant="secondary" type="submit" size="sm" class="w-40">Setel default</x-ui.button>
            </form>

            <form
                method="POST"
                action="{{ route('admin.pages.reset', $page) }}"
                data-confirm-title="Reset default?"
                data-confirm-message="Seluruh konten halaman {{ $definition['label'] }} akan dikembalikan ke setelan default ({{ $content->hasCustomDefaults() ? 'yang Anda tetapkan lewat "Setel default"' : 'bawaan sistem' }})."
                data-confirm-caution="Semua perubahan yang sudah tersimpan di halaman ini akan hilang."
                data-confirm-label="Lanjutkan"
                data-confirm-second-title="Yakin mereset seluruh halaman?"
                data-confirm-second-message="Seluruh teks, judul, daftar, dan foto halaman {{ $definition['label'] }} di website publik akan langsung berubah ke setelan default. Tindakan ini tidak dapat dibatalkan."
                data-confirm-second-label="Ya, reset default"
            >
                @csrf
                @method('DELETE')
                <x-ui.button variant="secondary" type="submit" size="sm" class="border-red-300! text-red-700! hover:border-red-400! hover:bg-red-50! w-40">Reset default</x-ui.button>
            </form>

            @if ($content->hasCustomDefaults())
                <form
                    method="POST"
                    action="{{ route('admin.pages.default.clear', $page) }}"
                    data-confirm-title="Kembali ke default semula?"
                    data-confirm-message="Setelan default yang ditetapkan admin untuk halaman {{ $definition['label'] }} dihapus dan acuannya kembali ke default bawaan sistem. Tampilan website saat ini tidak berubah."
                    data-confirm-label="Lanjutkan"
                    data-confirm-second-title="Yakin menghapus default kustom?"
                    data-confirm-second-message="Ini mencakup seluruh konten halaman {{ $definition['label'] }}: setelah ini, &quot;Reset default&quot; akan memakai teks dan foto bawaan sistem, bukan lagi default yang Anda tetapkan."
                    data-confirm-second-label="Ya, hapus default kustom"
                >
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-1 py-2.5 text-sm font-medium text-gray-600 underline-offset-2 hover:text-primary hover:underline">Pakai default bawaan sistem</button>
                </form>
            @endif
        </div>
    </section>
@endsection
