<div class="space-y-3">
    <div><label class="label">Title</label><input class="input" name="content[title]" value="{{ $c['title'] ?? '' }}" maxlength="60"></div>
    <p class="text-xs text-slate-500">Untick a photo to remove it from the site. Photos can't be added here; upload them when you create a site.</p>
    <div class="grid grid-cols-3 gap-2">
        @foreach ($c['images'] ?? [] as $img)
            <label class="relative block cursor-pointer">
                <img src="{{ route('sites.media', [$site, $img['source_id']]) }}" alt="" class="aspect-square w-full rounded-lg object-cover">
                <input type="checkbox" name="content[images][]" value="{{ $img['source_id'] }}" checked class="absolute left-1.5 top-1.5 h-4 w-4">
            </label>
        @endforeach
    </div>
</div>
