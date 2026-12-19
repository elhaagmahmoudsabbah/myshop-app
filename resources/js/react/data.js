import coffee from '../../../public/images/cafe/preview-coffee.jpg';
import tea from '../../../public/images/cafe/preview-tea.jpg';
import nescafe from '../../../public/images/cafe/preview-nescafe.jpg';
import mix from '../../../public/images/cafe/preview-mix.jpg';
import mango from '../../../public/images/cafe/preview-mango.jpg';
import orange from '../../../public/images/cafe/preview-orange.jpg';
import sahlab from '../../../public/images/cafe/preview-sahlab.jpg';

export const images = { coffee, tea, nescafe, mix, mango, orange, sahlab };
export const categories = { hot: 'مشروبات ساخنة', cold: 'مشروبات باردة', juice: 'عصائر', service: 'خدمة' };
export const payments = { cash: 'نقدي', instapay: 'إنستاباي', credit: 'على الحساب' };
export const storageKey = 'fingan-react-demo-v1';
export const money = value => new Intl.NumberFormat('en-EG', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value || 0) + ' ج.م';
export const id = () => Date.now().toString(36) + Math.random().toString(36).slice(2, 9);
export const imageFor = product => product.image || images[product.imageKey] || null;
export const dateLabel = date => new Intl.DateTimeFormat('ar-EG', { day: 'numeric', month: 'short', year: 'numeric' }).format(new Date(date));
export const dayKey = date => {
    const value = new Date(date);
    return [value.getFullYear(), String(value.getMonth() + 1).padStart(2, '0'), String(value.getDate()).padStart(2, '0')].join('-');
};
export const daysAgo = days => {
    const date = new Date();
    date.setDate(date.getDate() - days);
    return date.toISOString();
};
export const balanceFor = (customerId, sales) => Math.max(0, sales.filter(sale => sale.customerId === customerId).reduce((sum, sale) => sum + sale.total - sale.paid, 0));
export const saleTotal = items => Math.round(items.reduce((sum, item) => sum + item.price * item.quantity, 0) * 100) / 100;

export function initialData() {
    const products = [
        ['قهوة تركي', 'hot', 25, 'coffee'], ['شاي عادي', 'hot', 15, 'tea'],
        ['نسكافيه', 'hot', 30, 'nescafe'], ['كوفي ميكس', 'hot', 30, 'mix'],
        ['عصير مانجو', 'juice', 35, 'mango'], ['عصير برتقال', 'juice', 30, 'orange'],
        ['سحلب', 'hot', 45, 'sahlab'], ['مياه', 'cold', 10, null],
    ].map(([name, category, price, imageKey], index) => ({ id: 'p' + index, name, category, price, imageKey, active: true }));
    const customers = [
        { id: 'c1', name: 'أحمد محمود', phone: '010 1234 5678' },
        { id: 'c2', name: 'سارة علي', phone: '012 2345 6789' },
        { id: 'c3', name: 'محمد حسن', phone: '011 3456 7890' },
    ];
    const sales = Array.from({ length: 12 }, (_, index) => {
        const product = products[index % products.length];
        const items = [{ productId: product.id, name: product.name, price: product.price, quantity: index % 3 + 1 }];
        const total = saleTotal(items);
        const credit = index === 2 || index === 6;
        return { id: 's' + index, reference: 'BN-' + String(120 - index).padStart(4, '0'), customerId: customers[index % 3].id,
            payment: credit ? 'credit' : index % 3 === 0 ? 'instapay' : 'cash', items, total, paid: credit ? 0 : total, date: daysAgo(Math.floor(index / 2)) };
    });
    return {
        products, customers, sales, payments: [],
        expenses: [
            { id: 'e1', description: 'مستلزمات القهوة', category: 'مستلزمات', amount: 180, payment: 'cash', date: daysAgo(0) },
            { id: 'e2', description: 'حليب وسكر', category: 'مستلزمات', amount: 95, payment: 'cash', date: daysAgo(1) },
            { id: 'e3', description: 'فاتورة الكهرباء', category: 'تشغيل', amount: 420, payment: 'instapay', date: daysAgo(3) },
        ],
        settings: { name: 'فنجانك', phone: '', address: 'القاهرة، مصر' },
    };
}

export function loadData() {
    try {
        const saved = JSON.parse(localStorage.getItem(storageKey));
        if (saved && Array.isArray(saved.products) && Array.isArray(saved.sales) && Array.isArray(saved.customers) && Array.isArray(saved.expenses) && Array.isArray(saved.payments) && saved.settings) return saved;
    } catch {
        // Start with the sample catalog if browser storage is unavailable or invalid.
    }
    return initialData();
}

export function readImage(file) {
    if (!file || !file.size) return Promise.resolve(null);
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 3 * 1024 * 1024) {
        return Promise.reject(new Error('اختر صورة JPG أو PNG أو WebP بحجم لا يتجاوز 3 ميجابايت.'));
    }
    return new Promise((resolve, reject) => {
        const url = URL.createObjectURL(file);
        const image = new Image();
        image.onload = () => {
            const scale = Math.min(1, 800 / Math.max(image.width, image.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(image.width * scale));
            canvas.height = Math.max(1, Math.round(image.height * scale));
            canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
            URL.revokeObjectURL(url);
            resolve(canvas.toDataURL('image/webp', 0.8));
        };
        image.onerror = () => { URL.revokeObjectURL(url); reject(new Error('تعذر قراءة الصورة.')); };
        image.src = url;
    });
}
