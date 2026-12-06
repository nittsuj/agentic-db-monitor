/**
 * Short confirmations after an action, e.g. "Threshold disimpan". Livewire
 * components send them with $this->toast(), which dispatches a `toast` event
 * on window. A toast stays 4 seconds, or 7 for errors, and can be dismissed.
 */
const ICONS = { ok: 'i-check', error: 'i-alert', info: 'i-info' };

export function showToast({ message, tone = 'ok' }) {
    const box = document.getElementById('toasts');

    if (!box || !message) {
        return;
    }

    const toast = document.createElement('div');
    toast.className = `toast ${tone}`;
    toast.setAttribute('role', tone === 'error' ? 'alert' : 'status');

    const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    icon.setAttribute('class', 'od-icon');
    const use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
    use.setAttribute('href', `#${ICONS[tone] ?? ICONS.info}`);
    icon.appendChild(use);

    const text = document.createElement('span');
    text.textContent = message;

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'toast-close';
    close.setAttribute('aria-label', 'Tutup');
    close.textContent = '×';

    toast.append(icon, text, close);
    box.appendChild(toast);

    const remove = () => toast.remove();
    close.addEventListener('click', remove);
    setTimeout(remove, tone === 'error' ? 7000 : 4000);
}

window.addEventListener('toast', (event) => showToast(event.detail ?? {}));
