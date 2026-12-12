<div
    x-data="{
        model: @js($model),
        isMultiple: @js((bool) $multiple),
        isDragging: false,
        items: [],
        nextSlot: 0,
        seq: 0,

        destroy() {
            this.items.forEach((item) => {
                if (item.previewUrl) URL.revokeObjectURL(item.previewUrl);
            });
        },

        hasLivewire() {
            return Boolean(this.model && typeof this.$wire !== 'undefined');
        },

        handleDrop(event) {
            this.isDragging = false;
            if (event.dataTransfer?.files?.length) {
                this.addFiles(event.dataTransfer.files);
            }
        },

        handleFileChange(event) {
            if (event.target?.files?.length) {
                this.addFiles(event.target.files);
            }
        },

        addFiles(fileList) {
            const incoming = Array.from(fileList || []);
            if (incoming.length === 0) return;

            const useLivewire = this.hasLivewire();
            let toAdd = incoming;

            if (!this.isMultiple) {
                this.clearAll(false);
                toAdd = incoming.slice(0, 1);
            } else {
                toAdd = incoming.filter((f) => !this.items.some(
                    (existing) => !existing.cancelled
                        && existing.name === f.name
                        && existing.size === f.size
                        && existing.lastModified === f.lastModified
                ));
            }

            const newItems = toAdd.map((file) => ({
                id: ++this.seq,
                file,
                name: file.name,
                size: file.size,
                lastModified: file.lastModified,
                ext: this.getExt(file.name),
                category: this.getCategory(file),
                previewUrl: file.type && file.type.startsWith('image/') ? URL.createObjectURL(file) : null,
                progress: useLivewire ? 0 : 100,
                status: useLivewire ? 'uploading' : 'ready',
                error: null,
                tmpName: null,
                startedAt: Date.now(),
                speedText: '',
                cancelled: false,
            }));

            this.items.push(...newItems);

            if (useLivewire) {
                newItems.forEach((item) => this.uploadItem(item));
                if (this.$refs.file) {
                    this.$refs.file.value = '';
                }
            } else {
                this.syncNativeInput();
            }
        },

        uploadItem(item) {
            const target = this.isMultiple ? `${this.model}.${this.nextSlot++}` : this.model;
            item.startedAt = Date.now();

            this.$wire.upload(
                target,
                item.file,
                (uploadedFilename) => {
                    if (item.cancelled) {
                        if (uploadedFilename) {
                            this.$wire.removeUpload(this.model, uploadedFilename);
                        }
                        return;
                    }
                    item.progress = 100;
                    item.status = 'done';
                    item.tmpName = uploadedFilename || null;
                    item.speedText = '';
                },
                () => {
                    if (item.cancelled) return;
                    item.status = 'error';
                    item.error = '{{ __('Upload failed') }}';
                    item.speedText = '';
                },
                (event) => {
                    if (item.cancelled) return;
                    const pct = Math.min(100, Math.max(0, Math.round(Number(event?.detail?.progress ?? 0))));
                    item.progress = pct;

                    const elapsed = (Date.now() - item.startedAt) / 1000;
                    if (elapsed > 0.25 && pct > 0 && pct < 100 && item.size > 0) {
                        const bytesPerSec = (item.size * (pct / 100)) / elapsed;
                        item.speedText = this.formatBytes(bytesPerSec) + '/s';
                    }
                }
            );
        },

        removeItem(id) {
            const index = this.items.findIndex((i) => i.id === id);
            if (index === -1) return;

            const item = this.items[index];
            item.cancelled = true;

            if (item.previewUrl) {
                URL.revokeObjectURL(item.previewUrl);
            }

            if (this.hasLivewire() && item.tmpName) {
                this.$wire.removeUpload(this.model, item.tmpName);
            }

            this.items.splice(index, 1);

            if (!this.hasLivewire()) {
                this.syncNativeInput();
            }
        },

        clearAll(sync = true) {
            const useLivewire = this.hasLivewire();

            this.items.forEach((item) => {
                item.cancelled = true;
                if (item.previewUrl) {
                    URL.revokeObjectURL(item.previewUrl);
                }
                if (sync && useLivewire && item.tmpName) {
                    this.$wire.removeUpload(this.model, item.tmpName);
                }
            });

            this.items = [];
            this.nextSlot = 0;

            if (sync && !useLivewire) {
                this.syncNativeInput();
            }
        },

        syncNativeInput() {
            if (!this.$refs.file || typeof DataTransfer === 'undefined') return;
            const dt = new DataTransfer();
            this.items.forEach((item) => {
                if (item.file) dt.items.add(item.file);
            });
            this.$refs.file.files = dt.files;
        },

        getExt(name) {
            const parts = String(name || '').split('.');
            if (parts.length < 2) return 'FILE';
            return parts.pop().slice(0, 5).toUpperCase();
        },

        getCategory(file) {
            const type = (file.type || '').toLowerCase();
            const ext = this.getExt(file.name).toLowerCase();
            if (type.startsWith('image/')) return 'image';
            if (type === 'application/pdf' || ext === 'pdf') return 'pdf';
            if (['doc', 'docx', 'odt', 'rtf', 'txt'].includes(ext)) return 'doc';
            if (['xls', 'xlsx', 'csv', 'ods'].includes(ext)) return 'sheet';
            if (type.startsWith('video/') || ['mp4', 'mov', 'avi', 'webm', 'mkv'].includes(ext)) return 'video';
            if (type.startsWith('audio/') || ['mp3', 'wav', 'ogg', 'flac', 'm4a'].includes(ext)) return 'audio';
            if (['zip', 'rar', '7z', 'tar', 'gz'].includes(ext)) return 'archive';
            if (['js', 'ts', 'php', 'py', 'html', 'css', 'json', 'xml', 'md'].includes(ext)) return 'code';
            return 'file';
        },

        formatBytes(bytes) {
            if (!bytes || bytes <= 0) return '0 B';
            const units = ['B', 'KB', 'MB', 'GB'];
            const i = Math.min(units.length - 1, Math.floor(Math.log(bytes) / Math.log(1024)));
            const val = bytes / Math.pow(1024, i);
            return `${i === 0 ? Math.round(val) : val.toFixed(val >= 10 ? 1 : 2)} ${units[i]}`;
        },

        summaryText() {
            const total = this.items.length;
            if (total === 0) return '';
            const uploading = this.items.filter((i) => i.status === 'uploading').length;
            const done = this.items.filter((i) => i.status === 'done' || i.status === 'ready').length;
            const errors = this.items.filter((i) => i.status === 'error').length;

            if (uploading > 0) {
                const avg = Math.round(this.items.reduce((acc, i) => acc + i.progress, 0) / total);
                return `${done}/${total} uploaded · ${avg}%`;
            }
            if (errors > 0) {
                return `${done} uploaded · ${errors} failed`;
            }
            return total === 1 ? '1 file ready' : `${total} files ready`;
        }
    }"
    class="w-full"
