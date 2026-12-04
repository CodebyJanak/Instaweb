<div class="space-y-3" x-data="{ items: @js($c['items'] ?? []) }">
    <div><label class="label">Title</label><input class="input" name="content[title]" value="{{ $c['title'] ?? '' }}" maxlength="60"></div>
    <template x-for="(it, i) in items" :key="i">
        <div class="space-y-2 rounded-xl border border-slate-200 p-3">
            <input class="input" placeholder="Item" :name="`content[items][${i}][name]`" x-model="it.name">
            <input class="input" placeholder="Price, exactly as you want it shown" :name="`content[items][${i}][price]`" x-model="it.price">
            <button type="button" class="text-xs text-rose-600" @click="items.splice(i, 1)">Remove</button>
        </div>
    </template>
    <button type="button" class="btn btn-ghost" @click="items.push({ name: '', price: '' })">+ Add item</button>
</div>
