{{-- Small select for list filters, used inside <x-admin.search>. $options is [value => label]. --}}
@props(['name', 'label', 'options' => []])

<label class="sr-only" for="filter-{{ $name }}">{{ $label }}</label>
<select id="filter-{{ $name }}" name="{{ $name }}" onchange="this.form.requestSubmit()" class="input w-auto py-2 pr-8">
    <option value="">{{ $label }}</option>
    @foreach ($options as $value => $text)
        <option value="{{ $value }}" @selected((string) request($name) === (string) $value)>{{ $text }}</option>
    @endforeach
</select>
