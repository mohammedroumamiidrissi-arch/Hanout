function ensureTag(selector, attrs) {
    let el = document.head.querySelector(selector);
    if (!el) {
        el = document.createElement('meta');
        Object.entries(attrs).forEach(([k, v]) => {
            if (k !== 'content') el.setAttribute(k, v);
        });
        document.head.appendChild(el);
    }
    return el;
}

function setMetaName(name, content) {
    const el = ensureTag(`meta[name="${name}"]`, { name });
    el.setAttribute('content', content ?? '');
}

function setMetaProperty(prop, content) {
    const el = ensureTag(`meta[property="${prop}"]`, { property: prop });
    el.setAttribute('content', content ?? '');
}

function setCanonical(url) {
    let el = document.head.querySelector('link[rel="canonical"]');
    if (!el) {
        el = document.createElement('link');
        el.setAttribute('rel', 'canonical');
        document.head.appendChild(el);
    }
    el.setAttribute('href', url);
}

const JSONLD_ID = 'app-jsonld';

function setJsonLd(data) {
    let el = document.getElementById(JSONLD_ID);
    if (!data) {
        if (el) el.remove();
        return;
    }
    if (!el) {
        el = document.createElement('script');
        el.type = 'application/ld+json';
        el.id = JSONLD_ID;
        document.head.appendChild(el);
    }
    el.textContent = JSON.stringify(data);
}

/**
 * Update <head> tags. Pass only what you want changed; leave the rest alone.
 *
 * Example:
 *   setMeta({
 *     title: 'Boissons | Hanout',
 *     description: '...',
 *     robots: 'index, follow',
 *     og: { title: '...', description: '...', image: '...' },
 *     jsonLd: { '@context': 'https://schema.org', '@type': 'LocalBusiness', ... },
 *   });
 */
export function setMeta(opts = {}) {
    if (opts.title !== undefined) {
        document.title = opts.title;
        setMetaProperty('og:title', opts.title);
        setMetaName('twitter:title', opts.title);
    }
    if (opts.description !== undefined) {
        setMetaName('description', opts.description);
        setMetaProperty('og:description', opts.description);
        setMetaName('twitter:description', opts.description);
    }
    if (opts.robots !== undefined) {
        setMetaName('robots', opts.robots);
    }
    if (opts.canonical !== undefined) {
        setCanonical(opts.canonical);
        setMetaProperty('og:url', opts.canonical);
    }
    if (opts.image !== undefined) {
        setMetaProperty('og:image', opts.image);
        setMetaName('twitter:image', opts.image);
    }
    if (opts.jsonLd !== undefined) {
        setJsonLd(opts.jsonLd);
    }
}

export function clearJsonLd() {
    setJsonLd(null);
}
