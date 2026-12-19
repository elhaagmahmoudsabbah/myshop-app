const storedTheme = localStorage.getItem('cafe-theme');
const preferredTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
document.documentElement.dataset.theme = storedTheme || preferredTheme;

document.querySelector('[data-theme-toggle]')?.addEventListener('click', () => {
    const nextTheme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = nextTheme;
    localStorage.setItem('cafe-theme', nextTheme);
});

const saleForm = document.querySelector('[data-sale-form]');
if (saleForm) {
    let savedCart = [];
    try {
        savedCart = JSON.parse(sessionStorage.getItem('cafe-sale-cart') || '[]');
        if (!Array.isArray(savedCart)) savedCart = [];
    } catch {
        savedCart = [];
    }
    const cart = new Map(savedCart);
    if (document.body.dataset.saleCompleted === 'true') {
        cart.clear();
        sessionStorage.removeItem('cafe-sale-cart');
    }
    const host = document.querySelector('[data-cart-items]');
    const totalLabel = document.querySelector('[data-cart-total]');
    const amount = value => new Intl.NumberFormat('ar-EG', { minimumFractionDigits: 2 }).format(value);

    const render = () => {
        host.innerHTML = '';
        let total = 0;
        cart.forEach((item, id) => {
            total += item.price * item.quantity;
            const row = document.createElement('div');
            row.className = 'cart-row';
            row.innerHTML = `<div><b>${item.name}</b><small>${amount(item.price)} ج.م</small></div><div class="qty-controls"><button type="button" aria-label="تقليل الكمية">−</button><span>${item.quantity}</span><button type="button" aria-label="زيادة الكمية">+</button></div>`;
            const buttons = row.querySelectorAll('button');
            buttons[0].addEventListener('click', () => change(id, -1));
            buttons[1].addEventListener('click', () => change(id, 1));
            host.append(row);
        });
        if (cart.size === 0) host.innerHTML = '<div class="empty-cart">الطلب فارغ<br><small>اختر المنتجات للبدء.</small></div>';
        totalLabel.textContent = `${amount(total)} ج.م`;
        saleForm.querySelector('[data-cart-inputs]').innerHTML = [...cart.entries()].map(([id, item]) => `<input type="hidden" name="items[${id}][product_id]" value="${id}"><input type="hidden" name="items[${id}][quantity]" value="${item.quantity}">`).join('');
        sessionStorage.setItem('cafe-sale-cart', JSON.stringify([...cart.entries()]));
    };

    const change = (id, difference) => {
        const item = cart.get(id);
        item.quantity += difference;
        if (item.quantity < 1) cart.delete(id);
        render();
    };

    document.querySelectorAll('[data-add-product]').forEach(button => button.addEventListener('click', () => {
        const id = button.dataset.id;
        const item = cart.get(id) || { name: button.dataset.name, price: Number(button.dataset.price), quantity: 0 };
        item.quantity += 1;
        cart.set(id, item);
        render();
    }));

    document.querySelector('[data-clear-cart]')?.addEventListener('click', () => { cart.clear(); render(); });
    document.querySelector('[data-product-search]')?.addEventListener('input', event => {
        const query = event.target.value.trim().toLocaleLowerCase();
        document.querySelectorAll('[data-add-product]').forEach(button => { button.hidden = !button.dataset.name.toLocaleLowerCase().includes(query); });
    });
    render();
}

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
