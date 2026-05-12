function readWhatsAppNumber() {
    const meta = document.querySelector('meta[name="whatsapp-number"]');
    return (meta?.content || '').replace(/[^\d]/g, '');
}

function formatLine(item, currency, packLabel) {
    const lineTotal = (Number(item.price) * item.quantity).toFixed(2);

    if (item.type === 'offer') {
        const head = `- ${item.quantity}x ${item.name} [${packLabel}] (${lineTotal}${currency})`;
        const sub = (item.bundle_items || [])
            .map((b) => `    • ${b.quantity}x ${b.name}`)
            .join('\n');
        return sub ? `${head}\n${sub}` : head;
    }

    return `- ${item.quantity}x ${item.name} (${lineTotal}${currency})`;
}

export function buildOrderMessage(items, total, opts = {}) {
    const greeting = opts.greeting || 'Hello, I want to order:';
    const totalLabel = opts.totalLabel || 'Total';
    const currency = opts.currency || 'DH';
    const packLabel = opts.packLabel || 'OFFER';
    const lines = items.map((i) => formatLine(i, currency, packLabel)).join('\n');
    return `${greeting}\n${lines}\n${totalLabel}: ${Number(total).toFixed(2)}${currency}`;
}

export function checkoutViaWhatsApp(items, total, opts = {}) {
    if (!items.length) return;

    const number = readWhatsAppNumber();
    const message = buildOrderMessage(items, total, opts);
    const encoded = encodeURIComponent(message);
    const url = number
        ? `https://wa.me/${number}?text=${encoded}`
        : `https://wa.me/?text=${encoded}`;

    window.open(url, '_blank', 'noopener,noreferrer');
}
