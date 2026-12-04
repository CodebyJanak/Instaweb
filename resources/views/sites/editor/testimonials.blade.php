<div class="space-y-3" x-data="{ items: @js($c['items'] ?? []) }">
    <div><label class="label">Title</label><input class="input" name="content[title]" value="{{ $c['title'] ?? '' }}" maxlength="60"></div>
    <template x-for="(it, i) in items" :key="i">
        <div class="space-y-2 rounded-xl border border-slate-200 p-3">
            <textarea class="input" rows="3" placeholder="Review text" :name="`content[items][${i}][quote]`" x-model="it.quote"></textarea>
            <input class="input" placeholder="Author (optional)" :name="`content[items][${i}][author]`" x-model="it.author">
            <button type="button" class="text-xs text-rose-600" @click="items.splice(i, 1)">Remove</button>
        </div>
    </template>
    <button type="button" class="btn btn-ghost" @click="items.push({ quote: '', author: '' })">+ Add review</button>
</div>
