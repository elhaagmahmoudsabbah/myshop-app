import React, { useEffect, useState } from 'react';
import { balanceFor, categories, dateLabel, dayKey, daysAgo, id, imageFor, loadData, money, payments, readImage, saleTotal, storageKey } from './data';
import { submitWorkspace, workspaceConfig } from './workspace';

const pages = [
    ['dashboard', 'لوحة التحكم', '▦'], ['sales', 'بيع جديد', '＋'], ['customers', 'العملاء', '♧'],
    ['products', 'المنتجات', '▤'], ['reports', 'التقارير', '↗'], ['debts', 'الديون', '◷'],
    ['expenses', 'المصروفات', '－'], ['settings', 'الإعدادات', '⚙'],
];
const currentPage = () => {
    const name = window.location.hash.replace('#/', '').replace('#', '');
    return pages.some(([key]) => key === name) ? name : workspaceConfig?.page || 'dashboard';
};
const href = name => '#/' + name;
const today = () => dayKey(new Date());
const sum = (rows, field) => rows.reduce((total, row) => total + Number(row[field] || 0), 0);

function Heading({ title, description, action, eyebrow = 'إدارة الكافيه' }) {
    return <section className="page-heading"><div><p className="eyebrow">{eyebrow}</p><h1>{title}</h1><p className="welcome-subtitle">{description}</p></div>{action}</section>;
}

function Panel({ title, description, action, children, className = '' }) {
    return <section className={'panel ' + className}><div className="panel-heading"><div><h2>{title}</h2>{description && <p>{description}</p>}</div>{action}</div>{children}</section>;
}

function Table({ headers, rows, empty = 'لا توجد بيانات مسجلة بعد.' }) {
    return <div className="table-wrap"><table><thead><tr>{headers.map(header => <th key={header}>{header}</th>)}</tr></thead>
        <tbody>{rows.length ? rows : <tr><td className="empty-state" colSpan={headers.length}>{empty}</td></tr>}</tbody></table></div>;
}

function Stat({ title, value, detail, icon, color = 'sales' }) {
    return <article className="stat-card"><div className="stat-top"><span className="stat-title">{title}</span><span className={'stat-icon ' + color + '-icon'}>{icon}</span></div>
        <div className="stat-value">{value}</div><div className="stat-foot">{detail}</div></article>;
}

function SaleTable({ sales, customers }) {
    const names = Object.fromEntries(customers.map(customer => [customer.id, customer.name]));
    return <Table headers={['رقم الطلب', 'العميل', 'الأصناف', 'الدفع', 'المبلغ', 'التاريخ']} rows={sales.map(sale =>
        <tr key={sale.id}><td className="order-id">#{sale.reference}</td><td>{names[sale.customerId] || 'عميل نقدي'}</td>
            <td>{sum(sale.items, 'quantity')}</td><td><span className={'payment ' + (sale.payment === 'cash' ? 'cash' : sale.payment === 'credit' ? 'credit' : 'instapay')}>{payments[sale.payment]}</span></td>
            <td className="amount">{money(sale.total)}</td><td>{dateLabel(sale.date)}</td></tr>)} />;
}

