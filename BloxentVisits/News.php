<?php

namespace Paymenter\Extensions\Others\BloxentVisits;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** What the services of others are told about an order. The visitor's browser asks for it, and only after a yes. */
class News
{
    private static function orders(User $user): Builder
    {
        return DB::table('ext_bxvisits_orders')->where(['user_id' => $user->id, 'told' => false])->where('at', '>', now()->subDays(7));
    }

    /** Lines of the first bill of an order. */
    public static function lines(int $order): Builder
    {
        $first = DB::table('invoice_items as ii')->join('services as s', fn ($join) => $join->on('s.id', '=', 'ii.reference_id')->where('ii.reference_type', Service::class))->where('s.order_id', $order)->min('ii.invoice_id');

        return DB::table('invoice_items as ii')->join('invoices as i', 'i.id', '=', 'ii.invoice_id')->leftJoin('services as s', fn ($join) => $join->on('s.id', '=', 'ii.reference_id')->where('ii.reference_type', Service::class))->leftJoin('products as p', 'p.id', '=', 's.product_id')->where('i.id', $first ?? 0)->where('i.status', Invoice::STATUS_PAID);
    }

    public static function waiting(User $user): bool
    {
        return self::orders($user)->pluck('order_id')->contains(fn (int $id): bool => self::lines($id)->exists());
    }

    /** @return array<string, mixed>|null */
    public static function item(mixed $product): ?array
    {
        $product = is_string($product) ? Product::where('slug', $product)->where('hidden', false)->first() : $product;
        if (! $product instanceof Product) {
            return null;
        }
        $price = $product->price();

        return ['is' => 'product', 'id' => (string) $product->id, 'name' => $product->name, 'price' => round((float) ($price->price ?? 0), 2), 'currency' => (string) ($price->currency->code ?? config('settings.default_currency'))];
    }

    public static function tell(): JsonResponse
    {
        $all = [];
        if (session()->pull('bxvisits-joined')) {
            $all[] = ['is' => 'joined'];
        }
        foreach (self::orders(Auth::user())->pluck('order_id') as $id) {
            $lines = self::lines($id)->get(['ii.invoice_id', 'ii.price', 'ii.quantity', 'i.currency_code', 'p.id', 'p.name', 'ii.description']);
            // Two open tabs tell it once.
            if ($lines->isEmpty() || ! DB::table('ext_bxvisits_orders')->where(['order_id' => $id, 'told' => false])->update(['told' => true])) {
                continue;
            }
            $all[] = ['is' => 'order', 'id' => (string) $id, 'value' => round($lines->sum(fn (object $one): float => $one->price * $one->quantity), 2), 'currency' => $lines[0]->currency_code, 'items' => $lines->map(fn (object $one): array => ['id' => (string) ($one->id ?? '0'), 'name' => $one->name ?? $one->description, 'price' => (float) $one->price, 'count' => (int) $one->quantity])->all()];
        }

        return new JsonResponse($all, 200, ['Cache-Control' => 'no-store']);
    }

    /** Somebody chose. The number is only known to their browser. */
    public static function say(Request $request): Response
    {
        $says = json_decode(substr($request->getContent(), 0, 500), true);
        $asked = Tags::asked();
        if ($asked !== '' && is_array($says) && is_string($says['id'] ?? null) && preg_match('/^[a-z0-9]{20}$/', $says['id']) && is_array($says['groups'] ?? null)) {
            $groups = implode(',', array_intersect(Tags::groups(), array_filter($says['groups'], is_string(...))));
            DB::table('ext_bxvisits_says')->upsert([['id' => $says['id'], 'groups' => $groups, 'asked' => $asked, 'at' => now()]], ['id'], ['groups', 'asked', 'at']);
        }

        return new Response('', 204);
    }
}
