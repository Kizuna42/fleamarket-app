'use strict';

const notice = document.getElementById('notice');
let timer;
function announce(text) {
    clearTimeout(timer);
    notice.hidden = false;
    notice.textContent = text;
    timer = setTimeout(() => { notice.hidden = true; }, 3500);
}

async function post(url, data) {
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        mode: 'same-origin',
        headers: { Accept: 'application/json' },
        body: data,
    });
    if ([401, 419].includes(response.status)) throw new Error('再ログインしてからお試しください。');
    const payload = await response.json().catch(() => null);
    if (!response.ok || !payload) {
        const message = [403, 422, 503].includes(response.status) && (payload?.error || payload?.message);
        throw new Error(message || '処理を確認できません。再読み込みしてご確認ください。');
    }
    return payload;
}

for (const form of document.querySelectorAll('[data-like]')) {
    form.addEventListener('submit', async event => {
        if (!window.fetch) return;
        event.preventDefault();
        const button = form.querySelector('button');
        if (button.disabled) return;
        button.disabled = true;
        try {
            const update = await post(form.action, new FormData(form));
            if (!update.is_liked && new URL(location.href).searchParams.get('tab') === 'mylist') {
                location.reload();
                return;
            }
            button.classList.toggle('liked', update.is_liked);
            button.setAttribute('aria-pressed', String(update.is_liked));
            const counter = (form.closest('li') || form).querySelector('[data-count]');
            if (counter) {
                counter.textContent = update.likes_count;
                if (form.closest('li')) counter.parentElement.hidden = !update.likes_count;
            }
            announce(update.is_liked ? 'マイリストに追加しました' : 'マイリストから外しました');
        } catch (error) {
            announce(error instanceof TypeError ? '通信できません。商品を再読み込みしてください。' : error.message);
        } finally {
            button.disabled = false;
        }
    });
}

for (const field of document.querySelectorAll('.picker input[type=file]')) {
    const preview = field.parentNode.querySelector('img');
    let local;
    field.addEventListener('change', () => {
        if (local) URL.revokeObjectURL(local);
        field.setCustomValidity('');
        preview.hidden = true;
        const file = field.files[0];
        if (!file) return;
        if (!['image/jpeg', 'image/png', 'image/gif'].includes(file.type) || file.size > 2097152) {
            field.setCustomValidity('2MBまでのJPEG・PNG・GIF画像を選択してください。');
            field.reportValidity();
            return;
        }
        local = URL.createObjectURL(file);
        preview.src = local;
        preview.hidden = false;
    });
}

for (const image of document.querySelectorAll('.photo img, .review-item img')) {
    const fallback = () => {
        image.hidden = true;
        const label = document.createElement('span');
        label.className = 'placeholder';
        label.textContent = '画像を表示できません';
        image.after(label);
    };
    if (image.complete && !image.naturalWidth) fallback();
    else image.addEventListener('error', fallback, { once: true });
}

const order = document.querySelector('[data-order]');
if (order) {
    const action = document.getElementById('place-order');
    const selected = document.getElementById('selected-payment');
    const error = document.getElementById('order-error');
    const isCard = () => order.elements.payment_method.value === 'credit_card';
    let saving = Promise.resolve();
    let working = false;
    order.addEventListener('change', event => {
        if (event.target.name !== 'payment_method') return;
        selected.textContent = event.target.dataset.label;
        error.textContent = '';
        if (action) action.textContent = isCard() ? 'カードのテスト画面へ' : 'デモ注文を確定する';
        const data = new FormData(order);
        saving = saving.then(() => post(order.dataset.paymentUrl, data)).catch(() => {
            error.textContent = '選択を保存できませんでした。画面を離れるときは再度ご確認ください。';
        });
    });
    order.addEventListener('submit', async event => {
        if (!action || working) {
            event.preventDefault();
            return;
        }
        working = true;
        action.disabled = true;
        if (!isCard()) return;
        event.preventDefault();
        const data = new FormData(order);
        const methods = order.querySelector('.methods');
        methods.disabled = true;
        try {
            await saving;
            const route = JSON.parse(document.getElementById('checkout-route').textContent);
            const payload = await post(route, data);
            const target = new URL(payload.url);
            if (target.origin !== 'https://checkout.stripe.com') throw new Error('決済先を確認できません。');
            location.assign(target.href);
        } catch (issue) {
            error.textContent = issue instanceof TypeError ? '決済画面に接続できません。' : issue.message;
            action.disabled = false;
            methods.disabled = false;
            working = false;
        }
    });
    window.addEventListener('pageshow', () => {
        if (action) action.disabled = false;
        order.querySelector('.methods').disabled = false;
        working = false;
    });
}
