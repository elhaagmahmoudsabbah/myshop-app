<x-cafe-layout title="لوحة التحكم">
    <section class="page-heading">
        <div>
            <p class="eyebrow">إدارة الكافيه</p>
            <h1>لوحة التحكم</h1>
            <p class="welcome-subtitle">إليك ملخص ما يحدث في الكافيه اليوم.</p>
        </div><a class="primary-button" href="{{ route('sales') }}">＋ تسجيل بيع</a>
    </section>
    <section class="stats-grid">
        <article class="stat-card">
            <div class="stat-top"><span class="stat-title">مبيعات اليوم</span><span class="stat-icon sales-icon">↗</span>
            </div>
            <div class="stat-value"><span class="currency">ج.م</span> {{ number_format($todaySales, 2) }}</div>
            <div class="stat-foot">إجمالي المبيعات اليوم</div>
        </article>
        <article class="stat-card">
            <div class="stat-top"><span class="stat-title">صافي اليوم</span><span class="stat-icon profit-icon">◈</span>
            </div>
            <div class="stat-value"><span class="currency">ج.م</span>
                {{ number_format($todaySales - $todayExpenses, 2) }}</div>
            <div class="stat-foot">بعد خصم المصروفات المسجلة</div>
        </article>
        <article class="stat-card">
            <div class="stat-top"><span class="stat-title">طلبات اليوم</span><span
                    class="stat-icon orders-icon">▤</span></div>
            <div class="stat-value">{{ number_format($todayOrders) }}</div>
            <div class="stat-foot">عملية بيع مكتملة</div>
        </article>
        <article class="stat-card debt-stat">
            <div class="stat-top"><span class="stat-title">ديون العملاء</span><span class="stat-icon debt-icon">♧</span>
            </div>
            <div class="stat-value"><span class="currency">ج.م</span> {{ number_format($debtTotal, 2) }}</div>
            <div class="stat-foot"><span>{{ $customersInDebt }} عميل</span><a href="{{ route('debts') }}">عرض الديون
                    ←</a></div>
        </article>
    </section>
    <section class="content-grid">
        <article class="panel">
            <div class="panel-heading">
                <div>
                    <h2>مبيعات هذا الأسبوع</h2>
                    <p>حسب يوم تسجيل البيع.</p>
                </div>
            </div>
            <div class="chart">
                <div class="chart-area">
                    <div class="grid-lines"><i></i><i></i><i></i><i></i><i></i></div>
                    <div class="bars">
                        @foreach (['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'] as $day => $label)
                            @php($amount = (float) ($weeklySales[$day] ?? 0))
                            <div class="bar-wrap">
                                <div class="bar"
                                    style="height: {{ $weeklySales->max() > 0 ? max(3, ($amount / $weeklySales->max()) * 90) : 3 }}%"
                                    title="{{ number_format($amount, 2) }} ج.م"></div><span>{{ $label }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </article>
        <article class="panel">
            <div class="panel-heading">
                <div>
                    <h2>الأكثر مبيعًا</h2>
                    <p>منذ بدء تسجيل المبيعات.</p>
                </div><a class="text-link" href="{{ route('products') }}">المنتجات ←</a>
            </div>
            <div class="product-list">
                @forelse ($bestSellers as $item)
                    <div class="product-row">
                        <div class="product-emoji coffee-bg">☕</div>
                        <div class="product-info">
                            <strong>{{ $item->product_name }}</strong><small>{{ number_format($item->quantity_sold) }}
                                قطعة</small>
                        </div>
                        <div class="product-sales"><strong>{{ number_format($item->revenue, 2) }} ج.م</strong></div>
                </div>@empty<p class="empty-state">ستظهر المنتجات هنا بعد تسجيل المبيعات.</p>
                @endforelse
            </div>
        </article>
    </section>
    <section class="panel transactions-panel">
        <div class="panel-heading">
            <div>
                <h2>أحدث المعاملات</h2>
                <p>آخر المبيعات المسجلة.</p>
            </div><a class="text-link" href="{{ route('reports') }}">عرض التقارير ←</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>رقم الطلب</th>
                        <th>العميل</th>
                        <th>الأصناف</th>
                        <th>طريقة الدفع</th>
                        <th>المبلغ</th>
                        <th>الوقت</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentSales as $sale)
                        <tr>
                            <td class="order-id">#{{ $sale->reference }}</td>
                            <td>{{ $sale->customer?->name ?? 'عميل نقدي' }}</td>
                            <td>{{ $sale->items->sum('quantity') }} صنف</td>
                            <td><span
                                    class="payment {{ $sale->payment_method === 'cash' ? 'cash' : 'instapay' }}">{{ ['cash' => 'نقدي', 'instapay' => 'إنستاباي', 'credit' => 'على الحساب'][$sale->payment_method] }}</span>
                            </td>
                            <td class="amount">{{ number_format($sale->total, 2) }} ج.م</td>
                            <td>{{ $sale->created_at->format('H:i') }}</td>
                    </tr>@empty<tr>
                            <td colspan="6" class="empty-state">لا توجد مبيعات مسجلة بعد.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-cafe-layout>
