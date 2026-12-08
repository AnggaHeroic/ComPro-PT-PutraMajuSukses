{{-- Props: keyName, field (definisi dari config/page_contents.php), content (PageContentSet). Satu isian di editor halaman. --}}
@props(['keyName', 'field', 'content'])

@php
    $key = $keyName;
    $type = $field['type'] ?? 'text';
    $isText = in_array($type, ['text', 'textarea', 'title'], true);
    $max = $field['max'] ?? 200;
    $optional = $field['optional'] ?? false;
    $value = old('content.'.$key, $isText ? $content($key) : null);
    $messages = array_unique(array_merge(
        $errors->get('content.'.$key),
        $errors->get('image_'.$key),
        \Illuminate\Support\Arr::flatten($errors->get('content.'.$key.'.*')),
    ));
@endphp

@if ($isText)
    <div x-data="{ n: {{ mb_strlen((string) $value) }} }" @input="n = $event.target.value.length">
        {{-- Label + penghitung karakter --}}
        <div class="mb-1.5 flex items-baseline justify-between gap-3">
            <label for="content_{{ $key }}" class="block text-sm font-medium text-gray-700">
                {{ $field['label'] }}
                @unless ($optional)<span class="text-primary" title="Wajib diisi" aria-hidden="true">*</span>@endunless
            </label>
            <span class="text-xs tabular-nums text-gray-400" :class="n > {{ (int) ($max * 0.9) }} && 'font-semibold text-amber-600'" x-text="n + '/{{ $max }}'"></span>
        </div>

        @if ($type === 'title')
            <x-admin.title-editor :id="'content_'.$key" :name="'content['.$key.']'" :value="$value" :max="$max" />
        @elseif ($type === 'textarea')
            <x-ui.textarea :id="'content_'.$key" :name="'content['.$key.']'" rows="4" :maxlength="$max" :required="! $optional">{{ $value }}</x-ui.textarea>
        @else
            <x-ui.input :id="'content_'.$key" :name="'content['.$key.']'" type="text" :value="$value" :maxlength="$max" :required="! $optional" />
        @endif

        @if (! empty($field['hint']))
            <p class="mt-1.5 flex gap-1.5 text-xs leading-5 text-gray-500">
                <x-ui.icon name="info" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-gray-400" />
                <span>{{ $field['hint'] }}</span>
            </p>
        @endif
        <x-ui.error :messages="$messages" class="mt-2" />
    </div>
@elseif ($type === 'image')
    <div>
        @php($custom = $content->customImagePath($key))
        <x-ui.file-upload
            :name="'image_'.$key"
            :remove-name="'remove_image_'.$key"
            :label="$field['label']"
            :current="$content->image($key)"
            :removable="$custom !== null"
            :fallback="$custom !== null ? $content->defaultImage($key) : null"
            remove-label="Kembalikan gambar bawaan"
            :hint="$field['hint'] ?? null"
        />
    </div>
@else
    <div>
        <p class="mb-1.5 text-sm font-medium text-gray-700">{{ $field['label'] }}</p>

        @if ($type === 'list')
            <x-admin.list-field
                :name="'content['.$key.'][]'"
                :items="old('content.'.$key, $content->list($key))"
                :item-label="$field['item_label'] ?? 'Butir'"
                :max="$max"
                :max-items="$field['max_items'] ?? 10"
                :min-items="$field['min_items'] ?? 1"
            />
        @elseif ($type === 'cards')
            <x-admin.card-list
                :name="'content['.$key.']'"
                :items="old('content.'.$key, $content->cards($key))"
                :item-label="$field['item_label'] ?? 'Butir'"
                :max-title="$field['max_title'] ?? 60"
                :max-text="$field['max_text'] ?? 300"
                :single-line="$field['single_line'] ?? false"
                :title-placeholder="$field['title_placeholder'] ?? 'Judul'"
                :text-placeholder="$field['text_placeholder'] ?? 'Uraian'"
                :max-items="$field['max_items'] ?? 10"
                :min-items="$field['min_items'] ?? 1"
            />
        @endif

        @if (! empty($field['hint']))
            <p class="mt-1.5 text-xs leading-5 text-gray-500">{{ $field['hint'] }}</p>
        @endif
        <x-ui.error :messages="$messages" class="mt-2" />
    </div>
@endif
