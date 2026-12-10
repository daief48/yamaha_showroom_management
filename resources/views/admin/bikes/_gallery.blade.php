{{-- Gallery editor shared by bikes & products. Vars: $model (with images loaded), $deleteRoute (route name taking [$model, $imageId]) --}}
@php
    $existing = $model->exists ? $model->images->map(fn ($i) => ['id' => $i->id, 'url' => $i->url, 'path' => $i->path, 'cover' => $model->thumbnail === $i->path])->values() : collect();
@endphp
<div class="col-span-full space-y-5"
     x-data="{
        existing: @js($existing), cover: @js(optional($existing->firstWhere('cover', true))['id'] ?? null),
        previews: [], dt: new DataTransfer(), drag: false,
        add(list) { for (const f of list) { if (!f.type.startsWith('image/')) continue; this.dt.items.add(f); this.previews.push({ name: f.name, url: URL.createObjectURL(f) }); } this.$refs.files.files = this.dt.files; },
        removeNew(i) { this.dt.items.remove(i); this.previews.splice(i, 1); this.$refs.files.files = this.dt.files; },
        move(i, d) { const j = i + d; if (j < 0 || j >= this.existing.length) return; [this.existing[i], this.existing[j]] = [this.existing[j], this.existing[i]]; }
     }">
    <div>
        <x-label for="thumbnail">Thumbnail (cover image)</x-label>
        <input type="file" name="thumbnail" id="thumbnail" accept="image/jpeg,image/png,image/webp,image/gif" class="field file:mr-4 file:rounded-lg file:border-0 file:bg-brand-500 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
        <p class="mt-1.5 text-xs text-muted">JPG, PNG, WEBP or GIF, up to 4 MB.@if ($model->thumbnail) Current:  <a class="text-brand-400 underline" target="_blank" href="{{ $model->thumbnail_url }}">view</a>@endif</p>
        <x-error name="thumbnail" />
    </div>

    @if ($existing->isNotEmpty())
        <div>
            <x-label>Gallery — reorder, choose cover, or delete</x-label>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                <template x-for="(img, i) in existing" :key="img.id">
                    <div class="group relative overflow-hidden rounded-xl border border-white/10 bg-ink-800" :class="cover == img.id && 'ring-2 ring-brand-500'">
                        <input type="hidden" name="image_order[]" :value="img.id">
                        <img :src="img.url" alt="" class="aspect-[4/3] w-full object-cover">
                        <div class="flex items-center justify-between gap-1 p-2 text-xs">
                            <label class="flex cursor-pointer items-center gap-1.5"><input type="radio" name="cover_image_id" :value="img.id" x-model="cover" class="accent-red-600"> Cover</label>
                            <span class="flex items-center">
                                <button type="button" class="rounded p-1 text-muted hover:text-white" @click="move(i,-1)" aria-label="Move left"><i data-lucide="chevron-left" class="h-4 w-4"></i></button>
                                <button type="button" class="rounded p-1 text-muted hover:text-white" @click="move(i,1)" aria-label="Move right"><i data-lucide="chevron-right" class="h-4 w-4"></i></button>
                                <button type="submit" :form="'del-img-' + img.id" class="rounded p-1 text-muted hover:text-red-400" aria-label="Delete image" onclick="return confirm('Delete this image?')"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                            </span>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    @endif

    <div>
        <x-label for="images">Add gallery images</x-label>
        <div class="rounded-xl border-2 border-dashed border-white/15 p-6 text-center transition" :class="drag && 'border-brand-500 bg-brand-500/5'"
             @dragover.prevent="drag=true" @dragleave.prevent="drag=false" @drop.prevent="drag=false; add($event.dataTransfer.files)">
            <i data-lucide="upload-cloud" class="mx-auto mb-2 h-8 w-8 text-muted"></i>
            <p class="text-sm text-muted">Drag &amp; drop images here or <button type="button" class="font-semibold text-brand-400 hover:underline" @click="$refs.files.click()">browse</button></p>
            <input x-ref="files" type="file" name="images[]" id="images" multiple accept="image/jpeg,image/png,image/webp,image/gif" class="hidden" @change="const l=[...$refs.files.files]; dt=new DataTransfer(); previews=[]; add(l)">
        </div>
        <div class="mt-3 grid grid-cols-3 gap-3 sm:grid-cols-5" x-show="previews.length" x-cloak>
            <template x-for="(p, i) in previews" :key="p.url">
                <div class="relative overflow-hidden rounded-lg border border-white/10"><img :src="p.url" class="aspect-square w-full object-cover" alt="">
                    <button type="button" class="absolute right-1 top-1 rounded-full bg-black/70 p-1 text-white hover:bg-red-600" @click="removeNew(i)" aria-label="Remove"><i data-lucide="x" class="h-3.5 w-3.5"></i></button></div>
            </template>
        </div>
        <x-error name="images" />@foreach ($errors->get("images.*") as $m)<p class="form-error">{{ $m[0] }}</p>@endforeach
    </div>
</div>
