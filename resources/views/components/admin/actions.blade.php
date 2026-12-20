{{-- Row buttons: view / edit links and a delete form that asks first. --}}
@props(['show' => null, 'edit' => null, 'delete' => null, 'confirm' => 'Delete this item? This cannot be undone.', 'label' => 'item'])

<div class="flex items-center justify-end gap-1">
    @if ($show)
        <a href="{{ $show }}" class="icon-btn" title="View" aria-label="View {{ $label }}"><x-icon name="eye" class="size-4" /></a>
    @endif
    @if ($edit)
        <a href="{{ $edit }}" class="icon-btn" title="Edit" aria-label="Edit {{ $label }}"><x-icon name="pencil" class="size-4" /></a>
    @endif
    @if ($delete)
        <form method="POST" action="{{ $delete }}" data-confirm="{{ $confirm }}">
            @csrf
            @method('DELETE')
            <button type="submit" class="icon-btn hover:bg-red-50 hover:text-red-600" title="Delete" aria-label="Delete {{ $label }}"><x-icon name="trash" class="size-4" /></button>
        </form>
    @endif
</div>
