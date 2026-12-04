<div class="space-y-3">
    <div><label class="label">Headline</label><input class="input" name="content[headline]" value="{{ $c['headline'] ?? '' }}" maxlength="120"></div>
    <div><label class="label">Subheadline</label><input class="input" name="content[subheadline]" value="{{ $c['subheadline'] ?? '' }}" maxlength="220"></div>
    <div><label class="label">Button text</label><input class="input" name="content[cta_label]" value="{{ $c['cta_label'] ?? '' }}" maxlength="30"></div>
</div>
