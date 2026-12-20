<section class="border-t border-stone-200 bg-stone-50">
    <div class="container-shop grid gap-8 py-14 md:grid-cols-2 md:items-center">
        <div>
            <h2 class="section-title">Join our newsletter</h2>
            <p class="mt-2 text-stone-600">New arrivals, offers and stories from the shop, straight to your inbox.</p>
        </div>
        <form action="{{ route('subscribe') }}" method="post" class="flex flex-col gap-3 sm:flex-row">
            @csrf
            <label for="newsletter-email" class="sr-only">Email address</label>
            <input id="newsletter-email" name="email" type="email" required autocomplete="email" placeholder="you@example.com" class="input flex-1 rounded-full px-5 py-3">
            <button type="submit" class="btn-primary btn-lg">Subscribe</button>
        </form>
    </div>
</section>
