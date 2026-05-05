<?php

namespace App\Http\Controllers\Web;

use App\Enums\System\MediaCollectionType;
use App\Http\Controllers\Controller;
use App\Models\Orders\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    private const SESSION_KEY = 'web_orders_view_unlocked';

    public function index(Request $request): View
    {
        if (! $request->session()->get(self::SESSION_KEY)) {
            return view('web.orders.unlock');
        }

        $validated = $request->validate([
            'product_name' => ['nullable', 'string', 'max:255'],
            'ip_address' => ['nullable', 'string', 'max:45'],
        ]);

        $productNameFilter = isset($validated['product_name']) ? trim($validated['product_name']) : '';
        $ipFilter = isset($validated['ip_address']) ? trim($validated['ip_address']) : '';

        $orders = Order::query()
            ->with('media')
            ->when($productNameFilter !== '', function ($query) use ($productNameFilter): void {
                $query->where('product_name', 'like', '%'.$productNameFilter.'%');
            })
            ->when($ipFilter !== '', function ($query) use ($ipFilter): void {
                $query->where('ip_address', 'like', '%'.$ipFilter.'%');
            })
            ->latest('id')
            ->paginate(20)
            ->through(function (Order $order): array {
                $mapMedia = fn ($media) => [
                    'thumb' => Order::mediaGridPreviewUrl($media),
                    'full' => $media->getUrl(),
                ];

                return [
                    'id' => $order->id,
                    'status' => $order->status->value,
                    'product_name' => $order->product_name,
                    'ip_address' => $order->ip_address,
                    'error_message' => $order->error_message,
                    'created_at' => $order->created_at?->toDateTimeString(),
                    'person_images' => $order->getMedia(MediaCollectionType::PersonReference->value)->map($mapMedia)->values()->all(),
                    'product_images' => $order->getMedia(MediaCollectionType::ProductReference->value)->map($mapMedia)->values()->all(),
                    'result_images' => $order->getMedia(MediaCollectionType::ResultImage->value)->map($mapMedia)->values()->all(),
                ];
            });

        return view('web.orders.index', [
            'orders' => $orders,
        ]);
    }

    public function unlock(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        $expected = (string) config('orders.view_password', '');

        if ($expected === '' || ! hash_equals($expected, $validated['password'])) {
            return back()->withErrors(['password' => 'Invalid password.']);
        }

        $request->session()->put(self::SESSION_KEY, true);

        return redirect()->route('web.orders.index');
    }
}