function Dashboard({ data }) {
    const todaysSales = data.sales.filter(sale => dayKey(sale.date) === today());
    const todaysExpenses = data.expenses.filter(expense => dayKey(expense.date) === today());
    const total = sum(todaysSales, 'total');
    const debt = data.customers.reduce((value, customer) => value + balanceFor(customer.id, data.sales), 0);
    const days = Array.from({ length: 7 }, (_, index) => {
        const date = daysAgo(6 - index);
        return { date, total: sum(data.sales.filter(sale => dayKey(sale.date) === dayKey(date)), 'total') };
    });
    const peak = Math.max(1, ...days.map(day => day.total));
    const best = new Map();
    data.sales.forEach(sale => sale.items.forEach(item => {
        const entry = best.get(item.name) || { quantity: 0, total: 0 };
        entry.quantity += item.quantity;
        entry.total += item.price * item.quantity;
        best.set(item.name, entry);
    }));
    const ranked = [...best.entries()].sort((a, b) => b[1].quantity - a[1].quantity).slice(0, 5);
    return <><Heading title="لوحة التحكم" description="إليك ملخص ما يحدث في الكافيه اليوم." action={<a className="primary-button" href={href('sales')}>＋ تسجيل بيع</a>} />
        <section className="stats-grid">
            <Stat title="مبيعات اليوم" value={money(total)} detail="إجمالي المبيعات اليوم" icon="↗" />
            <Stat title="صافي اليوم" value={money(total - sum(todaysExpenses, 'amount'))} detail="بعد خصم المصروفات" icon="◈" color="profit" />
            <Stat title="طلبات اليوم" value={todaysSales.length} detail="عملية بيع مسجلة" icon="▤" color="orders" />
            <Stat title="ديون العملاء" value={money(debt)} detail={<a href={href('debts')}>عرض الديون ←</a>} icon="♧" color="debt" />
        </section>
        <section className="content-grid"><Panel title="مبيعات آخر 7 أيام" description="إجمالي المبيعات حسب اليوم">
            <div className="chart"><div className="chart-area"><div className="grid-lines">{[0, 1, 2, 3, 4].map(line => <i key={line} />)}</div>
                <div className="bars">{days.map(day => <div className="bar-wrap" key={day.date}><div className="bar" style={{ height: Math.max(3, day.total / peak * 90) + '%' }} title={money(day.total)} /><span>{new Intl.DateTimeFormat('ar-EG', { weekday: 'short' }).format(new Date(day.date))}</span></div>)}</div></div></div>
        </Panel><Panel title="الأكثر مبيعًا" description="الأصناف حسب الكمية" action={<a className="text-link" href={href('products')}>المنتجات ←</a>}>
            <div className="product-list">{ranked.length ? ranked.map(([name, entry]) => <div className="product-row" key={name}><div className="product-emoji coffee-bg">☕</div><div className="product-info"><strong>{name}</strong><small>{entry.quantity} قطعة</small></div><div className="product-sales"><strong>{money(entry.total)}</strong></div></div>) : <p className="empty-state">ستظهر المبيعات هنا.</p>}</div>
        </Panel></section>
        <Panel title="أحدث المعاملات" description="آخر المبيعات المسجلة" action={<a className="text-link" href={href('reports')}>التقارير ←</a>}><SaleTable sales={data.sales.slice(0, 8)} customers={data.customers} /></Panel>
    </>;
}

function Sales({ data, addService, checkout, cart, setCart }) {
    const [query, setQuery] = useState('');
    const [customerId, setCustomerId] = useState('');
    const [payment, setPayment] = useState('cash');
    const items = Object.entries(cart).map(([productId, quantity]) => {
        const product = data.products.find(entry => entry.id === productId);
        return product ? { productId, name: product.name, price: product.price, quantity } : null;
    }).filter(Boolean);
    const change = (productId, delta) => setCart(previous => {
        const next = { ...previous };
        next[productId] = (next[productId] || 0) + delta;
        if (next[productId] <= 0) delete next[productId];
        return next;
    });
    return <><Heading title="بيع جديد" eyebrow="نقطة البيع" description="اختر المنتجات أو الخدمات وسجّل طريقة الدفع." action={<button className="primary-button" onClick={addService}>＋ إضافة خدمة</button>} />
        <div className="toolbar"><input className="search-input" type="search" placeholder="⌕ ابحث عن صنف أو خدمة..." value={query} onChange={event => setQuery(event.target.value)} /></div>
        <div className="pos-layout"><section className="product-grid">{data.products.filter(product => product.active && product.name.toLocaleLowerCase().includes(query.trim().toLocaleLowerCase())).map(product =>
            <button className="pos-product" key={product.id} onClick={() => change(product.id, 1)}>
                <span className="pos-emoji coffee-bg">{imageFor(product) ? <img src={imageFor(product)} alt="" loading="lazy" /> : product.category === 'service' ? '✦' : '☕'}</span>
                <strong>{product.name}</strong>{product.category === 'service' && <span className="service-badge">خدمة</span>}<small>{money(product.price)}</small>
            </button>)}{!data.products.some(product => product.active && product.name.toLocaleLowerCase().includes(query.trim().toLocaleLowerCase())) && <p className="empty-state">لا توجد أصناف مطابقة.</p>}</section>
            <aside className="panel order-panel"><div className="panel-heading"><div><h2>الطلب الحالي</h2><p>اختر الأصناف المطلوبة.</p></div><button className="clear-btn" onClick={() => setCart({})}>مسح</button></div>
                <div className="cart-items">{items.length ? items.map(item => <div className="cart-row" key={item.productId}><div><b>{item.name}</b><small>{money(item.price)}</small></div>
                    <div className="qty-controls"><button onClick={() => change(item.productId, -1)} aria-label="تقليل الكمية">−</button><span>{item.quantity}</span><button onClick={() => change(item.productId, 1)} aria-label="زيادة الكمية">＋</button></div></div>) : <div className="empty-cart">الطلب فارغ<br /><small>اختر المنتجات للبدء.</small></div>}</div>
                <div className="order-total"><span>الإجمالي</span><strong>{money(saleTotal(items))}</strong></div>
                <label className="field-label" htmlFor="sale-customer">العميل</label><select id="sale-customer" className="form-control" value={customerId} onChange={event => setCustomerId(event.target.value)}><option value="">عميل نقدي</option>{data.customers.map(customer => <option key={customer.id} value={customer.id}>{customer.name}</option>)}</select>
                <label className="field-label" htmlFor="sale-payment">طريقة الدفع</label><select id="sale-payment" className="form-control" value={payment} onChange={event => setPayment(event.target.value)}>{Object.entries(payments).map(([key, label]) => <option value={key} key={key}>{label}</option>)}</select>
                <button className="primary-button checkout-btn" onClick={async () => { if (await checkout(items, customerId, payment)) { setCustomerId(''); setPayment('cash'); } }}>تأكيد البيع</button>
            </aside></div>
        <Panel title="آخر المبيعات" description="آخر 20 عملية مسجلة"><SaleTable sales={data.sales.slice(0, 20)} customers={data.customers} /></Panel>
    </>;
}

