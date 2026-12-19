<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\DebtPayment;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CafeWorkspaceController extends Controller
{
    public function data(Request $request): JsonResponse
    {
        $products = Product::query()->orderBy('name')->get()->map(fn (Product $product): array => [
            'id' => (string) $product->id,
            'name' => $product->name,
            'category' => $product->category,
            'price' => (float) $product->price,
            'active' => $product->is_active,
            'image' => $product->image
                ? (str_contains($product->image, '/') ? route('products.image', $product) : asset('images/cafe/'.$product->image))
                : null,
        ]);
        $customers = Customer::query()->orderBy('name')->get()->map(fn (Customer $customer): array => [
            'id' => (string) $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone ?? '',
        ]);
        $sales = Sale::query()->with('items')->latest()->orderByDesc('id')->get()->map(fn (Sale $sale): array => [
            'id' => (string) $sale->id,
            'reference' => $sale->reference,
            'customerId' => $sale->customer_id ? (string) $sale->customer_id : '',
            'payment' => $sale->payment_method,
            'total' => (float) $sale->total,
            'paid' => (float) $sale->paid,
            'date' => $sale->created_at->toISOString(),
            'items' => $sale->items->map(fn ($item): array => [
                'productId' => (string) $item->product_id,
                'name' => $item->product_name,
                'price' => (float) $item->unit_price,
                'quantity' => $item->quantity,
            ]),
        ]);
        $expenses = Expense::query()->latest('spent_at')->get()->map(fn (Expense $expense): array => [
            'id' => (string) $expense->id,
            'description' => $expense->description,
            'category' => $expense->category,
            'payment' => $expense->payment_method,
            'amount' => (float) $expense->amount,
            'date' => $expense->spent_at->toISOString(),
        ]);
        $payments = DebtPayment::query()->latest()->get()->map(fn (DebtPayment $payment): array => [
            'id' => (string) $payment->id,
            'customerId' => (string) $payment->customer_id,
            'amount' => (float) $payment->amount,
            'date' => $payment->created_at->toISOString(),
        ]);
        $settings = DB::table('cafe_settings')->where('tenant_id', $request->user()->tenant_id)->pluck('value', 'key');
        $currentUser = $request->user();
        $users = collect([$currentUser])->map(fn (User $user): array => [
            'id' => (string) $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'active' => $user->is_active,
            'current' => true,
        ]);

        return response()->json([
            'products' => $products,
            'customers' => $customers,
            'sales' => $sales,
            'expenses' => $expenses,
            'payments' => $payments,
            'settings' => [
                'name' => $settings['cafe_name'] ?? 'فنجانك',
                'phone' => $settings['phone'] ?? '',
                'address' => $settings['address'] ?? '',
            ],
            'account' => [
                'name' => $currentUser->name,
                'role' => $currentUser->role,
            ],
            'users' => $users,
        ]);
    }
}
