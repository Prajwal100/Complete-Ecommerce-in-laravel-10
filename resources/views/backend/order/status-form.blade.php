{{--
    Order status form, used on the order page and the edit page. Statuses only move forward:
    new → processing → delivered, or cancelled. Delivered and cancelled orders are final.
--}}
@php
    $statusOptions = ['new' => 'New', 'process' => 'Processing', 'delivered' => 'Delivered', 'cancel' => 'Cancelled'];
    $disabled = match ($order->status) {
        'process' => ['new'],
        'delivered' => ['new', 'process', 'cancel'],
        'cancel' => ['new', 'process', 'delivered'],
        default => [],
    };
@endphp

<form method="POST" action="{{ route('order.update', $order->id) }}" class="grid gap-4">
    @csrf
    @method('PATCH')
    <x-admin.field name="status" label="Order status" hint="Marking an order delivered takes its items out of stock.">
        <select id="status" name="status" required aria-describedby="status-hint" class="input" @error('status') aria-invalid="true" @enderror>
            @foreach ($statusOptions as $value => $text)
                <option value="{{ $value }}" @selected(old('status', $order->status) === $value) @disabled(in_array($value, $disabled, true))>{{ $text }}</option>
            @endforeach
        </select>
    </x-admin.field>
    <div class="flex justify-end">
        <button type="submit" class="btn-primary rounded-lg"><x-icon name="check" class="size-4" /> Update status</button>
    </div>
</form>
