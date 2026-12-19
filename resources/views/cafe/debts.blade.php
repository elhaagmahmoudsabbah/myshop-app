<x-cafe-layout title="الديون">
    <section class="page-heading">
        <div>
            <p class="eyebrow">إدارة الكافيه</p>
            <h1>الديون</h1>
            <p class="welcome-subtitle">تابع أرصدة العملاء وسجّل المبالغ التي تم تحصيلها.</p>
        </div>
    </section>
    <section class="panel table-panel">
        <div class="panel-heading">
            <div>
                <h2>الأرصدة المستحقة</h2>
                <p>تُخصم كل دفعة من أقدم المبيعات غير المسددة.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>العميل</th>
                        <th>رقم الهاتف</th>
                        <th>آخر عملية شراء</th>
                        <th>إجمالي الدين</th>
                        <th>الإجراء</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr>
                            <td><b>{{ $customer->name }}</b></td>
                            <td>{{ $customer->phone ?: '—' }}</td>
                            <td>{{ $customer->sales_max_created_at ? \Illuminate\Support\Carbon::parse($customer->sales_max_created_at)->format('Y-m-d') : '—' }}
                            </td>
                            <td class="amount">{{ number_format($customer->outstanding_amount, 2) }} ج.م</td>
                            <td>
                                <form class="payment-form" method="POST"
                                    action="{{ route('debt-payments.store', $customer) }}">@csrf<input
                                        aria-label="مبلغ الدفعة" name="amount" type="number" min="0.01"
                                        max="{{ $customer->outstanding_amount }}" step="0.01" placeholder="المبلغ"
                                        required><button class="small-action" type="submit">تسجيل دفعة</button></form>
                            </td>
                    </tr>@empty<tr>
                            <td colspan="5" class="empty-state">لا توجد أرصدة مستحقة حاليًا.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <section class="panel table-panel">
        <div class="panel-heading">
            <div>
                <h2>الدفعات الأخيرة</h2>
                <p>سجل التحصيل.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>العميل</th>
                        <th>المبلغ</th>
                        <th>التاريخ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($debtPayments as $payment)
                        <tr>
                            <td>{{ $payment->customer->name }}</td>
                            <td>{{ number_format($payment->amount, 2) }} ج.م</td>
                            <td>{{ $payment->created_at->format('Y-m-d H:i') }}</td>
                    </tr>@empty<tr>
                            <td colspan="3" class="empty-state">لا توجد دفعات مسجلة.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-cafe-layout>