function Products({ data, addProduct, toggle }) {
    return <><Heading title="المنتجات والخدمات" description="حدّث قائمة الأصناف والأسعار والصور." action={<button className="primary-button" onClick={addProduct}>＋ إضافة منتج أو خدمة</button>} />
        <Panel title="قائمة المنتجات والخدمات" description="العناصر غير النشطة لا تظهر في شاشة البيع."><Table headers={['الصورة', 'الاسم', 'الفئة', 'السعر', 'الحالة', 'الإجراء']}
            rows={data.products.map(product => <tr key={product.id}><td>{imageFor(product) ? <img className="product-thumbnail" src={imageFor(product)} alt="" /> : <span className="thumbnail-placeholder">✦</span>}</td>
                <td><b>{product.name}</b></td><td>{categories[product.category]}</td><td className="amount">{money(product.price)}</td><td><span className={'payment ' + (product.active ? 'cash' : 'credit')}>{product.active ? 'متاح' : 'متوقف'}</span></td>
                <td><button className="small-action" onClick={() => toggle(product.id)}>{product.active ? 'إيقاف' : 'تفعيل'}</button></td></tr>)} /></Panel>
    </>;
}

function Customers({ data, add }) {
    return <><Heading title="العملاء" description="نظّم بيانات العملاء وسجل مشترياتهم." action={<button className="primary-button" onClick={add}>＋ إضافة عميل</button>} />
        <Panel title="كل العملاء" description={data.customers.length + ' عميل مسجل'}><Table headers={['العميل', 'الهاتف', 'إجمالي المشتريات', 'المستحق', 'الحالة']}
            rows={data.customers.map(customer => {
                const purchases = data.sales.filter(sale => sale.customerId === customer.id);
                const balance = balanceFor(customer.id, data.sales);
                return <tr key={customer.id}><td><b>{customer.name}</b></td><td>{customer.phone || '—'}</td><td>{money(sum(purchases, 'total'))}</td><td>{money(balance)}</td><td><span className={'payment ' + (balance ? 'credit' : 'cash')}>{balance ? 'عليه رصيد' : 'منتظم'}</span></td></tr>;
            })} /></Panel></>;
}

