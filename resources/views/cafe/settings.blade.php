<x-cafe-layout title="الإعدادات">
    <section class="page-heading">
        <div>
            <p class="eyebrow">إدارة الكافيه</p>
            <h1>الإعدادات</h1>
            <p class="welcome-subtitle">إدارة بيانات الكافيه وتفضيلات العرض.</p>
        </div>
    </section>
    <section class="panel settings-panel">
        <div class="panel-heading">
            <div>
                <h2>بيانات الكافيه</h2>
                <p>تظهر هذه البيانات داخل لوحة الإدارة.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('settings.update') }}">@csrf @method('PUT')<label class="field-label"
                for="cafe-name">اسم الكافيه</label><input id="cafe-name" class="form-control" name="cafe_name"
                value="{{ old('cafe_name', $settings['cafe_name'] ?? 'فنجانك') }}" required maxlength="120"><label
                class="field-label" for="cafe-phone">رقم الهاتف</label><input id="cafe-phone" class="form-control"
                name="phone" value="{{ old('phone', $settings['phone'] ?? '') }}" maxlength="30"><label
                class="field-label" for="cafe-address">العنوان</label><input id="cafe-address" class="form-control"
                name="address" value="{{ old('address', $settings['address'] ?? '') }}" maxlength="255"><button
                class="primary-button save-button" type="submit">حفظ التغييرات</button></form>
    </section>
    <section class="panel settings-panel">
        <div class="panel-heading">
            <div>
                <h2>المظهر</h2>
                <p>يتبع الوضع الافتراضي إعدادات جهازك ويمكنك تغييره من أعلى الصفحة.</p>
            </div>
        </div><button class="secondary-button" type="button" data-theme-toggle>تبديل الوضع الفاتح والداكن</button>
    </section>
</x-cafe-layout>
