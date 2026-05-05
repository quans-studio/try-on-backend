<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders Debug</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-900">
<div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold">Orders Debug</h1>
        <p class="mt-1 text-sm text-slate-600">Person / Product / Result images for quick QA.</p>
    </div>

    <form method="get" action="{{ route('web.orders.index') }}" class="mb-6 flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="min-w-[200px] flex-1">
            <label for="product_name" class="mb-1 block text-xs font-medium uppercase tracking-wide text-slate-500">Product name</label>
            <input
                type="search"
                id="product_name"
                name="product_name"
                value="{{ request('product_name') }}"
                placeholder="Filter by product name…"
                class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                autocomplete="off"
            >
        </div>
        <div class="min-w-[180px] flex-1">
            <label for="ip_address" class="mb-1 block text-xs font-medium uppercase tracking-wide text-slate-500">IP address</label>
            <input
                type="search"
                id="ip_address"
                name="ip_address"
                value="{{ request('ip_address') }}"
                placeholder="Filter by IP…"
                class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                autocomplete="off"
                inputmode="text"
                spellcheck="false"
            >
        </div>
        <div class="flex gap-2">
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Filter</button>
            @if(request()->filled('product_name') || request()->filled('ip_address'))
                <a href="{{ route('web.orders.index') }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Clear</a>
            @endif
        </div>
    </form>

    <div class="space-y-6">
        @foreach($orders as $order)
            <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="mb-4 flex flex-wrap items-center gap-3 text-sm">
                    <span class="rounded bg-slate-100 px-2 py-1 font-medium">Order #{{ $order['id'] }}</span>
                    @if(!empty($order['product_name']))
                        <span class="max-w-md truncate rounded bg-emerald-50 px-2 py-1 text-emerald-900" title="{{ $order['product_name'] }}">Product: {{ $order['product_name'] }}</span>
                    @endif
                    <span class="rounded bg-amber-50 px-2 py-1 text-amber-900" title="{{ $order['ip_address'] ?? '' }}">IP: {{ $order['ip_address'] ?? '—' }}</span>
                    <span class="rounded bg-indigo-50 px-2 py-1 text-indigo-700">Status: {{ $order['status'] }}</span>
                    <span class="text-slate-500">Created: {{ $order['created_at'] ?? 'n/a' }}</span>
                    <button type="button" class="rounded bg-rose-50 px-2 py-1 text-rose-700 hover:bg-rose-100" onclick="deleteOrder({{ $order['id'] }})">Delete</button>
                    @if($order['error_message'])
                        <span class="rounded bg-rose-50 px-2 py-1 text-rose-700">Error: {{ $order['error_message'] }}</span>
                    @endif
                </div>

                <div class="grid gap-4 lg:grid-cols-3">
                    <div>
                        <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-600">Person</h2>
                        <div class="grid grid-cols-2 gap-2">
                            @forelse($order['person_images'] as $img)
                                <button type="button" class="group overflow-hidden rounded border border-slate-200" data-full-url="{{ $img['full'] }}" onclick="openImageModalFromButton(this)">
                                    <img src="{{ $img['thumb'] }}" alt="person image" loading="lazy" decoding="async" class="h-36 w-full object-cover transition group-hover:scale-105">
                                </button>
                            @empty
                                <p class="col-span-2 text-sm text-slate-400">No images</p>
                            @endforelse
                        </div>
                    </div>

                    <div>
                        <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-600">Product</h2>
                        <div class="grid grid-cols-2 gap-2">
                            @forelse($order['product_images'] as $img)
                                <button type="button" class="group overflow-hidden rounded border border-slate-200" data-full-url="{{ $img['full'] }}" onclick="openImageModalFromButton(this)">
                                    <img src="{{ $img['thumb'] }}" alt="product image" loading="lazy" decoding="async" class="h-36 w-full object-cover transition group-hover:scale-105">
                                </button>
                            @empty
                                <p class="col-span-2 text-sm text-slate-400">No images</p>
                            @endforelse
                        </div>
                    </div>

                    <div>
                        <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-600">Result</h2>
                        <div class="grid grid-cols-2 gap-2">
                            @forelse($order['result_images'] as $img)
                                <button type="button" class="group overflow-hidden rounded border border-slate-200" data-full-url="{{ $img['full'] }}" onclick="openImageModalFromButton(this)">
                                    <img src="{{ $img['thumb'] }}" alt="result image" loading="lazy" decoding="async" class="h-36 w-full object-cover transition group-hover:scale-105">
                                </button>
                            @empty
                                <p class="col-span-2 text-sm text-slate-400">No images</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </section>
        @endforeach
    </div>

    <div class="mt-6">
        {{ $orders->withQueryString()->links() }}
    </div>
</div>

<div id="image-modal" class="fixed inset-0 z-50 hidden bg-black/90 p-6" onclick="closeImageModal()">
    <button class="absolute right-6 top-6 rounded bg-white/90 px-3 py-2 text-sm font-medium text-slate-900" type="button">
        Close
    </button>
    <div class="flex h-full w-full items-center justify-center">
        <img id="image-modal-src" src="" alt="preview" class="max-h-full max-w-full object-contain">
    </div>
</div>

<script>
    const modal = document.getElementById('image-modal');
    const modalImage = document.getElementById('image-modal-src');

    function openImageModal(url) {
        modalImage.src = url;
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function openImageModalFromButton(button) {
        const url = button.getAttribute('data-full-url');
        if (url) {
            openImageModal(url);
        }
    }

    function closeImageModal() {
        modal.classList.add('hidden');
        modalImage.src = '';
        document.body.classList.remove('overflow-hidden');
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeImageModal();
        }
    });

    async function deleteOrder(orderId) {
        const confirmed = window.confirm(`Delete order #${orderId}?`);
        if (!confirmed) {
            return;
        }

        try {
            const response = await fetch(`/api/v1/orders/${orderId}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-Api-Key': @json(config('api_client.key')),
                },
            });

            if (!response.ok) {
                window.alert('Failed to delete order.');
                return;
            }

            window.location.reload();
        } catch (error) {
            window.alert('Network error while deleting order.');
        }
    }
</script>
</body>
</html>