function Debts({ data, collect }) {
    const owing = data.customers.filter(customer => balanceFor(customer.id, data.sales) > 0);
    const names = Object.fromEntries(data.customers.map(customer => [customer.id, customer.name]));
    return <><Heading title="الديون" description="تابع أرصدة العملاء وسجّل المبالغ التي تم تحصيلها." />
        <Panel title="الأرصدة المستحقة" description="تُخصم كل دفعة من أقدم المبيعات غير المسددة."><Table headers={['العميل', 'الهاتف', 'إجمالي الدين', 'الإجراء']}
            rows={owing.map(customer => <tr key={customer.id}><td><b>{customer.name}</b></td><td>{customer.phone || '—'}</td><td className="amount">{money(balanceFor(customer.id, data.sales))}</td><td><button className="small-action" onClick={() => collect(customer)}>تسجيل دفعة</button></td></tr>)} /></Panel>
        <Panel title="الدفعات الأخيرة" description="سجل التحصيل"><Table headers={['العميل', 'المبلغ', 'التاريخ']} rows={data.payments.map(payment => <tr key={payment.id}><td>{names[payment.customerId]}</td><td>{money(payment.amount)}</td><td>{dateLabel(payment.date)}</td></tr>)} /></Panel></>;
}

function Expenses({ data, add }) {
    const month = new Date().toLocaleDateString('en-CA', { year: 'numeric', month: '2-digit' });
    const monthTotal = sum(data.expenses.filter(expense => new Date(expense.date).toLocaleDateString('en-CA', { year: 'numeric', month: '2-digit' }) === month), 'amount');
    return <><Heading title="المصروفات" description="سجّل مشتريات وفواتير تشغيل الكافيه." action={<button className="primary-button" onClick={add}>＋ مصروف جديد</button>} />
        <section className="stats-grid"><Stat title="مصروفات الشهر الحالي" value={money(monthTotal)} detail="إجمالي المصروفات" icon="－" color="debt" /></section>
        <Panel title="أحدث المصروفات" description="المصروفات المسجلة"><Table headers={['الوصف', 'الفئة', 'التاريخ', 'الدفع', 'المبلغ']}
            rows={data.expenses.map(expense => <tr key={expense.id}><td><b>{expense.description}</b></td><td>{expense.category}</td><td>{dateLabel(expense.date)}</td><td>{payments[expense.payment]}</td><td className="amount">{money(expense.amount)}</td></tr>)} /></Panel></>;
}

function Reports({ data }) {
    const [range, setRange] = useState('week');
    const start = new Date();
    start.setHours(0, 0, 0, 0);
    if (range === 'week') start.setDate(start.getDate() - 6);
    if (range === 'month') start.setDate(1);
    if (range === 'year') start.setMonth(0, 1);
    const sales = data.sales.filter(sale => new Date(sale.date) >= start);
    const expenses = data.expenses.filter(expense => new Date(expense.date) >= start);
    const revenue = sum(sales, 'total');
    const costs = sum(expenses, 'amount');
    return <><Heading title="التقارير" description="ملخص المبيعات والمصروفات للفترة المحددة." action={<button className="secondary-button" onClick={() => window.print()}>طباعة التقرير</button>} />
        <div className="toolbar report-toolbar"><select className="form-control" value={range} onChange={event => setRange(event.target.value)}><option value="week">آخر 7 أيام</option><option value="month">هذا الشهر</option><option value="year">هذا العام</option></select></div>
        <section className="stats-grid"><Stat title="المبيعات" value={money(revenue)} detail="إجمالي الفترة" icon="↗" /><Stat title="المصروفات" value={money(costs)} detail="إجمالي الفترة" icon="－" color="debt" />
            <Stat title="الصافي التقديري" value={money(revenue - costs)} detail="بعد المصروفات" icon="◈" color="profit" /><Stat title="عدد الطلبات" value={sales.length} detail="طلبات الفترة" icon="▤" color="orders" /></section>
        <Panel title="تفاصيل المبيعات" description="المبيعات ضمن الفترة المحددة"><SaleTable sales={sales} customers={data.customers} /></Panel></>;
}

