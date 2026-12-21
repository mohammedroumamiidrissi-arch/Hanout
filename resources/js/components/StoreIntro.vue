<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import Icon from './Icon.vue';
import IntroCarousel from './IntroCarousel.vue';
import api from '../api';
import { useT } from '../composables/useT';
import { useIntroStore } from '../stores/intro';

const { t } = useT();
const intro = useIntroStore();

// Plays once per browser session so it wows on entry without nagging on
// every navigation back to the storefront.
const SEEN_KEY = 'hanout_intro_seen';

const show = ref(false);
const phase = ref('brand'); // 'brand' → 'showcase' → 'reveal'
const showcase = ref([]);

const showConfetti = computed(() => phase.value === 'showcase' || phase.value === 'reveal');

let cancelled = false;
const timers = [];

// Client-only decorative randomness — fine to use Math.random here.
const rand = (min, max) => min + Math.random() * (max - min);

const bokeh = Array.from({ length: 16 }, (_, i) => ({
    id: i,
    left: Math.round(rand(0, 100)),
    size: Math.round(rand(6, 26)),
    delay: +rand(0, 5).toFixed(2),
    duration: +rand(7, 14).toFixed(2),
    opacity: +rand(0.12, 0.5).toFixed(2),
}));

const CONFETTI_COLORS = ['#ff5a3c', '#ff9f45', '#ffffff', '#fde047', '#c44cff', '#ff85a1', '#ffd1a3'];
const confetti = Array.from({ length: 34 }, (_, i) => ({
    id: i,
    left: Math.round(rand(0, 100)),
    color: CONFETTI_COLORS[i % CONFETTI_COLORS.length],
    delay: +rand(0, 0.7).toFixed(2),
    duration: +rand(1.4, 2.8).toFixed(2),
    rotate: Math.round(rand(0, 360)),
    drift: Math.round(rand(-60, 60)),
    w: Math.round(rand(5, 11)),
    h: Math.round(rand(8, 18)),
    round: Math.random() > 0.6,
}));

function wait(ms) {
    return new Promise((resolve) => {
        timers.push(setTimeout(resolve, ms));
    });
}

function finish() {
    if (!show.value) return;
    show.value = false;
    intro.end();
    document.body.style.overflow = '';
    try { sessionStorage.setItem(SEEN_KEY, '1'); } catch (e) { /* private mode */ }
}

function skip() {
    cancelled = true;
    timers.forEach(clearTimeout);
    timers.length = 0;
    phase.value = 'reveal';
    timers.push(setTimeout(finish, 950));
}

// A handful of real products fly into the center like a presentation reel.
// Image-bearing products go first; capped so the fan stays clean.
async function loadShowcase() {
    try {
        const req = api.get('/products', { params: { per_page: 8 } }).then((r) => {
            const list = r.data?.data ?? r.data ?? [];
            showcase.value = [...list]
                .sort((a, b) => Number(!!(b.image_url || b.image)) - Number(!!(a.image_url || a.image)))
                .slice(0, 5);
        });
        // Don't let a slow API hold the curtain — proceed after 800ms regardless.
        await Promise.race([req, wait(800)]);
    } catch (e) { /* showcase is optional eye-candy */ }
}

onMounted(async () => {
    const reduce = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

    let seen = false;
    try { seen = sessionStorage.getItem(SEEN_KEY) === '1'; } catch (e) { /* private mode */ }

    if (seen || reduce) {
        if (reduce) { try { sessionStorage.setItem(SEEN_KEY, '1'); } catch (e) { /* noop */ } }
        return;
    }

    show.value = true;
    phase.value = 'brand';
    intro.start();
    document.body.style.overflow = 'hidden';

    await loadShowcase();
    if (cancelled || !show.value) return;

    await wait(750); // let the brand reveal breathe
    if (cancelled || !show.value) return;

    if (showcase.value.length) {
        phase.value = 'showcase';
        await wait(1800); // the presentation moment
        if (cancelled || !show.value) return;
    }

    phase.value = 'reveal';
    await wait(950); // shutter rolls up
    finish();
});

onBeforeUnmount(() => {
    cancelled = true;
    timers.forEach(clearTimeout);
    document.body.style.overflow = '';
});
</script>

