@foreach (\App\Models\ReferenceItem::paymentMethods($current ?? null) as $value => $label)
    <option value="{{ $value }}" @selected(old($field, $selected ?? null) === $value)>{{ $label }}</option>
@endforeach
