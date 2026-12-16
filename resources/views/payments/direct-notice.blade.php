<div class="my-4 rounded-xl border border-indigo-500/30 bg-indigo-500/10 p-4">
    <h3 class="font-semibold">Contact them and agree the details</h3>
    <p class="mt-2 text-sm">Agree the price and delivery with the provider, then pay them directly. SwiftKudi doesn't take a cut. Check reviews, and never pay everything up front to someone new.</p>
    <a class="mt-3 inline-block rounded-lg bg-indigo-600 px-4 py-3 font-semibold text-white" href="{{ auth()->check() ? route('direct-deal', ['kind' => $kind, 'id' => $record->id]) : \App\Support\SignupIntent::url('register', 'hire') }}">Contact provider</a>
</div>