<template>
    <div
        v-if="show"
        class="intro"
        :class="{ 'intro--leaving': phase === 'reveal' }"
        role="dialog"
        aria-modal="true"
        :aria-label="t('intro.opening')"
    >
        <!-- Shutter panel: holds the reveal, then rolls up off-screen -->
        <div class="shutter">
            <!-- Living aurora background -->
            <div class="aurora" aria-hidden="true"></div>
            <div class="shutter-ridges" aria-hidden="true"></div>

            <!-- Ambient blurred glows (echo the hero) -->
            <div class="glow glow--a" aria-hidden="true"></div>
            <div class="glow glow--b" aria-hidden="true"></div>

            <!-- Drifting bokeh particles -->
            <span
                v-for="b in bokeh"
                :key="'b' + b.id"
                class="bokeh"
                aria-hidden="true"
                :style="{
                    left: b.left + '%',
                    width: b.size + 'px',
                    height: b.size + 'px',
                    opacity: b.opacity,
                    animationDelay: b.delay + 's',
                    animationDuration: b.duration + 's',
                }"
            ></span>

            <!-- Spotlight beam for the showcase -->
            <div class="spotlight" :class="{ on: phase === 'showcase' }" aria-hidden="true"></div>

            <!-- Confetti celebration during the grand opening -->
            <div v-if="showConfetti" :key="phase" class="confetti-layer" aria-hidden="true">
                <span
                    v-for="c in confetti"
                    :key="'c' + c.id"
                    class="confetti"
                    :class="{ round: c.round }"
                    :style="{
                        left: c.left + '%',
                        width: c.w + 'px',
                        height: c.h + 'px',
                        background: c.color,
                        animationDelay: c.delay + 's',
                        animationDuration: c.duration + 's',
                        '--drift': c.drift + 'px',
                        '--rot': c.rotate + 'deg',
                    }"
                ></span>
            </div>

            <!-- Floating sparkles -->
            <span class="spark spark--1" aria-hidden="true"><Icon name="sparkles" :size="20" /></span>
            <span class="spark spark--2" aria-hidden="true"><Icon name="sparkles" :size="14" /></span>
            <span class="spark spark--3" aria-hidden="true"><Icon name="sparkles" :size="26" /></span>
            <span class="spark spark--4" aria-hidden="true"><Icon name="sparkles" :size="16" /></span>

            <!-- Cinematic vignette framing -->
            <div class="vignette" aria-hidden="true"></div>

            <!-- Letterbox bars -->
            <div class="bars bars--top" aria-hidden="true"></div>
            <div class="bars bars--bottom" aria-hidden="true"></div>

            <!-- Brand block (lifts to the top once the showcase starts) -->
            <div class="brandblock" :class="{ compact: phase !== 'brand' }">
                <div class="logo-wrap">
                    <span class="shock" aria-hidden="true"></span>
                    <span class="ring ring--1" aria-hidden="true"></span>
                    <span class="ring ring--2" aria-hidden="true"></span>
                    <div class="logo">
                        <Icon name="storefront" :size="52" class="text-white" />
                    </div>
                </div>

                <p class="welcome">{{ t('intro.welcome') }}</p>
                <h1 class="wordmark">
                    <span
                        v-for="(ch, idx) in 'Hanout'"
                        :key="idx"
                        :style="{ animationDelay: (0.35 + idx * 0.07) + 's' }"
                    >{{ ch }}</span>
                </h1>
                <p class="tagline">{{ t('header.tagline') }}</p>

                <div class="bar" aria-hidden="true"><span class="bar-fill"></span></div>
            </div>

            <!-- Product showcase — real 3D rotating carousel (Three.js) -->
            <IntroCarousel :products="showcase" :phase="phase" />

            <p class="caption" :class="{ show: phase === 'showcase' }">{{ t('intro.showcase') }}</p>

            <!-- Reveal flash + light sweep -->
            <div class="flash" aria-hidden="true"></div>
            <div class="sweep" aria-hidden="true"></div>

            <button type="button" class="skip" @click="skip">
                {{ t('intro.skip') }}
                <Icon name="arrowRight" :size="14" class="rtl-flip" />
            </button>
        </div>
    </div>
</template>

<style scoped>
.intro {
    position: fixed;
    inset: 0;
    z-index: 100;
    overflow: hidden;
}

