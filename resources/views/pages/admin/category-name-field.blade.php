@php
    $id = 'category-name-'.($category?->id ?? 'new');
    $submitted = $category ? (int) old('category_id') === $category->id : old('category_id') === null;
    $invalid = $submitted && $errors->has('name');
@endphp
<div class="field">
    <label for="{{ $id }}">Nama kategori</label>
    <input id="{{ $id }}" class="field-control" name="name" minlength="2" maxlength="100" placeholder="Misalnya Desain Grafis" required
        value="{{ $submitted && is_string(old('name')) ? old('name') : $category?->name }}"
        @if($invalid) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
    @if($invalid)
        <p id="{{ $id }}-error" class="field-error" role="alert">{{ $errors->first('name') }}</p>
    @endif
</div>
