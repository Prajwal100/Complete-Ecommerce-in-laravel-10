{{-- Whether a review or comment is shown on the site. Pass $status (active or inactive). --}}
@if ($status === 'active')
    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold whitespace-nowrap text-emerald-800">Published</span>
@else
    <span class="inline-flex items-center rounded-full bg-stone-100 px-2.5 py-1 text-xs font-semibold whitespace-nowrap text-stone-600">Hidden</span>
@endif
