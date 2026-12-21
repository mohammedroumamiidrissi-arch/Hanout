<script setup>
import { ref, watch, onMounted, onBeforeUnmount } from 'vue';
import { useT } from '../composables/useT';

// A real 3D carousel of product cards (Three.js, lazy-loaded). Each product
// is drawn to a canvas — image, name, price — then mapped onto a plane that
// rotates around a ring. Loaded as a separate cached chunk so the initial
// page bundle stays light.
const props = defineProps({
    products: { type: Array, default: () => [] },
    phase: { type: String, default: 'brand' }, // 'brand' | 'showcase' | 'reveal'
});

const { t } = useT();
const host = ref(null);

let THREE = null;
let renderer = null;
let scene = null;
let camera = null;
let group = null;
let raf = 0;
let startTime = 0;
let disposed = false;
let built = false;

const cards = [];
let radius = 4;
let spinVel = 0;
let scaleCur = 0.2;
let opacityCur = 0;

// ---- canvas card art ----
function roundRect(ctx, x, y, w, h, r) {
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.arcTo(x + w, y, x + w, y + h, r);
    ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r);
    ctx.arcTo(x, y, x + w, y, r);
    ctx.closePath();
}

function drawImageCover(ctx, img, x, y, w, h) {
    const ir = img.width / img.height;
    const tr = w / h;
    let sw, sh, sx, sy;
    if (ir > tr) { sh = img.height; sw = sh * tr; sx = (img.width - sw) / 2; sy = 0; }
    else { sw = img.width; sh = sw / tr; sx = 0; sy = (img.height - sh) / 2; }
    ctx.drawImage(img, sx, sy, sw, sh, x, y, w, h);
}

function ellipsize(ctx, text, maxW) {
    if (ctx.measureText(text).width <= maxW) return text;
    let s = text;
    while (s.length > 1 && ctx.measureText(s + '…').width > maxW) s = s.slice(0, -1);
    return s + '…';
}

function drawCard(ctx, p, img) {
    const W = 512, H = 680;
    ctx.clearRect(0, 0, W, H);

    // White card with soft shadow
    ctx.save();
    ctx.shadowColor = 'rgba(0,0,0,0.45)';
    ctx.shadowBlur = 40;
    ctx.shadowOffsetY = 16;
    roundRect(ctx, 30, 26, W - 60, H - 60, 40);
    ctx.fillStyle = '#ffffff';
    ctx.fill();
    ctx.restore();

    // Image area (square, rounded)
    const ix = 58, iy = 56, iw = W - 116, ih = W - 116;
    ctx.save();
    roundRect(ctx, ix, iy, iw, ih, 26);
    ctx.clip();
    if (img) {
        drawImageCover(ctx, img, ix, iy, iw, ih);
    } else {
        const g = ctx.createLinearGradient(ix, iy, ix + iw, iy + ih);
        g.addColorStop(0, '#f1f5f9');
        g.addColorStop(1, '#e2e8f0');
        ctx.fillStyle = g;
        ctx.fillRect(ix, iy, iw, ih);
    }
    ctx.restore();

    const textY = iy + ih + 30;
    ctx.textBaseline = 'top';

    // Name
    ctx.fillStyle = '#111827';
    ctx.font = '600 34px Inter, Cairo, system-ui, sans-serif';
    ctx.fillText(ellipsize(ctx, String(p.name || ''), W - 120), 58, textY);

    // Price + currency
    const price = Number(p.price).toFixed(2);
    ctx.fillStyle = '#ed4322';
    ctx.font = '800 46px Inter, Cairo, system-ui, sans-serif';
    ctx.fillText(price, 58, textY + 46);
    const pw = ctx.measureText(price).width;
    ctx.fillStyle = '#6b7280';
    ctx.font = '600 26px Inter, Cairo, system-ui, sans-serif';
    ctx.fillText(' ' + t('common.currency'), 58 + pw + 8, textY + 64);
}

