<div class="space-y-3">
    <div><label class="label">Title</label><input class="input" name="content[title]" value="{{ $c['title'] ?? '' }}" maxlength="60"></div>
    <div><label class="label">Text</label><textarea class="input" rows="6" name="content[body]">{{ $c['body'] ?? '' }}</textarea></div>
</div>
