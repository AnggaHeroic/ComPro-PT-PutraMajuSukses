@csrf

        <div class="max-w-3xl space-y-6">
            <x-admin.card title="Informasi aktivitas" description="Kategori induk dan nama aktivitas usaha.">
                <div class="space-y-5">
                    <x-ui.select label="Kategori" id="service_category_id" name="service_category_id" required class="w-full">
                            <option value="">— Pilih kategori —</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((int) old('service_category_id', $activity->service_category_id) === $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </x-ui.select>

                    <x-ui.input label="Nama aktivitas" id="name" name="name" type="text" :value="old('name', $activity->name)" required maxlength="255" />

                    <x-admin.url-field
                        prefix="/layanan-jasa/…/"
                        :value="$activity->slug"
                        :exists="$activity->exists"
                        :published="$activity->is_published"
                    />
                </div>
            </x-admin.card>

            <x-admin.card title="Deskripsi" description="Teks singkat tampil di kartu kategori, teks detail tampil di halaman aktivitas.">
                <div class="space-y-5">
                    <x-ui.textarea label="Deskripsi singkat (kartu di halaman kategori)" id="short_description" name="short_description" rows="2" maxlength="500">{{ old('short_description', $activity->short_description) }}</x-ui.textarea>

                    <x-ui.textarea label="Deskripsi detail (halaman detail aktivitas)" id="description" name="description" rows="6" maxlength="10000">{{ old('description', $activity->description) }}</x-ui.textarea>
                </div>
            </x-admin.card>

            <x-admin.card title="Gambar utama" description="Foto dokumentasi tambahan dikelola di menu Galeri.">
                <x-ui.file-upload label="Gambar utama" :current="$activity->image_url" />
            </x-admin.card>

            <x-admin.card title="Penayangan" description="Atur status tampil di website.">
                <div class="space-y-5">
                    <x-admin.status-field :selected="old('status', $activity->exists ? ($activity->is_published ? 'published' : 'draft') : 'published')" />

                    <p class="text-xs text-gray-500">Urutan tampil diatur lewat tombol "Atur urutan" di halaman daftar.</p>
                </div>
            </x-admin.card>
        </div>

        <x-admin.form-actions :cancel="route('admin.activities.index', array_filter(['category' => $activity->service_category_id]))" />
