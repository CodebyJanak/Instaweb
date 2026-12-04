<div class="space-y-3" x-data="{ items: @js($c['items'] ?? []) }">
    <div><label class="label">Title</label><input class="input" name="content[title]" value="{{ $c['title'] ?? '' }}" maxlength="60"></div>
    <template x-for="(it, i) in items" :key="i">
        <div class="space-y-2 rounded-xl border border-slate-200 p-3">
            <input class="input" placeholder="Service name" :name="`content[items][${i}][name]`" x-model="it.name">
            <textarea class="input" rows="2" placeholder="Description (optional)" :name="`content[items][${i}][description]`" x-model="it.description"></textarea>
            <button type="button" class="text-xs text-rose-600" @click="items.splice(i, 1)">Remove</button>
        </div>
    </template>
    <button type="button" class="btn btn-ghost" @click="items.push({ name: '', description: '' })">+ Add service</button>
</div>