function FormModal({ title, fields, onClose, onSave }) {
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);

    useEffect(() => {
        const handleKey = event => {
            if (event.key === 'Escape' && !busy) onClose();
        };
        window.addEventListener('keydown', handleKey);
        return () => window.removeEventListener('keydown', handleKey);
    }, [onClose, busy]);

    async function submit(event) {
        event.preventDefault();
        const values = Object.fromEntries(new FormData(event.currentTarget));
        setBusy(true);
        setError('');
        try {
            await onSave(values);
            onClose();
        } catch (exception) {
            setError(exception.message || 'تعذر حفظ البيانات.');
        } finally {
            setBusy(false);
        }
    }

    return <div className="modal-backdrop" onMouseDown={event => {
        if (event.target === event.currentTarget && !busy) onClose();
    }}><section className="modal-card" role="dialog" aria-modal="true" aria-label={title}>
        <div className="panel-heading"><h2>{title}</h2><button type="button" className="small-action" onClick={onClose} disabled={busy} aria-label="إغلاق">×</button></div>
        <form onSubmit={submit}>
            {fields.map((field, index) => <label className="modal-field" key={field.name}>
                <span>{field.label}</span>
                {field.options ? <select className="form-control" name={field.name} defaultValue={field.value} required={field.required}>
                    {Object.entries(field.options).map(([value, label]) => <option key={value} value={value}>{label}</option>)}
                </select> : <input className="form-control" name={field.name} type={field.type || 'text'} defaultValue={field.value}
                    required={field.required} min={field.min} max={field.max} step={field.step} accept={field.accept}
                    maxLength={field.type === 'file' ? undefined : 120} autoFocus={index === 0} />}
                {field.hint && <small>{field.hint}</small>}
            </label>)}
            {error && <p className="modal-error" role="alert">{error}</p>}
            <div className="modal-actions"><button className="primary-button" type="submit" disabled={busy}>{busy ? 'جارٍ الحفظ...' : 'حفظ'}</button>
                <button className="secondary-button" type="button" onClick={onClose} disabled={busy}>إلغاء</button></div>
        </form>
    </section></div>;
}

function Settings({ settings, save, account, saveUser, installPrompt, installApp }) {
    return <><Heading title="الإعدادات" description="بيانات الكافيه ومعلومات النسخة التجريبية." />
        <Panel title="بيانات الكافيه" description={workspaceConfig ? 'بيانات الكافيه المسجلة.' : 'تُحفظ التغييرات في هذا المتصفح.'}>
            <form className="settings-form" onSubmit={event => {
                event.preventDefault();
                save(Object.fromEntries(new FormData(event.currentTarget)));
            }}>
                {[['name', 'اسم الكافيه'], ['phone', 'الهاتف'], ['address', 'العنوان']].map(([key, label]) =>
                    <label className="modal-field" key={key}><span>{label}</span><input className="form-control" name={key} defaultValue={settings[key]} required={key === 'name'} maxLength={120} /></label>)}
                <button className="primary-button" type="submit">حفظ الإعدادات</button>
            </form>
        </Panel>
        {installPrompt && <Panel title="تثبيت التطبيق" description="ثبّت فنجانك على هاتفك أو جهازك للوصول بسرعة مثل التطبيق.">
            <button className="primary-button" type="button" onClick={installApp}>تحميل التطبيق</button>
        </Panel>}
        {account?.role === 'owner' && <Panel title="حسابات الملاك" description="أضف مالكًا آخر بقائمة كافيه وبيانات مستقلة تمامًا.">
            <form className="settings-form" onSubmit={event => {
                event.preventDefault();
                const values = Object.fromEntries(new FormData(event.currentTarget));
                saveUser(values);
                event.currentTarget.reset();
            }}>
                <label className="modal-field"><span>الاسم</span><input className="form-control" name="name" required maxLength={255} /></label>
                <label className="modal-field"><span>البريد الإلكتروني</span><input className="form-control" name="email" type="email" required maxLength={255} /></label>
                <label className="modal-field"><span>كلمة المرور</span><input className="form-control" name="password" type="password" minLength={12} required /></label>
                <button className="primary-button" type="submit">إضافة مالك مستقل</button>
            </form>
        </Panel>}
        {!workspaceConfig && <p className="preview-note">هذه نسخة تجريبية تعمل في المتصفح. البيانات محفوظة على هذا الجهاز ولا تتزامن مع أجهزة أخرى.</p>}
    </>;
}