>
    {{-- Label for button & default input modes --}}
    @if(!$dropzone && $label)
        @include('x-form::_label', [
            'for' => $uuid,
            'label' => $label,
            'icon' => null,
            'required' => $required,
            'tooltip' => $tooltip,
            'popover' => null,
        ])
    @endif

    {{-- Mode 1: Dropzone --}}
    @if($dropzone)
        <label
            for="{{ $uuid }}"
            x-on:dragover.prevent="isDragging = true"
            x-on:dragleave.prevent="isDragging = false"
            x-on:drop.prevent="handleDrop"
            :class="{ '{{ config('x-form.upload.dropzone.dragging') }}': isDragging }"
            class="{{ config('x-form.upload.dropzone.button') }}"
        >
            <div class="flex flex-col items-center justify-center gap-2 max-w-md">
                <div class="p-2.5 rounded-full bg-black/5 dark:bg-white/10 transition-transform duration-200" :class="{ 'scale-110': isDragging }">
                    {!! config('x-form.upload.dropzone.icon') !!}
                </div>

                @if($label)
                    <p class="{{ config('x-form.upload.dropzone.title') }}">
                        {!! $label !!}
                        @if($required)
                            <span class="{{ config('x-form.required', 'text-red-500') }}" aria-hidden="true">*</span>
                        @endif
                    </p>
                @endif

                <p class="{{ config('x-form.upload.dropzone.subtitle') }}">
                    {{ $multiple ? __('Drop files here or click to browse') : __('Drop a file here or click to browse') }}
                </p>

                @if($help)
                    <p class="text-xs text-black/45 dark:text-white/45">{{ $help }}</p>
                @endif
            </div>
        </label>
    {{-- Mode 2: Custom Button Trigger --}}
    @elseif($button)
        <div class="flex flex-wrap items-center gap-3">
            <button
                type="button"
                {{ $attributes->only(['class', 'disabled'])->merge(['class' => config('x-form.upload.trigger')]) }}
                x-on:click="$refs.file.click()"
                aria-label="{{ __('Choose File') }}"
            >
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4 opacity-75" aria-hidden="true">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="17 8 12 3 7 8"/>
                    <line x1="12" x2="12" y1="3" y2="15"/>
                </svg>
                <span>{{ $button }}</span>
            </button>

            @if($help)
                <span class="text-xs text-black/50 dark:text-white/50">{{ $help }}</span>
            @endif
        </div>
    {{-- Mode 3: Custom Slot --}}
    @elseif($slot->isNotEmpty())
        {{ $slot }}
    @endif

    {{-- Underlying File Input --}}
    <input
        x-ref="file"
        x-on:change="handleFileChange($event)"
        type="file"
        {{
            $component->cleanAttributes($attributes)
                ->class([
                    config('x-form.upload.button') => !$dropzone && !$button,
                    'hidden' => $dropzone || $button,
                ])
                ->merge([
                    'id' => $uuid,
                    'name' => $name,
                    'wire:key' => $uuid,
                ])
        }}
        @if($tooltip && !$label)
            x-tooltip="{{ $tooltip }}"
        @endif
        {{ $multiple }}
    />

    @if(!$dropzone && !$button && $help)
        <p class="mt-1 text-xs text-black/50 dark:text-white/50">{{ $help }}</p>
    @endif

    {{-- Uploaded / Uploading File Cards --}}
    <div wire:ignore>
        <template x-if="items.length > 0">
            <div class="mt-3" aria-live="polite">
            <div class="flex items-center justify-between gap-2 text-xs text-black/60 dark:text-white/60 mb-1">
                <span class="font-medium" x-text="summaryText()"></span>
                <template x-if="isMultiple && items.length > 1">
                    <button
                        type="button"
                        x-on:click.prevent="clearAll(true)"
                        class="hover:text-red-600 dark:hover:text-red-400 transition cursor-pointer font-medium"
                    >
                        {{ __('Clear all') }}
                    </button>
                </template>
            </div>

            <div
                class="{{ config('x-form.upload.grid') }}"
                :class="isMultiple ? 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3' : 'grid-cols-1'"
            >
                <template x-for="item in items" :key="item.id">
                    <div
                        class="{{ config('x-form.upload.card') }}"
                        :class="{
                            'border-red-500/60! dark:border-red-400/60! bg-red-500/[0.03]': item.status === 'error',
                        }"
                    >
                        {{-- Card Top Row: Preview / Icon + Name / Size + Remove --}}
                        <div class="flex items-start gap-3 min-w-0">
                            <div class="{{ config('x-form.upload.thumb') }}">
                                <template x-if="item.previewUrl">
                                    <img
                                        :src="item.previewUrl"
                                        :alt="item.name"
                                        class="size-full object-cover"
                                    />
                                </template>

                                <template x-if="!item.previewUrl">
                                    <div
                                        class="size-full flex flex-col items-center justify-center text-[10px] font-bold tracking-tight select-none"
                                        :class="{
                                            'bg-red-500/12 text-red-600 dark:text-red-400': item.category === 'pdf',
                                            'bg-blue-500/12 text-blue-600 dark:text-blue-400': item.category === 'doc' || item.category === 'code',
                                            'bg-emerald-500/12 text-emerald-600 dark:text-emerald-400': item.category === 'sheet',
                                            'bg-purple-500/12 text-purple-600 dark:text-purple-400': item.category === 'video' || item.category === 'audio',
                                            'bg-amber-500/12 text-amber-600 dark:text-amber-400': item.category === 'archive',
                                            'text-black/60 dark:text-white/65': item.category === 'file',
                                        }"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="size-4 mb-0.5" aria-hidden="true">
                                            <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/>
                                            <path d="M14 2v4a2 2 0 0 0 2 2h4"/>
                                        </svg>
                                        <span x-text="item.ext"></span>
                                    </div>
                                </template>
                            </div>

                            <div class="min-w-0 flex-1">
                                <p
                                    class="text-sm font-medium truncate text-black/85 dark:text-white/90"
                                    :title="item.name"
                                    x-text="item.name"
                                ></p>
                                <div class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-black/55 dark:text-white/55">
                                    <span x-text="formatBytes(item.size)"></span>
                                    <template x-if="item.speedText && item.status === 'uploading'">
                                        <span class="text-blue-600 dark:text-blue-400" x-text="item.speedText"></span>
                                    </template>
                                </div>
                            </div>

                            <button
                                type="button"
                                x-on:click.prevent="removeItem(item.id)"
                                class="{{ config('x-form.upload.remove') }}"
                                :aria-label="'Remove ' + item.name"
                                :title="item.status === 'uploading' ? '{{ __('Cancel upload') }}' : '{{ __('Remove file') }}'"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true">
                                    <path d="M18 6 6 18"/>
                                    <path d="m6 6 12 12"/>
                                </svg>
                            </button>
                        </div>

                        {{-- Card Bottom Row: Progress Bar & Percentage / Status --}}
                        <div class="space-y-1">
                            <div
                                class="{{ config('x-form.upload.progress_track') }}"
                                role="progressbar"
                                :aria-valuenow="item.progress"
                                aria-valuemin="0"
                                aria-valuemax="100"
                            >
                                <div
                                    class="{{ config('x-form.upload.progress_bar') }}"
                                    :class="{
                                        'bg-blue-600 dark:bg-blue-400': item.status === 'uploading',
                                        'bg-emerald-600 dark:bg-emerald-400': item.status === 'done' || item.status === 'ready',
                                        'bg-red-600 dark:bg-red-400': item.status === 'error',
                                    }"
                                    :style="'width: ' + item.progress + '%'"
                                ></div>
                            </div>

                            <div class="flex items-center justify-between text-xs">
                                <span
                                    class="inline-flex items-center gap-1.5 font-medium"
                                    :class="{
                                        'text-blue-600 dark:text-blue-400': item.status === 'uploading',
                                        'text-emerald-600 dark:text-emerald-400': item.status === 'done' || item.status === 'ready',
                                        'text-red-600 dark:text-red-400': item.status === 'error',
                                    }"
                                >
                                    <template x-if="item.status === 'uploading'">
                                        <span class="size-1.5 rounded-full bg-current animate-pulse"></span>
                                    </template>
                                    <template x-if="item.status === 'done' || item.status === 'ready'">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="size-3.5" aria-hidden="true">
                                            <path d="M20 6 9 17l-5-5"/>
                                        </svg>
                                    </template>
                                    <template x-if="item.status === 'error'">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-3.5" aria-hidden="true">
                                            <circle cx="12" cy="12" r="10"/>
                                            <line x1="12" x2="12" y1="8" y2="12"/>
                                            <line x1="12" x2="12.01" y1="16" y2="16"/>
                                        </svg>
                                    </template>

                                    <span x-text="item.status === 'uploading'
                                        ? '{{ __('Uploading') }}'
                                        : (item.status === 'done'
                                            ? '{{ __('Uploaded') }}'
                                            : (item.status === 'ready' ? '{{ __('Ready') }}' : (item.error || '{{ __('Failed') }}')))"></span>
                                </span>

                                <span
                                    class="tabular-nums font-semibold text-black/70 dark:text-white/75"
                                    x-text="item.progress + '%'"
                                ></span>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </template>
    </div>

    @error($rule)
        <div class="{{ config('x-form.error') }}">{!! $message !!}</div>
    @enderror
</div>
