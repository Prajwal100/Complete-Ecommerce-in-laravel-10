{{--
    Delete button for an order. Mirrors HomeController@userOrderDelete: only
    orders that are not being processed, delivered or cancelled and are not
    paid can be deleted, so the button is only shown for those.
--}}
@if (! in_array($order->status, ['process', 'delivered', 'cancel'], true) && $order->payment_status !== 'paid')
    <form method="POST" action="{{ route('user.order.delete', $order->id) }}" x-data @submit="if (! confirm('Delete this order? This cannot be undone.')) $event.preventDefault()">
        @csrf
        @method('DELETE')
        <button type="submit" class="{{ $buttonClass ?? 'btn border border-red-200 bg-white text-red-700 hover:border-red-400 hover:bg-red-50' }}">
            <x-icon name="trash" class="size-4" />
            <span @class(['sr-only' => $iconOnly ?? false])>Delete<span class="sr-only"> order {{ $order->order_number }}</span></span>
        </button>
    </form>
@endif
