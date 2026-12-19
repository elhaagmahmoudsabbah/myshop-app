<x-cafe-layout title="التقارير">
    <section class="page-heading">
        <div>
            <p class="eyebrow">إدارة الكافيه</p>
            <h1>التقارير</h1>
            <p class="welcome-subtitle">ملخص المبيعات والمصروفات للفترة المحددة.</p>
        </div><button class="secondary-button" type="button" onclick="window.print()">طباعة التقرير</button>
    </section>
    <form class="toolbar report-toolbar" method="GET" action="{{ route('reports') }}"><select class="form-control"
            name="range">
            <option value="week" @selected($range === 'week')>هذا الأسبوع</option>
            <option value="month" @selected($range === 'month')>هذا الشهر</option>
            <option value="year" @selected($range === 'year')>هذا العام</option>
        </select><button class="secondary-button">تحديث التقرير</button></form>
    <section class="stats-grid">
        <article class="stat-card">
            <div class="stat-title">المبيعات</div>
            <div class="stat-value"><span class="currency">ج.م</span> {{ number_format($salesTotal, 2) }}</div>
        </article>
        <article class="stat-card">
            <div class="stat-title">المصروفات</div>
            <div class="stat-value"><span class="currency">ج.م</span> {{ number_format($expensesTotal, 2) }}</div>
        </article>
        <article class="stat-card">
            <div class="stat-title">الصافي التقديري</div>
            <div class="stat-value"><span class="currency">ج.م</span>
                {{ number_format($salesTotal - $expensesTotal, 2) }}</div>
        </article>
        <article class="stat-card">
            <div class="stat-title">عدد الطلبات</div>
            <div class="stat-value">{{ $ordersCount }}</div>
        </article>
    </section>
    <section class="panel table-panel">
        <div class="panel-heading">
            <div>
                <h2>تفاصيل المبيعات</h2>
                <p>المبيعات ضمن الفترة المحددة.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>رقم الطلب</th>
                        <th>العميل</th>
                        <th>الأصناف</th>
                        <th>الدفع</th>
                        <th>الإجمالي</th>
                        <th>التاريخ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sales as $sale)
                        <tr>
                            <td>#{{ $sale->reference }}</td>
                            <td>{{ $sale->customer?->name ?? 'عميل نقدي' }}</td>
                            <td>{{ $sale->items->sum('quantity') }}</td>
                            <td>{{ ['cash' => 'نقدي', 'instapay' => 'إنستاباي', 'credit' => 'على الحساب'][$sale->payment_method] }}
                            </td>
                            <td>{{ number_format($sale->total, 2) }} ج.م</td>
                            <td>{{ $sale->created_at->format('Y-m-d H:i') }}</td>
                    </tr>@empty<tr>
                            <td colspan="6" class="empty-state">لا توجد بيانات في هذه الفترة.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-cafe-layout>
