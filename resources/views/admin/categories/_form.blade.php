@csrf

        <div class="max-w-3xl space-y-6">
            <x-admin.card title="Informasi kategori" description="Nama dan deskripsi tampil di halaman Layanan & Jasa.">
                <div class="space-y-5">
                    <x-ui.input label="Nama kategori" id="name" name="name" type="text" :value="old('name', $category->name)" required maxlength="120" autofocus />

                    <x-admin.url-field
                        prefix="/layanan-jasa/"
                        :value="$category->slug"
                        :exists="$category->exists"
                        :published="$category->is_published"
                    />

                    <x-ui.textarea label="Deskripsi" id="description" name="description" rows="4" maxlength="2000">{{ old('description', $category->description) }}</x-ui.textarea>
                </div>
            </x-admin.card>

            <x-admin.card title="Gambar" description="Gambar sampul kategori. Otomatis dikonversi ke WebP.">
                <x-ui.file-upload label="Gambar kategori" :current="$category->image_url" />
            </x-admin.card>

            <x-admin.card title="Ikon kartu di beranda" description="Pilih ikon dari daftar, atau unggah ikon sendiri. Ikon unggahan diutamakan bila ada.">
                <div class="space-y-6">
                    <x-admin.icon-picker
                        name="icon"
                        :selected="old('icon', $category->exists ? $category->resolved_icon : \App\Helpers\CategoryIconHelper::DEFAULT)"
                        :options="\App\Helpers\CategoryIconHelper::options()"
                    />

                    <x-ui.file-upload
                        name="icon_image"
                        remove-name="remove_icon_image"
                        label="Ikon kustom (opsional)"
                        remove-label="Hapus ikon kustom"
                        :current="$category->icon_image_url"
                        :contain="true"
                        hint="PNG atau WebP transparan, disarankan persegi (mis. 256×256 px). SVG tidak diterima demi keamanan."
                    />
                </div>
            </x-admin.card>

            <x-admin.card title="Penayangan" description="Atur status tampil di website.">
                <div class="space-y-5">
                    <x-admin.status-field :selected="old('status', $category->exists ? ($category->is_published ? 'published' : 'draft') : 'published')" />

                    <p class="text-xs text-gray-500">Urutan tampil diatur lewat tombol "Atur urutan" di halaman daftar.</p>
                </div>
            </x-admin.card>
        </div>

        <x-admin.form-actions :cancel="route('admin.categories.index')" />
