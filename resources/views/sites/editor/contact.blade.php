<div class="space-y-3">
    <div><label class="label">Title</label><input class="input" name="content[title]" value="{{ $c['title'] ?? '' }}" maxlength="60"></div>
    <div><label class="label">Phone numbers <span class="font-normal text-slate-400">(one per line)</span></label><textarea class="input" rows="2" name="content[phones]">{{ implode("\n", $c['phones'] ?? []) }}</textarea></div>
    <div><label class="label">Emails <span class="font-normal text-slate-400">(one per line)</span></label><textarea class="input" rows="2" name="content[emails]">{{ implode("\n", $c['emails'] ?? []) }}</textarea></div>
    <div><label class="label">WhatsApp</label><input class="input" name="content[whatsapp]" value="{{ $c['whatsapp'] ?? '' }}" placeholder="+91 98765 43210"></div>
    <div><label class="label">Address</label><textarea class="input" rows="2" name="content[address]">{{ $c['address'] ?? '' }}</textarea></div>
    <div><label class="label">Opening hours</label><textarea class="input" rows="3" name="content[hours]">{{ $c['hours'] ?? '' }}</textarea></div>
    <div><label class="label">Website</label><input class="input" name="content[website]" value="{{ $c['website'] ?? '' }}"></div>
    <div><label class="label">Social links <span class="font-normal text-slate-400">(one per line)</span></label><textarea class="input" rows="3" name="content[socials]">{{ implode("\n", $c['socials'] ?? []) }}</textarea></div>
</div>
