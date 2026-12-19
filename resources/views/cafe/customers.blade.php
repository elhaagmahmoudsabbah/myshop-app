<x-cafe-layout title="العملاء">
    <section class="page-heading">
        <div>
            <p class="eyebrow">إدارة الكافيه</p>
            <h1>العملاء</h1>
            <p class="welcome-subtitle">نظّم بيانات العملاء وسجل مشترياتهم.</p>
        </div>
        <details class="inline-form">
            <summary class="primary-button">＋ إضافة عميل</summary>
            <form method="POST" action="{{ route('customers.store') }}" class="form-card">@csrf<label
                    class="field-label">اسم العميل</label><input class="form-control" name="name"
                    value="{{ old('name') }}" required maxlength="255"><label class="field-label">رقم
                    الهاتف</label><input class="form-control" name="phone" value="{{ old('phone') }}"
                    maxlength="30"><label class="field-label">ملاحظات</label>
                <textarea class="form-control" name="notes" rows="2">{{ old('notes') }}</textarea><button class="primary-button" type="submit">حفظ العميل</button>
            </form>
        </details>
    </section>
    <section class="panel table-panel">
        <div class="panel-heading">
            <div>
                <h2>كل العملاء</h2>
                <p>{{ $customers->count() }} عميل مسجل.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>العميل</th>
                        <th>رقم الهاتف</th>
                        <th>آخر زيارة</th>
                        <th>إجمالي المشتريات</th>
                        <th>المبلغ المستحق</th>
                        <th>الحالة</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $customer)
                        @php($owed = max(0, (float) $customer->total_purchases - (float) $customer->total_paid))
                        <tr>
                            <td><b>{{ $customer->name }}</b></td>
                            <td>{{ $customer->phone ?: '—' }}</td>
                            <td>{{ $customer->sales_max_created_at ? \Illuminate\Support\Carbon::parse($customer->sales_max_created_at)->format('Y-m-d') : '—' }}
                            </td>
                            <td>{{ number_format((float) $customer->total_purchases, 2) }} ج.م</td>
                            <td class="amount">{{ number_format($owed, 2) }} ج.م</td>
                            <td><span
                                    class="payment {{ $owed > 0 ? 'instapay' : 'cash' }}">{{ $owed > 0 ? 'عليه رصيد' : 'منتظم' }}</span>
                            </td>
                    </tr>@empty<tr>
                            <td colspan="6" class="empty-state">لا يوجد عملاء بعد. أضف أول عميل من الزر أعلاه.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-cafe-layout>
