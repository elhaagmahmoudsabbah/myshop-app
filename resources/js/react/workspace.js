export const workspaceConfig = window.__CAFE_CONFIG__ || null;

export async function fetchWorkspace() {
    const response = await fetch(workspaceConfig.dataUrl, { headers: { Accept: 'application/json' } });
    if (!response.ok || response.redirected) {
        throw new Error('تعذر تحميل البيانات. سجّل الدخول مجددًا إذا انتهت الجلسة.');
    }
    return response.json();
}

export async function submitWorkspace(action, values, recordId = '') {
    const url = workspaceConfig.urls[action].replace('__id__', encodeURIComponent(recordId));
    const body = new FormData();
    Object.entries(values).forEach(([key, value]) => {
        if (key === 'items') {
            value.forEach((item, index) => {
                body.append('items[' + index + '][product_id]', item.productId);
                body.append('items[' + index + '][quantity]', item.quantity);
            });
        } else if (value !== null && value !== undefined && !(value instanceof File && !value.size)) {
            body.append(key, value);
        }
    });
    if (action === 'toggle') body.append('_method', 'PATCH');
    if (action === 'settings') body.append('_method', 'PUT');
    if (action === 'userUpdate') body.append('_method', 'PATCH');
    if (action === 'userDelete') body.append('_method', 'DELETE');
    const response = await fetch(url, {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
        body,
    });
    if (!response.ok) {
        const error = await response.json().catch(() => ({}));
        throw new Error(Object.values(error.errors || {}).flat()[0] || error.message || 'تعذر حفظ البيانات.');
    }
    if (response.redirected && new URL(response.url).pathname.endsWith('/login')) {
        throw new Error('انتهت الجلسة. سجّل الدخول مجددًا.');
    }
    return fetchWorkspace();
}
