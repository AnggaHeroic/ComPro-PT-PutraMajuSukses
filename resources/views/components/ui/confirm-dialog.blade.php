{{-- Dialog konfirmasi global; dikendalikan oleh Alpine.store('confirm') di resources/js/confirm.js. --}}
<div
    x-data
    x-show="$store.confirm.open"
    x-cloak
    x-effect="$store.confirm.open && $nextTick(() => ($store.confirm.hideCancel ? $refs.confirm : $refs.cancel).focus())"
    @keydown.escape.window="$store.confirm.open && $store.confirm.answer(false)"
    class="fixed inset-0 z-[100] flex items-center justify-center p-4"
    role="alertdialog"
    aria-modal="true"
    aria-labelledby="confirm-title"
    aria-describedby="confirm-message"
>
    <div
        x-show="$store.confirm.open"
        x-transition.opacity
        @click="$store.confirm.answer(false)"
        class="absolute inset-0 bg-black/60"
        aria-hidden="true"
    ></div>

    <div
        x-show="$store.confirm.open"
        x-transition:enter="transition duration-150 ease-out"
        x-transition:enter-start="translate-y-2 opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100"
        class="relative w-full max-w-md rounded border border-gray-200 bg-white shadow-xl"
    >
        <button
            type="button"
            x-show="$store.confirm.hideCancel"
            @click="$store.confirm.answer(false)"
            aria-label="Tutup"
            class="absolute right-3 top-3 rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
        >
            <x-ui.icon name="close" class="h-5 w-5" aria-hidden="true" />
        </button>

        <div class="flex gap-4 p-6">
            <span
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full"
                :class="$store.confirm.tone === 'danger' ? 'bg-red-100 text-primary' : 'bg-gray-100 text-secondary-dark'"
                aria-hidden="true"
            >
                <x-ui.icon name="warning" class="h-5 w-5" x-show="$store.confirm.tone === 'danger'" />
                <x-ui.icon name="info" class="h-5 w-5" x-show="$store.confirm.tone !== 'danger'" />
            </span>

            <div class="min-w-0">
                <p x-show="$store.confirm.step" x-cloak class="mb-0.5 text-[11px] font-semibold uppercase tracking-wide text-gray-500" x-text="$store.confirm.step"></p>
                <h2 id="confirm-title" class="text-base font-semibold text-gray-900" x-text="$store.confirm.title"></h2>
                <p id="confirm-message" class="mt-1.5 text-sm leading-6 text-gray-600" x-text="$store.confirm.message"></p>

                <div x-show="$store.confirm.caution" x-cloak class="mt-3 flex gap-2.5 rounded-sm border border-amber-300 bg-amber-50 px-3 py-2.5 text-sm leading-5 text-amber-900" role="note">
                    <x-ui.icon name="warning" class="mt-0.5 h-4 w-4 shrink-0 text-amber-600" stroke-width="2" />
                    <p><strong class="font-semibold">Perhatian:</strong> <span x-text="$store.confirm.caution"></span></p>
                </div>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-2 border-t border-gray-200 bg-gray-50 px-6 py-3 sm:flex-row sm:justify-end">
            <button
                type="button"
                x-ref="cancel"
                x-show="! $store.confirm.hideCancel"
                @click="$store.confirm.answer(false)"
                class="rounded border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
            >Batal</button>
            <button
                type="button"
                x-show="$store.confirm.secondaryLabel"
                @click="$store.confirm.answer('secondary')"
                class="rounded border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                x-text="$store.confirm.secondaryLabel"
            ></button>
            <button
                type="button"
                x-ref="confirm"
                @click="$store.confirm.answer(true)"
                class="rounded bg-primary px-4 py-2 text-sm font-semibold text-white ring-1 ring-inset ring-black/10 hover:bg-primary-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                x-text="$store.confirm.label"
            ></button>
        </div>
    </div>
</div>
