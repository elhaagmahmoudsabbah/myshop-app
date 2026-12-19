<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\DebtPayment;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CafeController extends Controller
{
    public function dashboard(): View
    {
        $todaySales = Sale::whereDate('created_at', today())->sum('total');
        $todayExpenses = Expense::whereDate('spent_at', today())->sum('amount');
        $todayOrders = Sale::whereDate('created_at', today())->count();
        $customersInDebt = Customer::whereHas('sales', fn (Builder $query) => $query->whereColumn('paid', '<', 'total'))->count();
        $debtTotal = (float) Sale::whereColumn('paid', '<', 'total')->sum(DB::raw('total - paid'));
        $recentSales = Sale::with('customer', 'items')->latest()->limit(8)->get();
        $bestSellers = SaleItem::select('product_name', DB::raw('SUM(quantity) as quantity_sold'), DB::raw('SUM(quantity * unit_price) as revenue'))
            ->groupBy('product_name')->orderByDesc('quantity_sold')->limit(5)->get();
        $weeklySales = Sale::selectRaw('strftime("%w", created_at) as weekday, SUM(total) as total')
            ->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->groupBy('weekday')->pluck('total', 'weekday');

        return view('cafe.dashboard', compact('todaySales', 'todayExpenses', 'todayOrders', 'customersInDebt', 'debtTotal', 'recentSales', 'bestSellers', 'weeklySales'));
    }

    public function sales(): View
    {
        return view('cafe.sales', [
            'products' => Product::where('is_active', true)->orderBy('name')->get(),
            'customers' => Customer::orderBy('name')->get(),
            'sales' => Sale::with('customer', 'items')->latest()->limit(20)->get(),
        ]);
    }

    public function customers(): View
    {
        $customers = Customer::withSum('sales as total_purchases', 'total')
            ->withSum('sales as total_paid', 'paid')->withMax('sales', 'created_at')->orderBy('name')->get();

        return view('cafe.customers', compact('customers'));
    }

    public function products(): View
    {
        return view('cafe.products', ['products' => Product::orderByDesc('is_active')->orderBy('name')->get()]);
    }

    public function debts(): View
    {
        $customers = Customer::whereHas('sales', fn (Builder $query) => $query->whereColumn('paid', '<', 'total'))
            ->withSum(['sales as outstanding_amount' => fn (Builder $query) => $query->whereColumn('paid', '<', 'total')], DB::raw('total - paid'))
            ->withMax('sales', 'created_at')->orderByDesc('outstanding_amount')->get();
        $debtPayments = DebtPayment::with('customer')->latest()->limit(10)->get();

        return view('cafe.debts', compact('customers', 'debtPayments'));
    }

    public function expenses(): View
    {
        return view('cafe.expenses', ['expenses' => Expense::latest('spent_at')->latest()->limit(50)->get(), 'monthTotal' => Expense::whereBetween('spent_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount')]);
    }

    public function reports(Request $request): View
    {
        $range = $request->string('range')->toString();
        $from = match ($range) {
            'month' => now()->startOfMonth(),
            'year' => now()->startOfYear(),
            default => now()->startOfWeek(),
        };
        $salesTotal = Sale::where('created_at', '>=', $from)->sum('total');
        $expensesTotal = Expense::where('spent_at', '>=', $from->toDateString())->sum('amount');
        $ordersCount = Sale::where('created_at', '>=', $from)->count();
        $sales = Sale::with('customer', 'items')->where('created_at', '>=', $from)->latest()->limit(100)->get();

        return view('cafe.reports', compact('range', 'salesTotal', 'expensesTotal', 'ordersCount', 'sales'));
    }

    public function settings(): View
    {
        $tenantId = auth()->user()->tenant_id;

        return view('cafe.settings', ['settings' => DB::table('cafe_settings')->where('tenant_id', $tenantId)->pluck('value', 'key')]);
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('products', 'name')->where('tenant_id', $request->user()->tenant_id)],
            'category' => ['required', 'in:hot,cold,juice,service'],
            'price' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);
        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('product-images', 'local');
        }
        Product::create($validated);

        $destination = $request->routeIs('sales.service.store') ? 'sales' : 'products';

        return to_route($destination)->with('success', $validated['category'] === 'service' ? 'تمت إضافة الخدمة إلى قائمة البيع.' : 'تمت إضافة المنتج.');
    }

    public function productImage(Product $product): BinaryFileResponse
    {
        abort_unless($product->image && str_starts_with($product->image, 'product-images/'), 404);
        abort_unless(Storage::disk('local')->exists($product->image), 404);

        return response()->file(Storage::disk('local')->path($product->image), [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function toggleProduct(Product $product): RedirectResponse
    {
        $product->update(['is_active' => ! $product->is_active]);

        return to_route('products')->with('success', 'تم تحديث حالة المنتج.');
    }

    public function storeCustomer(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        Customer::create($validated);

        return to_route('customers')->with('success', 'تمت إضافة العميل.');
    }

    public function storeSale(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'payment_method' => ['required', 'in:cash,instapay,credit'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);
        if ($validated['payment_method'] === 'credit' && empty($validated['customer_id'])) {
            return back()->withErrors(['customer_id' => 'اختر العميل لتسجيل البيع على الحساب.'])->withInput();
        }

        DB::transaction(function () use ($validated): void {
            $quantities = collect($validated['items'])->groupBy('product_id')->map(fn ($rows) => $rows->sum('quantity'));
            $products = Product::whereIn('id', $quantities->keys())->where('is_active', true)->lockForUpdate()->get()->keyBy('id');
            abort_if($products->count() !== $quantities->count(), 422, 'يوجد منتج غير متاح.');

            $total = $quantities->sum(fn (int $quantity, int $productId): float => $quantity * (float) $products[$productId]->price);
            $sale = Sale::create([
                'reference' => 'BN-'.Str::upper(Str::random(8)),
                'customer_id' => $validated['customer_id'] ?? null,
                'payment_method' => $validated['payment_method'],
                'total' => $total,
                'paid' => $validated['payment_method'] === 'credit' ? 0 : $total,
            ]);
            foreach ($quantities as $productId => $quantity) {
                $product = $products[$productId];
                $sale->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $quantity,
                    'unit_price' => $product->price,
                ]);
            }
        });

        return to_route('sales')->with('success', 'تم تسجيل البيع بنجاح.')->with('sale_completed', true);
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:80'],
            'payment_method' => ['required', 'in:cash,instapay'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'spent_at' => ['required', 'date', 'before_or_equal:today'],
        ]);
        Expense::create($validated);

        return to_route('expenses')->with('success', 'تم تسجيل المصروف.');
    }

    public function storeDebtPayment(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validate(['amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99']]);
        DB::transaction(function () use ($customer, $validated): void {
            $amountRemaining = (float) $validated['amount'];
            $sales = $customer->sales()->whereColumn('paid', '<', 'total')->oldest()->lockForUpdate()->get();
            foreach ($sales as $sale) {
                if ($amountRemaining <= 0) {
                    break;
                }
                $due = (float) $sale->total - (float) $sale->paid;
                $applied = min($due, $amountRemaining);
                $sale->increment('paid', $applied);
                $amountRemaining -= $applied;
            }
            $acceptedAmount = (float) $validated['amount'] - $amountRemaining;
            abort_if($acceptedAmount <= 0, 422, 'لا يوجد رصيد مستحق لهذا العميل.');
            DebtPayment::create(['customer_id' => $customer->id, 'amount' => $acceptedAmount]);
        });

        return to_route('debts')->with('success', 'تم تسجيل الدفعة وتحديث الرصيد المستحق.');
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'cafe_name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);
        foreach ($validated as $key => $value) {
            DB::table('cafe_settings')->updateOrInsert(
                ['tenant_id' => auth()->user()->tenant_id, 'key' => $key],
                ['value' => $value, 'updated_at' => now(), 'created_at' => now()],
            );
        }

        return to_route('settings')->with('success', 'تم حفظ إعدادات الكافيه.');
    }
}