function makeCard(product) {
    const canvas = document.createElement('canvas');
    canvas.width = 512;
    canvas.height = 680;
    const ctx = canvas.getContext('2d');
    drawCard(ctx, product, null);

    const tex = new THREE.CanvasTexture(canvas);
    tex.colorSpace = THREE.SRGBColorSpace;
    tex.anisotropy = renderer.capabilities.getMaxAnisotropy();

    const url = product.image_url || product.image;
    if (url) {
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => { if (!disposed) { drawCard(ctx, product, img); tex.needsUpdate = true; } };
        img.onerror = () => { /* keep placeholder */ };
        img.src = url;
    }

    const geo = new THREE.PlaneGeometry(2.0, 2.65);
    const mat = new THREE.MeshBasicMaterial({
        map: tex,
        transparent: true,
        opacity: 0,
        depthWrite: false,
    });
    const mesh = new THREE.Mesh(geo, mat);
    mesh.userData.tex = tex;
    return mesh;
}

function buildCards() {
    if (built || !THREE || !scene || !props.products.length) return;
    built = true;

    const n = props.products.length;
    radius = 2.6 + n * 0.34;

    props.products.forEach((p, i) => {
        const angle = (i / n) * Math.PI * 2;
        const mesh = makeCard(p);
        mesh.position.set(Math.sin(angle) * radius, 0, Math.cos(angle) * radius);
        mesh.rotation.y = angle; // face radially outward
        mesh.userData.baseY = 0;
        mesh.userData.seed = i;
        group.add(mesh);
        cards.push(mesh);
    });

    camera.position.set(0, 0.5, radius + 4.8);
    camera.lookAt(0, group.position.y, 0);
}

function onResize() {
    if (!renderer || !camera || !host.value) return;
    const w = host.value.clientWidth || window.innerWidth;
    const h = host.value.clientHeight || window.innerHeight;
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    renderer.setSize(w, h, false);
}

function tick(now) {
    if (disposed) return;
    if (!startTime) startTime = now;
    const elapsed = (now - startTime) / 1000;

    // Spin: idle in brand, steady in showcase, fast on reveal.
    const targetVel = props.phase === 'reveal' ? 0.055 : props.phase === 'showcase' ? 0.013 : 0.004;
    spinVel += (targetVel - spinVel) * 0.05;
    if (group) group.rotation.y += spinVel;

    // Grow in, then push toward the camera + fade on reveal.
    const sTarget = props.phase === 'brand' ? 0.2 : 1;
    scaleCur += (sTarget - scaleCur) * 0.08;
    const oTarget = props.phase === 'reveal' ? 0 : 1;
    opacityCur += (oTarget - opacityCur) * 0.08;
    const zTarget = props.phase === 'reveal' ? 5 : 0;

    if (group) {
        group.scale.setScalar(scaleCur);
        group.position.z += (zTarget - group.position.z) * 0.06;
    }

    cards.forEach((c) => {
        c.material.opacity = opacityCur;
        c.position.y = c.userData.baseY + Math.sin(elapsed * 1.4 + c.userData.seed) * 0.07;
    });

    renderer.render(scene, camera);
    raf = requestAnimationFrame(tick);
}

async function init() {
    THREE = await import('three');
    if (disposed || !host.value) return;

    const w = host.value.clientWidth || window.innerWidth;
    const h = host.value.clientHeight || window.innerHeight;

    scene = new THREE.Scene();
    camera = new THREE.PerspectiveCamera(45, w / h, 0.1, 100);
    camera.position.set(0, 0.5, 9);

    renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.setSize(w, h, false);
    renderer.setClearColor(0x000000, 0);
    host.value.appendChild(renderer.domElement);

    group = new THREE.Group();
    group.position.y = -0.2;
    scene.add(group);

    buildCards();
    window.addEventListener('resize', onResize);
    raf = requestAnimationFrame(tick);
}

onMounted(() => {
    const reduce = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    if (reduce) return;
    init().catch(() => { /* no webgl — intro still works without the carousel */ });
});

watch(() => props.products, () => buildCards(), { deep: true });

onBeforeUnmount(() => {
    disposed = true;
    cancelAnimationFrame(raf);
    window.removeEventListener('resize', onResize);
    cards.forEach((c) => {
        c.geometry.dispose();
        c.userData.tex?.dispose();
        c.material.dispose();
    });
    cards.length = 0;
    if (renderer) {
        renderer.dispose();
        renderer.forceContextLoss?.();
        renderer.domElement?.remove();
    }
    scene = camera = group = renderer = null;
});
</script>

<template>
    <div ref="host" class="carousel" aria-hidden="true"></div>
</template>

<style scoped>
.carousel {
    position: absolute;
    inset: 0;
    z-index: 4;
    pointer-events: none;
}
.carousel :deep(canvas) {
    width: 100% !important;
    height: 100% !important;
    display: block;
}
</style>
