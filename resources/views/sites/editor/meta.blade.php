<div class="space-y-3">
    <div><label class="label">Page title <span class="font-normal text-slate-400">(shown in the browser tab and Google)</span></label><input class="input" name="content[title]" value="{{ $c['title'] ?? '' }}" maxlength="70"></div>
    <div><label class="label">Description <span class="font-normal text-slate-400">(up to 160 characters)</span></label><textarea class="input" rows="2" name="content[description]" maxlength="160">{{ $c['description'] ?? '' }}</textarea></div>
</div>
