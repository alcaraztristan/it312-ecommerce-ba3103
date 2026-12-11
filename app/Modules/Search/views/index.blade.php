@extends('layouts.app')

@section('title', 'Search')

@section('content')
<form method="GET" action="{{ route('search.index') }}" class="flex gap-2 mb-6">
    <div class="flex-1 min-w-0">
        <label for="search-query" class="sr-only">Search products</label>
        <input id="search-query" name="q" value="{{ $query }}" placeholder="Search products"
               list="product-suggestions" autocomplete="off" maxlength="100"
               aria-describedby="suggestions-status" class="w-full border rounded px-3 py-2">
        <datalist id="product-suggestions"></datalist>
        <p id="suggestions-status" role="status" aria-live="polite" class="text-sm text-gray-600 mt-1">Type at least 2 characters for product suggestions.</p>
    </div>
    {{-- TODO (Search team): category, price range, rating and sort inputs --}}
    <button class="bg-gray-900 text-white rounded px-4">Search</button>
</form>

<p class="text-sm text-gray-500 mb-4">{{ $products->total() }} result(s){{ $query !== '' ? ' for "'.$query.'"' : '' }}</p>

<div class="grid grid-cols-2 md:grid-cols-4 gap-6">
    @foreach ($products as $product)
        <a href="{{ route('catalog.show', $product) }}" class="bg-white rounded shadow hover:shadow-md block p-3">
            <p class="text-xs text-gray-500">{{ $product->category->name }}</p>
            <p class="font-medium">{{ $product->name }}</p>
            <p class="font-bold">₱{{ number_format($product->price, 2) }}</p>
        </a>
    @endforeach
</div>
<div class="mt-6">{{ $products->links() }}</div>
<script>
(() => {
    const input = document.getElementById('search-query');
    const list = document.getElementById('product-suggestions');
    const status = document.getElementById('suggestions-status');
    const endpoint = @json(route('search.suggestions'));
    let timer;
    let pending;
    let version = 0;

    function updateSuggestions() {
        clearTimeout(timer);
        if (pending) pending.abort();
        const currentVersion = ++version;
        const query = input.value.trim();
        list.replaceChildren();

        if ([...query].length < 2) {
            status.textContent = 'Type at least 2 characters for product suggestions.';
            return;
        }
        status.textContent = 'Looking for suggestions…';

        timer = setTimeout(async () => {
            const controller = new AbortController();
            pending = controller;
            try {
                const url = new URL(endpoint, window.location.origin);
                url.searchParams.set('q', query);
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                });
                if (!response.ok) throw new Error('Suggestions unavailable');
                const data = await response.json();
                if (currentVersion !== version) return;

                const names = Array.isArray(data.suggestions)
                    ? data.suggestions.filter(name => typeof name === 'string').slice(0, 8)
                    : [];
                const options = names.map(name => {
                    const option = document.createElement('option');
                    option.value = name;
                    return option;
                });
                list.replaceChildren(...options);
                status.textContent = names.length
                    ? 'Choose a suggested name, then press Search.'
                    : 'No product suggestions. You can still press Search.';
            } catch (error) {
                if (error.name !== 'AbortError' && currentVersion === version) {
                    status.textContent = 'Suggestions unavailable. You can still press Search.';
                }
            } finally {
                if (pending === controller) pending = null;
            }
        }, 250);
    }

    input.addEventListener('input', event => {
        if (!event.isComposing) updateSuggestions();
    });
    input.addEventListener('compositionstart', () => {
        clearTimeout(timer);
        if (pending) pending.abort();
        ++version;
        list.replaceChildren();
    });
    input.addEventListener('compositionend', updateSuggestions);
})();
</script>
@endsection