/* ---- Shutter ---- */
.shutter {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    background: radial-gradient(130% 100% at 50% 22%, #ff9f45 0%, #ff5a3c 42%, #8a16c4 100%);
    transform: translateY(0);
    transform-origin: top center;
    will-change: transform;
}
.intro--leaving .shutter {
    transform: translateY(-101%);
    transition: transform 0.95s cubic-bezier(0.7, 0, 0.3, 1);
}

.aurora {
    position: absolute;
    inset: -25%;
    background: conic-gradient(from 0deg at 50% 50%,
        #ff5a3c, #ff9f45, #c44cff, #ff7551, #ed4322, #ff5a3c);
    filter: blur(90px);
    opacity: 0.45;
    animation: auroraSpin 26s linear infinite;
    pointer-events: none;
}

/* Subtle metal-shutter ridges for the "shop opening" feel */
.shutter-ridges {
    position: absolute;
    inset: 0;
    background-image: repeating-linear-gradient(
        180deg,
        rgba(255, 255, 255, 0.05) 0px,
        rgba(255, 255, 255, 0.05) 1px,
        rgba(0, 0, 0, 0.06) 5px,
        rgba(0, 0, 0, 0.06) 11px
    );
    mix-blend-mode: overlay;
    pointer-events: none;
}

.glow {
    position: absolute;
    border-radius: 9999px;
    filter: blur(64px);
    pointer-events: none;
    z-index: 1;
}
.glow--a { top: -6rem; right: -6rem; width: 22rem; height: 22rem; background: rgba(255, 255, 255, 0.1); }
.glow--b { bottom: -7rem; left: -7rem; width: 24rem; height: 24rem; background: rgba(196, 76, 255, 0.4); }

.bokeh {
    position: absolute;
    bottom: -8%;
    border-radius: 9999px;
    background: radial-gradient(circle at 35% 35%, rgba(255, 255, 255, 0.9), rgba(187, 247, 208, 0.3));
    filter: blur(0.5px);
    animation-name: drift;
    animation-timing-function: ease-in-out;
    animation-iteration-count: infinite;
    pointer-events: none;
    z-index: 1;
}

.spotlight {
    position: absolute;
    top: 0;
    left: 50%;
    transform: translateX(-50%);
    width: 130%;
    height: 95%;
    background: radial-gradient(60% 75% at 50% 0%, rgba(255, 255, 255, 0.14), transparent 70%);
    opacity: 0;
    transition: opacity 0.6s ease;
    pointer-events: none;
    z-index: 2;
}
.spotlight.on { opacity: 1; }

.vignette {
    position: absolute;
    inset: 0;
    background: radial-gradient(circle at 50% 42%, transparent 52%, rgba(0, 0, 0, 0.38) 100%);
    pointer-events: none;
    z-index: 2;
}

/* ---- Letterbox cinematic bars ---- */
.bars {
    position: absolute;
    left: 0;
    right: 0;
    height: clamp(2.5rem, 8vh, 5rem);
    background: rgba(0, 0, 0, 0.82);
    z-index: 6;
    pointer-events: none;
}
.bars--top { top: 0; transform: translateY(-100%); animation: barInTop 0.7s cubic-bezier(0.22, 1, 0.36, 1) 0.1s both; }
.bars--bottom { bottom: 0; transform: translateY(100%); animation: barInBottom 0.7s cubic-bezier(0.22, 1, 0.36, 1) 0.1s both; }
.intro--leaving .bars--top { animation: barInTop 0.55s ease-in reverse both; }
.intro--leaving .bars--bottom { animation: barInBottom 0.55s ease-in reverse both; }

.sweep {
    position: absolute;
    inset: 0;
    z-index: 7;
    opacity: 0;
    background: linear-gradient(115deg, transparent 40%, rgba(255, 255, 255, 0.5) 50%, transparent 60%);
    background-size: 300% 100%;
    pointer-events: none;
}
.intro--leaving .sweep { animation: sweepCross 0.9s ease-out both; }

/* ---- Confetti ---- */
.confetti-layer { position: absolute; inset: 0; z-index: 5; pointer-events: none; }
.confetti {
    position: absolute;
    top: -8%;
    border-radius: 2px;
    animation-name: confettiFall;
    animation-timing-function: cubic-bezier(0.4, 0.1, 0.7, 1);
    animation-iteration-count: 1;
    animation-fill-mode: both;
}
.confetti.round { border-radius: 9999px; }

/* ---- Brand block ---- */
.brandblock {
    position: relative;
    z-index: 3;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 1.5rem;
    transition: transform 0.7s cubic-bezier(0.22, 1, 0.36, 1);
}
.brandblock.compact { transform: translateY(-34vh) scale(0.6); }
.brandblock.compact .welcome,
.brandblock.compact .tagline,
.brandblock.compact .bar { opacity: 0; }
.intro--leaving .brandblock { opacity: 0; transition: transform 0.7s ease, opacity 0.4s ease; }

.logo-wrap {
    position: relative;
    display: grid;
    place-items: center;
    margin-bottom: 1.5rem;
}
.logo {
    position: relative;
    z-index: 2;
    width: 6rem;
    height: 6rem;
    border-radius: 1.75rem;
    display: grid;
    place-items: center;
    overflow: hidden;
    background: linear-gradient(135deg, #ff9f45, #ff5a3c);
    box-shadow: 0 0 0 1px rgba(255, 255, 255, 0.25), 0 20px 45px rgba(0, 0, 0, 0.35);
    animation: pop 0.7s cubic-bezier(0.34, 1.56, 0.64, 1) both, glow 2.4s ease-in-out 0.7s infinite;
}
/* Glare sweeping across the logo tile */
.logo::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(115deg, transparent 38%, rgba(255, 255, 255, 0.6) 50%, transparent 62%);
    background-size: 250% 100%;
    animation: glare 2.8s ease-in-out 1s infinite;
}
.shock {
    position: absolute;
    width: 6rem;
    height: 6rem;
    border-radius: 9999px;
    border: 2px solid rgba(255, 255, 255, 0.45);
    animation: shock 1s ease-out 0.15s both;
}
.ring {
    position: absolute;
    width: 6rem;
    height: 6rem;
    border-radius: 9999px;
    border: 2px solid rgba(255, 255, 255, 0.55);
    animation: ripple 2.2s ease-out infinite;
}
.ring--2 { animation-delay: 1.1s; }

.welcome {
    color: rgba(255, 255, 255, 0.82);
    font-size: 0.8rem;
    letter-spacing: 0.22em;
    text-transform: uppercase;
    font-weight: 600;
    margin-bottom: 0.35rem;
    transition: opacity 0.4s ease;
    animation: rise 0.6s ease-out 0.25s both;
}
.wordmark {
    display: flex;
    font-size: clamp(2.75rem, 12vw, 4.5rem);
    font-weight: 800;
    line-height: 1;
    letter-spacing: -0.02em;
}
.wordmark span {
    display: inline-block;
    background: linear-gradient(100deg, #ffffff 30%, #ffd1a3 50%, #ffffff 70%);
    background-size: 220% 100%;
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    animation: letterPop 0.6s cubic-bezier(0.34, 1.56, 0.64, 1) both, shimmer 2.6s linear 1s infinite;
}
.tagline {
    color: rgba(255, 255, 255, 0.78);
    font-size: 0.95rem;
    margin-top: 0.6rem;
    transition: opacity 0.4s ease;
    animation: rise 0.6s ease-out 0.5s both;
}

.bar {
    margin-top: 1.6rem;
    width: 11rem;
    max-width: 60vw;
    height: 3px;
    border-radius: 9999px;
    background: rgba(255, 255, 255, 0.2);
    overflow: hidden;
    transition: opacity 0.4s ease;
    animation: rise 0.6s ease-out 0.6s both;
}
.bar-fill {
    display: block;
    height: 100%;
    width: 100%;
    border-radius: inherit;
    background: linear-gradient(90deg, #ffffff, #ffd1a3);
    transform-origin: left center;
    animation: load 1.7s cubic-bezier(0.4, 0, 0.2, 1) 0.4s forwards;
}
[dir="rtl"] .bar-fill { transform-origin: right center; }

.caption {
    position: absolute;
    bottom: 18%;
    left: 0;
    right: 0;
    text-align: center;
    z-index: 5;
    color: #fff;
    font-size: 0.95rem;
    font-weight: 600;
    letter-spacing: 0.06em;
    text-shadow: 0 2px 12px rgba(0, 0, 0, 0.4);
    opacity: 0;
    transform: translateY(14px);
    transition: opacity 0.5s ease 0.4s, transform 0.5s ease 0.4s;
    pointer-events: none;
}
.caption.show { opacity: 1; transform: translateY(0); }

.spark {
    position: absolute;
    color: rgba(255, 255, 255, 0.85);
    z-index: 2;
    animation: float 3.2s ease-in-out infinite, twinkle 2.4s ease-in-out infinite;
}
.spark--1 { top: 18%; left: 16%; animation-delay: 0s, 0.2s; }
.spark--2 { top: 26%; right: 18%; animation-delay: 0.6s, 0.9s; }
.spark--3 { bottom: 22%; left: 22%; animation-delay: 0.3s, 1.2s; }
.spark--4 { bottom: 28%; right: 20%; animation-delay: 0.9s, 0.5s; }

.flash {
    position: absolute;
    inset: 0;
    z-index: 7;
    background: radial-gradient(circle at 50% 45%, #ffffff, rgba(255, 255, 255, 0) 60%);
    opacity: 0;
    pointer-events: none;
}
.intro--leaving .flash { animation: flash 0.95s ease-out both; }

.skip {
    position: absolute;
    bottom: 1.5rem;
    right: 1.5rem;
    z-index: 8;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.45rem 0.9rem;
    border-radius: 9999px;
    font-size: 0.8rem;
    font-weight: 600;
    color: #fff;
    background: rgba(255, 255, 255, 0.14);
    border: 1px solid rgba(255, 255, 255, 0.25);
    backdrop-filter: blur(4px);
    transition: background 0.2s ease;
    animation: rise 0.6s ease-out 0.8s both;
}
.skip:hover { background: rgba(255, 255, 255, 0.26); }
[dir="rtl"] .skip { right: auto; left: 1.5rem; }

/* ---- Keyframes ---- */
@keyframes auroraSpin {
    0%   { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
@keyframes pop {
    0%   { transform: scale(0.4) translateY(18px); opacity: 0; }
    60%  { transform: scale(1.08); opacity: 1; }
    100% { transform: scale(1); }
}
@keyframes glow {
    0%, 100% { box-shadow: 0 0 0 1px rgba(255,255,255,0.22), 0 0 24px rgba(255,90,60,0.4), 0 20px 45px rgba(0,0,0,0.35); }
    50%      { box-shadow: 0 0 0 1px rgba(255,255,255,0.32), 0 0 48px rgba(255,159,69,0.6), 0 20px 45px rgba(0,0,0,0.35); }
}
@keyframes shock {
    0%   { transform: scale(0.6); opacity: 0.9; }
    100% { transform: scale(3.4); opacity: 0; }
}
@keyframes ripple {
    0%   { transform: scale(0.85); opacity: 0.7; }
    100% { transform: scale(2.1); opacity: 0; }
}
@keyframes rise {
    0%   { opacity: 0; transform: translateY(22px); }
    100% { opacity: 1; transform: translateY(0); }
}
@keyframes shimmer {
    0%   { background-position: 160% 0; }
    100% { background-position: -160% 0; }
}
@keyframes load {
    0%   { transform: scaleX(0); }
    100% { transform: scaleX(1); }
}
@keyframes float {
    0%, 100% { transform: translateY(0); }
    50%      { transform: translateY(-12px); }
}
@keyframes twinkle {
    0%, 100% { opacity: 0.25; }
    50%      { opacity: 1; }
}
@keyframes drift {
    0%   { transform: translateY(0) translateX(0); opacity: 0; }
    15%  { opacity: 1; }
    85%  { opacity: 1; }
    100% { transform: translateY(-115vh) translateX(20px); opacity: 0; }
}
@keyframes confettiFall {
    0%   { transform: translateY(0) translateX(0) rotate(0deg); opacity: 1; }
    100% { transform: translateY(118vh) translateX(var(--drift)) rotate(var(--rot)); opacity: 0.9; }
}
@keyframes flash {
    0%   { opacity: 0; }
    14%  { opacity: 0.85; }
    100% { opacity: 0; }
}
@keyframes glare {
    0%       { background-position: 170% 0; }
    55%, 100% { background-position: -70% 0; }
}
@keyframes letterPop {
    0%   { opacity: 0; transform: translateY(0.5em) scale(0.5) rotate(-8deg); }
    60%  { opacity: 1; transform: translateY(-0.06em) scale(1.06) rotate(2deg); }
    100% { opacity: 1; transform: translateY(0) scale(1) rotate(0deg); }
}
@keyframes barInTop {
    from { transform: translateY(-100%); }
    to   { transform: translateY(0); }
}
@keyframes barInBottom {
    from { transform: translateY(100%); }
    to   { transform: translateY(0); }
}
@keyframes sweepCross {
    0%   { opacity: 0; background-position: 170% 0; }
    30%  { opacity: 1; }
    100% { opacity: 0; background-position: -70% 0; }
}

@media (prefers-reduced-motion: reduce) {
    .aurora, .bokeh, .confetti, .logo, .logo::after, .ring, .shock, .welcome,
    .wordmark span, .tagline, .bar, .bar-fill, .spark, .skip,
    .flash, .sweep, .bars--top, .bars--bottom {
        animation: none !important;
    }
}
</style>
