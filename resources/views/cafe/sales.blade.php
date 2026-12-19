<x-cafe-layout title="بيع جديد">
    <section class="page-heading">
        <div>
            <p class="eyebrow">نقطة البيع</p>
            <h1>بيع جديد</h1>
            <p class="welcome-subtitle">اختر المنتجات أو الخدمات وسجّل طريقة الدفع.</p>
        </div>
        <details class="inline-form">
            <summary class="primary-button">＋ إضافة خدمة</summary>
            <form method="POST" action="{{ route('sales.service.store') }}" class="form-card"
                enctype="multipart/form-data">@csrf<input type="hidden" name="category" value="service"><label
                    class="field-label" for="service-name">اسم الخدمة</label><input class="form-control"
                    id="service-name" name="name" placeholder="مثال: توصيل الطلب" maxlength="255" required><label
                    class="field-label" for="service-price">السعر (ج.م)</label><input class="form-control"
                    id="service-price" type="number" name="price" min="0.01" step="0.01" required><label
                    class="field-label" for="service-image">صورة الخدمة</label><input class="form-control image-input"
                    id="service-image" type="file" name="image" accept="image/jpeg,image/png,image/webp"><small>JPG
                    أو PNG أو WebP، حتى 3 ميجابايت.</small><button class="primary-button" type="submit">إضافة لقائمة
                    البيع</button></form>
        </details>
    </section>
    <form method="POST" action="{{ route('sales.store') }}" data-sale-form>
        <div class="toolbar"><input class="search-input" type="search" placeholder="⌕ ابحث عن صنف أو خدمة..."
                data-product-search></div>
        <div class="pos-layout">
            <section class="product-grid">
                @forelse ($products as $product)
                    @php($imageUrl = $product->image ? (str_contains($product->image, '/') ? route('products.image', $product) : asset('images/cafe/' . $product->image)) : null)
                    <button class="pos-product" type="button" data-add-product data-id="{{ $product->id }}"
                        data-name="{{ $product->name }}" data-price="{{ $product->price }}"><span
                            class="pos-emoji coffee-bg">
                            @if ($imageUrl)
                            <img src="{{ $imageUrl }}" alt="صورة {{ $product->name }}" loading="lazy">@else<span
                                    aria-hidden="true">{{ $product->category === 'service' ? '✦' : '☕' }}</span>
                            @endif
                        </span>
                        <strong>{{ $product->name }}</strong>
                        @if ($product->category === 'service')
                            <span class="service-badge">خدمة</span>
                        @endif
                        <small>
                            {{ number_format($product->price, 2) }} ج.م</small>
                </button>@empty<div class="empty-state">أضف منتجات أو خدمات أولًا قبل تسجيل البيع.</div>
                @endforelse
            </section>
            <aside class="panel order-panel">
                <div class="panel-heading">
                    <div>
                        <h2>الطلب الحالي</h2>
                        <p>اختر الأصناف المطلوبة.</p>
                    </div><button class="clear-btn" type="button" data-clear-cart>مسح</button>
                </div>
                <div data-cart-items class="cart-items"></div>
                <div class="order-total"><span>الإجمالي</span><strong data-cart-total>0.00 ج.م</strong></div>
                <div data-cart-inputs></div><label class="field-label" for="customer-select">العميل</label><select
                    id="customer-select" class="form-control" name="customer_id">
                    <option value="">عميل نقدي</option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                    @endforeach
                </select>
                <label class="field-label" for="payment-method">طريقة الدفع</label><select id="payment-method"
                    class="form-control" name="payment_method">
                    <option value="cash">نقدي</option>
                    <option value="instapay">إنستاباي</option>
                    <option value="credit">على الحساب</option>
                </select><button class="primary-button checkout-btn" type="submit">تأكيد البيع</button>
            </aside>
        </div>
    </form>
    <section class="panel table-panel">
        <div class="panel-heading">
            <div>
                <h2>آخر المبيعات</h2>
                <p>آخر 20 عملية مسجلة.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>الطلب</th>
                        <th>العميل</th>
                        <th>عدد الأصناف</th>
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
                            <td colspan="6" class="empty-state">لا توجد مبيعات مسجلة.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-cafe-layout>
