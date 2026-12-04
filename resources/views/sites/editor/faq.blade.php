<div class="space-y-3" x-data="{ items: @js($c['items'] ?? []) }">
    <div><label class="label">Title</label><input class="input" name="content[title]" value="{{ $c['title'] ?? '' }}" maxlength="60"></div>
    <template x-for="(it, i) in items" :key="i">
        <div class="space-y-2 rounded-xl border border-slate-200 p-3">
            <input class="input" placeholder="Question" :name="`content[items][${i}][question]`" x-model="it.question">
            <textarea class="input" rows="2" placeholder="Answer" :name="`content[items][${i}][answer]`" x-model="it.answer"></textarea>
            <button type="button" class="text-xs text-rose-600" @click="items.splice(i, 1)">Remove</button>
        </div>
    </template>
    <button type="button" class="btn btn-ghost" @click="items.push({ question: '', answer: '' })">+ Add question</button>
</div>