export default function App({ initialWorkspace }) {
    const [data, setData] = useState(() => initialWorkspace || loadData());
    const [page, setPage] = useState(currentPage);
    const [theme, setTheme] = useState(() => document.documentElement.dataset.theme || 'light');
    const [cart, setCart] = useState({});
    const [modal, setModal] = useState(null);
    const [notice, setNotice] = useState('');
    const [moreOpen, setMoreOpen] = useState(false);
    const [storageError, setStorageError] = useState(false);
    const [installPrompt, setInstallPrompt] = useState(null);

    useEffect(() => {
        const handlePrompt = event => {
            event.preventDefault();
            setInstallPrompt(event);
        };
        window.addEventListener('beforeinstallprompt', handlePrompt);
        return () => window.removeEventListener('beforeinstallprompt', handlePrompt);
    }, []);

    useEffect(() => {
        const handleNavigation = () => {
            setPage(currentPage());
            setMoreOpen(false);
            window.scrollTo(0, 0);
        };
        window.addEventListener('hashchange', handleNavigation);
        return () => window.removeEventListener('hashchange', handleNavigation);
    }, []);
    useEffect(() => {
        if (workspaceConfig) return;
        try {
            localStorage.setItem(storageKey, JSON.stringify(data));
            setStorageError(false);
        } catch {
            setStorageError(true);
        }
    }, [data]);
    useEffect(() => {
        document.documentElement.dataset.theme = theme;
        try { localStorage.setItem('cafe-theme', theme); } catch { /* Theme still works for this session. */ }
    }, [theme]);
    useEffect(() => {
        if (!notice) return undefined;
        const timer = window.setTimeout(() => setNotice(''), 3500);
        return () => window.clearTimeout(timer);
    }, [notice]);

    const closeModal = () => setModal(null);
    const openProduct = (service = false) => setModal({ kind: service ? 'service' : 'product' });
    const installApp = async () => {
        if (!installPrompt) return;
        installPrompt.prompt();
        await installPrompt.userChoice;
        setInstallPrompt(null);
    };
    const saveUser = values => handleUpdate(previous => previous, 'تمت إضافة الحساب.', 'userCreate', values);
    const updateUser = (userId, role, active) => handleUpdate(
        previous => previous,
        'تم تحديث الحساب.',
        'userUpdate',
        { role, is_active: active ? '1' : '0' },
        userId,
    );
    const deleteUser = userId => {
        if (!window.confirm('هل تريد حذف هذا الحساب؟')) return;
        handleUpdate(previous => previous, 'تم حذف الحساب.', 'userDelete', {}, userId);
    };
    const update = async (updater, message, action, values = {}, recordId = '') => {
        if (workspaceConfig) {
            const refreshed = await submitWorkspace(action, values, recordId);
            setData(refreshed);
        } else {
            setData(updater);
        }
        setNotice(message);
    };
    const handleUpdate = (...args) => update(...args).catch(error => setNotice(error.message));

    async function checkout(items, customerId, payment) {
        if (!items.length) { setNotice('اختر صنفًا أولًا.'); return false; }
        if (payment === 'credit' && !customerId) { setNotice('اختر عميلًا للبيع على الحساب.'); return false; }
        const total = saleTotal(items);
        const sale = { id: id(), reference: 'BN-' + Date.now().toString().slice(-8), customerId, payment,
            items, total, paid: payment === 'credit' ? 0 : total, date: new Date().toISOString() };
        try {
            await update(previous => ({ ...previous, sales: [sale, ...previous.sales] }), 'تم تسجيل البيع.', 'sale',
                { customer_id: customerId, payment_method: payment, items });
            setCart({});
            return true;
        } catch (error) {
            setNotice(error.message);
            return false;
        }
    }

    function modalDefinition() {
        if (!modal) return null;
        if (modal.kind === 'product' || modal.kind === 'service') {
            const isService = modal.kind === 'service';
            return {
                title: isService ? 'إضافة خدمة جديدة' : 'إضافة منتج أو خدمة',
                fields: [
                    { name: 'name', label: 'الاسم', required: true },
                    ...(!isService ? [{ name: 'category', label: 'الفئة', options: categories, value: 'hot' }] : []),
                    { name: 'price', label: 'السعر بالجنيه', type: 'number', min: '0.01', step: '0.01', required: true },
                    { name: 'image', label: 'صورة اختيارية', type: 'file', accept: 'image/jpeg,image/png,image/webp', hint: 'JPG أو PNG أو WebP حتى 3 ميجابايت.' },
                ],
                save: async values => {
                    const name = values.name.trim();
                    if (!name) throw new Error('اكتب اسمًا صالحًا.');
                    if (data.products.some(product => product.name.toLowerCase() === name.toLowerCase())) throw new Error('هذا الاسم موجود بالفعل.');
                    if (workspaceConfig) {
                        await update(previous => previous, 'تمت إضافة العنصر.', isService ? 'service' : 'product',
                            { ...values, name, category: isService ? 'service' : values.category });
                        return;
                    }
                    const image = await readImage(values.image);
                    const product = { id: id(), name, category: isService ? 'service' : values.category,
                        price: Number(values.price), image, active: true };
                    update(previous => ({ ...previous, products: [product, ...previous.products] }), 'تمت إضافة العنصر.');
                },
            };
        }
        if (modal.kind === 'customer') return {
            title: 'إضافة عميل',
            fields: [{ name: 'name', label: 'اسم العميل', required: true }, { name: 'phone', label: 'رقم الهاتف', type: 'tel' }],
            save: values => {
                if (!values.name.trim()) throw new Error('اكتب اسمًا صالحًا.');
                const customer = { id: id(), name: values.name.trim(), phone: values.phone.trim() };
                return update(previous => ({ ...previous, customers: [customer, ...previous.customers] }), 'تمت إضافة العميل.', 'customer', values);
            },
        };
        if (modal.kind === 'expense') return {
            title: 'تسجيل مصروف',
            fields: [{ name: 'description', label: 'الوصف', required: true },
                { name: 'category', label: 'الفئة', options: { 'مستلزمات': 'مستلزمات', 'تشغيل': 'تشغيل', 'أخرى': 'أخرى' } },
                { name: 'amount', label: 'المبلغ', type: 'number', min: '0.01', step: '0.01', required: true },
                { name: 'date', label: 'التاريخ', type: 'date', value: today(), required: true },
                { name: 'payment', label: 'طريقة الدفع', options: { cash: payments.cash, instapay: payments.instapay } }],
            save: values => {
                if (!values.description.trim()) throw new Error('اكتب وصفًا صالحًا.');
                const expense = { ...values, id: id(), description: values.description.trim(), amount: Number(values.amount),
                    date: new Date(values.date + 'T12:00:00').toISOString() };
                return update(previous => ({ ...previous, expenses: [expense, ...previous.expenses] }), 'تم تسجيل المصروف.', 'expense',
                    { description: values.description, category: values.category, amount: values.amount, spent_at: values.date, payment_method: values.payment });
            },
        };
        if (modal.kind === 'payment') {
            const customer = modal.customer;
            const balance = balanceFor(customer.id, data.sales);
            return {
                title: 'تسجيل دفعة · ' + customer.name,
                fields: [{ name: 'amount', label: 'المبلغ المستحق ' + money(balance), type: 'number',
                    min: '0.01', max: String(balance), step: '0.01', required: true }],
                save: values => {
                    const amount = Number(values.amount);
                    if (amount > balance || amount <= 0) throw new Error('المبلغ خارج الرصيد المستحق.');
                    return update(previous => {
                        let remaining = amount;
                        const paidById = new Map();
                        [...previous.sales].filter(sale => sale.customerId === customer.id && sale.total > sale.paid)
                            .sort((a, b) => new Date(a.date) - new Date(b.date)).forEach(sale => {
                                const portion = Math.min(remaining, sale.total - sale.paid);
                                paidById.set(sale.id, Math.round((sale.paid + portion) * 100) / 100);
                                remaining = Math.round((remaining - portion) * 100) / 100;
                            });
                        return { ...previous, sales: previous.sales.map(sale => paidById.has(sale.id) ? { ...sale, paid: paidById.get(sale.id) } : sale),
                            payments: [{ id: id(), customerId: customer.id, amount, date: new Date().toISOString() }, ...previous.payments] };
                    }, 'تم تسجيل الدفعة.', 'payment', { amount }, customer.id);
                },
            };
        }
        return null;
    }
    const definition = modalDefinition();
    const activeLabel = pages.find(([key]) => key === page)?.[1];
    const navLink = ([key, label, icon]) => <a key={key} href={href(key)} className={'nav-link' + (page === key ? ' active' : '')}
        aria-current={page === key ? 'page' : undefined}><span className="nav-icon" aria-hidden="true">{icon}</span><span>{label}</span></a>;

    return <div className="app-shell">
        <aside className="sidebar">
            <a className="brand" href={href('dashboard')}><span className="brand-mark">ف.</span><span className="brand-copy"><strong className="brand-name">{data.settings.name}<span>.</span></strong><small>إدارة الكافيه</small></span></a>
            <div className="nav-caption">القائمة</div><nav className="sidebar-nav" aria-label="القائمة الرئيسية">{pages.map(navLink)}</nav>
            <div className="sidebar-bottom"><div className="help-card"><span className="help-icon">؟</span><strong>إدارة سهلة ليومك</strong><p>تابع المبيعات والعملاء والمصروفات من مكان واحد.</p></div>
                <div className="account-info"><span className="avatar">{data.account?.name?.charAt(0) || 'م'}</span><div><strong>{data.account?.name || 'حساب المالك'}</strong><small>{data.account?.role === 'owner' ? 'مالك' : data.account?.role === 'manager' ? 'مدير' : data.account?.role === 'cashier' ? 'كاشير' : 'مساحة العمل'}</small></div>
                    {workspaceConfig && <form method="POST" action={workspaceConfig.urls.logout}>
                        <input type="hidden" name="_token" value={document.querySelector('meta[name="csrf-token"]').content} />
                        <button className="small-action" type="submit">خروج</button>
                    </form>}</div></div>
        </aside>
        <main className="main-content">
            <header className="topbar"><div className="breadcrumbs"><span>الصفحات</span><span>/</span><strong>{activeLabel}</strong></div>
                <div className="top-actions"><button className="theme-toggle" onClick={() => setTheme(theme === 'dark' ? 'light' : 'dark')}
                    aria-label={theme === 'dark' ? 'تفعيل الوضع الفاتح' : 'تفعيل الوضع الداكن'}>{theme === 'dark' ? '☀' : '◐'}</button>
                    <span className="date-pill">▦ {new Intl.DateTimeFormat('ar-EG', { weekday: 'long', day: 'numeric', month: 'long' }).format(new Date())}</span></div></header>
            {storageError && <p className="modal-error" role="alert">تعذر حفظ البيانات في المتصفح. قد تكون مساحة التخزين ممتلئة.</p>}
            {page === 'dashboard' && <Dashboard data={data} />}
            {page === 'sales' && <Sales data={data} addService={() => openProduct(true)} checkout={checkout} cart={cart} setCart={setCart} />}
            {page === 'products' && <Products data={data} addProduct={() => openProduct()} toggle={productId =>
                handleUpdate(previous => ({ ...previous, products: previous.products.map(product => product.id === productId ? { ...product, active: !product.active } : product) }), 'تم تحديث حالة العنصر.', 'toggle', {}, productId)} />}
            {page === 'customers' && <Customers data={data} add={() => setModal({ kind: 'customer' })} />}
            {page === 'debts' && <Debts data={data} collect={customer => setModal({ kind: 'payment', customer })} />}
            {page === 'expenses' && <Expenses data={data} add={() => setModal({ kind: 'expense' })} />}
            {page === 'reports' && <Reports data={data} />}
            {page === 'settings' && <Settings
                settings={data.settings}
                account={data.account}
                users={data.users || []}
                installPrompt={installPrompt}
                installApp={installApp}
                saveUser={saveUser}
                save={settings =>
                    handleUpdate(previous => ({ ...previous, settings }), 'تم حفظ الإعدادات.', 'settings',
                        { cafe_name: settings.name, phone: settings.phone, address: settings.address })} />}
            <footer className="footer" aria-label="تذييل الصفحة">
                <span>&copy; made by mahmoud sbbah</span>
                {!workspaceConfig && <span>نسخة تجريبية</span>}
            </footer>
        </main>
        <nav className="mobile-nav" aria-label="التنقل السريع">
            {pages.slice(0, 4).map(navLink)}<button className="mobile-more" onClick={() => setMoreOpen(!moreOpen)} aria-expanded={moreOpen}>•••<small>المزيد</small></button>
        </nav>
        {moreOpen && <div className="mobile-more-menu">{pages.slice(4).map(navLink)}</div>}
        {definition && <FormModal key={modal.kind} title={definition.title} fields={definition.fields} onClose={closeModal} onSave={definition.save} />}
        {notice && <div className="toast" role="status">{notice}</div>}
    </div>;
}
