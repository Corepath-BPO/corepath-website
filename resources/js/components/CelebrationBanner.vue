<script setup lang="ts">
import { PartyPopper } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Button } from '@/components/ui/button';
import type { ConfettiRun } from '@/lib/confetti';
import { fiesta } from '@/lib/confetti';

const props = defineProps<{
    /** Only ever the signed-in person's own day — see DashboardController. */
    celebration: { birthday: boolean; anniversaryYears: number | null };
    /** What to call them: the first name the rest of the dashboard uses. */
    name: string;
}>();

/** 1st, 2nd, 3rd, 4th — 11th to 13th are the exceptions, as always. */
const ordinal = (value: number): string => {
    const tens = value % 100;

    if (tens >= 11 && tens <= 13) {
        return `${value}th`;
    }

    return `${value}${['th', 'st', 'nd', 'rd'][value % 10] ?? 'th'}`;
};

/**
 * Both can fall on the same day, and the greeting says so rather than
 * picking one: being hired on your birthday is worth two lines.
 */
const greeting = computed(() => {
    const years = props.celebration.anniversaryYears;

    if (props.celebration.birthday && years !== null) {
        return {
            emoji: '🎂',
            title: `Happy Birthday, ${props.name}!`,
            body: `And happy work anniversary — ${ordinal(years)} year with CorePathBPO today. Two reasons to celebrate.`,
        };
    }

    if (props.celebration.birthday) {
        return {
            emoji: '🎂',
            title: `Happy Birthday, ${props.name}!`,
            body: 'Everyone at CorePathBPO hopes you have a wonderful day.',
        };
    }

    return {
        emoji: '🏆',
        title: `Happy Work Anniversary, ${props.name}!`,
        body:
            years === null
                ? 'Thank you for everything you do here.'
                : `${ordinal(years)} year with CorePathBPO today. Thank you for everything you do here.`,
    };
});

/** Pennant colours, cycled across the bunting. */
const PENNANTS = [
    '#fde047',
    '#fb7185',
    '#4ade80',
    '#38bdf8',
    '#c084fc',
    '#fdba74',
];

/**
 * Enough pennants to cross the widest card. They shrink and wrap out of view
 * on a phone rather than being counted for the viewport.
 */
const bunting = Array.from(
    { length: 18 },
    (_, index) => PENNANTS[index % PENNANTS.length]!,
);

/**
 * One party at a time, and it ends when they leave.
 *
 * Fired on every arrival at the dashboard, not once a day: it is their day
 * all day, and a greeting that pops the first time and then goes quiet reads
 * as the app having forgotten.
 *
 * The run is the handle that makes that safe. Inertia unmounts this component
 * on the next visit, and without stopping it the canvas would carry on
 * throwing confetti over whatever page they went to read.
 */
let run: ConfettiRun | null = null;

/**
 * The trumpeter, on stage only while the confetti is in the air.
 *
 * Teleported to the body rather than left in the card: the banner clips its
 * own overflow to keep the bunting tidy, and a horn that leans out over the
 * page is the whole joke.
 */
const tooting = ref(false);

/**
 * Three horns, one per wave of confetti, splayed as a fanfare: the outer two
 * point away from the middle and the middle one straight up.
 *
 * The angles are on the glyph itself because the emoji is drawn along a
 * diagonal -- bell down-left, mouthpiece up-right -- so every direction here
 * is that diagonal turned, and the mirrored ones face the other way first.
 * The delay is the wave gap in lib/confetti.ts: each horn lands on a burst.
 */
const HORNS = [
    { transform: 'rotate(60deg)', delay: '0s' },
    { transform: 'scaleX(-1) rotate(128deg)', delay: '0.65s' },
    { transform: 'scaleX(-1) rotate(60deg)', delay: '1.3s' },
];

let tootTimer: ReturnType<typeof setTimeout> | null = null;

const reducedMotion = (): boolean =>
    typeof window !== 'undefined' &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const celebrate = (): void => {
    run?.stop();
    run = fiesta();

    if (reducedMotion()) {
        return;
    }

    // Retriggered, not queued: pressing the button again restarts the
    // animation from the top instead of stacking a second horn on the first.
    if (tootTimer !== null) {
        clearTimeout(tootTimer);
    }

    tooting.value = false;

    requestAnimationFrame(() => {
        tooting.value = true;
    });

    tootTimer = setTimeout(() => {
        tooting.value = false;
        tootTimer = null;
        // The last horn lands on the third wave and still has its own turn
        // to play, so the stage outlives the confetti by a beat.
    }, 4200);
};

onMounted(celebrate);

onUnmounted(() => {
    run?.stop();

    if (tootTimer !== null) {
        clearTimeout(tootTimer);
    }
});
</script>

<template>
    <div
        class="celebration relative overflow-hidden rounded-xl p-6 pt-10 text-white shadow-sm"
    >
        <!--
            Every decoration below is aria-hidden. A screen reader should hear
            the greeting, not a recital of party emoji in front of it.
        -->
        <div aria-hidden="true" class="bunting">
            <span
                v-for="(color, index) in bunting"
                :key="index"
                class="pennant"
                :style="{
                    '--pennant-color': color,
                    '--pennant-delay': `${(index % 6) * 0.18}s`,
                }"
            />
        </div>

        <div aria-hidden="true" class="balloons">
            <span class="balloon balloon-a">🎈</span>
            <span class="balloon balloon-b">🎈</span>
            <span class="balloon balloon-c">🎈</span>
        </div>

        <div aria-hidden="true" class="sparkles">
            <span class="sparkle sparkle-a">✨</span>
            <span class="sparkle sparkle-b">🎊</span>
            <span class="sparkle sparkle-c">✨</span>
        </div>

        <div class="relative flex flex-wrap items-center gap-x-5 gap-y-4">
            <div aria-hidden="true" class="medallion">
                {{ greeting.emoji }}
            </div>

            <div class="min-w-0 flex-1">
                <p
                    v-if="celebration.anniversaryYears !== null"
                    class="mb-1 inline-flex items-center rounded-full bg-white/20 px-2.5 py-0.5 text-xs font-bold tracking-wider uppercase ring-1 ring-white/30"
                >
                    {{ celebration.anniversaryYears }}
                    {{ celebration.anniversaryYears === 1 ? 'year' : 'years' }}
                    with us
                </p>
                <h1 class="text-2xl font-bold tracking-tight drop-shadow-sm">
                    {{ greeting.title }}
                </h1>
                <p class="mt-1 text-sm text-white/90">{{ greeting.body }}</p>
            </div>

            <Button
                type="button"
                variant="secondary"
                class="shrink-0 bg-white/20 text-white ring-1 ring-white/30 hover:bg-white/30"
                @click="celebrate()"
            >
                <PartyPopper class="size-4" />
                Celebrate again
            </Button>
        </div>

        <Teleport to="body">
            <div v-if="tooting" aria-hidden="true" class="stage">
                <span class="blast"></span>

                <span v-for="(horn, index) in HORNS" :key="index" class="slot">
                    <span
                        class="trumpet"
                        :style="{ '--horn-delay': horn.delay }"
                    >
                        <span
                            class="horn"
                            :style="{ transform: horn.transform }"
                            >🎺</span
                        >
                    </span>
                </span>
            </div>
        </Teleport>
    </div>
</template>

<style scoped>
/*
 * The card is the decoration: a moving party gradient under bunting, with
 * balloons bobbing behind the greeting. Written in CSS rather than pulled
 * from an animation library -- it is four keyframes, and every one of them
 * stops dead under prefers-reduced-motion at the bottom of this file.
 */
.celebration {
    background: linear-gradient(
        110deg,
        #c026d3,
        #ec4899,
        #f59e0b,
        #ec4899,
        #c026d3
    );
    background-size: 300% 100%;
    animation: party-drift 18s linear infinite;
}

/* The string the pennants hang from, pinned just under the card's top edge. */
.bunting {
    position: absolute;
    inset: 0 0 auto;
    display: flex;
    justify-content: space-between;
    padding: 0 0.5rem;
    border-top: 2px dotted rgb(255 255 255 / 0.55);
}

.pennant {
    display: block;
    width: 0.9rem;
    height: 1.15rem;
    background: var(--pennant-color);
    /* A triangle, hanging point-down from the string. */
    clip-path: polygon(0 0, 100% 0, 50% 100%);
    transform-origin: top center;
    animation: pennant-sway 3.6s ease-in-out infinite;
    animation-delay: var(--pennant-delay);
    opacity: 0.95;
}

.balloons,
.sparkles {
    position: absolute;
    inset: 0;
    pointer-events: none;
}

.balloon {
    position: absolute;
    animation: balloon-bob 6s ease-in-out infinite;
    filter: drop-shadow(0 6px 10px rgb(0 0 0 / 0.18));
}

/* Right-hand side only, so they never drift under the greeting itself. */
.balloon-a {
    right: 6%;
    top: 18%;
    font-size: 2.25rem;
}

.balloon-b {
    right: 14%;
    top: 46%;
    font-size: 1.5rem;
    animation-delay: 1.2s;
}

.balloon-c {
    right: 1.5%;
    top: 58%;
    font-size: 1.75rem;
    animation-delay: 2.4s;
}

.sparkle {
    position: absolute;
    animation: twinkle 2.8s ease-in-out infinite;
}

.sparkle-a {
    left: 32%;
    top: 22%;
    font-size: 0.95rem;
}

.sparkle-b {
    left: 48%;
    bottom: 14%;
    font-size: 1.1rem;
    animation-delay: 0.9s;
}

.sparkle-c {
    left: 62%;
    top: 30%;
    font-size: 0.85rem;
    animation-delay: 1.7s;
}

/* Phones give the text the whole card; the balloons would sit on top of it. */
@media (max-width: 40rem) {
    .balloons,
    .sparkles {
        display: none;
    }
}

.medallion {
    display: grid;
    place-items: center;
    width: 4rem;
    height: 4rem;
    flex-shrink: 0;
    border-radius: 9999px;
    background: rgb(255 255 255 / 0.2);
    box-shadow:
        0 0 0 4px rgb(255 255 255 / 0.25),
        0 8px 20px rgb(0 0 0 / 0.15);
    font-size: 2rem;
    line-height: 1;
    animation: medallion-pop 5s ease-in-out infinite;
}

/*
 * The trumpeters, centre stage. One arrives on each wave of confetti (650ms
 * apart in lib/confetti.ts), plays, and they leave together.
 */
.stage {
    position: fixed;
    inset-inline: 0;
    top: 44%;
    z-index: 59;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: clamp(0.25rem, 2vw, 1.5rem);
    pointer-events: none;
}

/*
 * A fixed slot per horn. Without it the row would re-centre itself as each
 * one appears, and the first two would slide sideways mid-performance.
 */
.slot {
    display: grid;
    place-items: center;
    width: clamp(3rem, 9vw, 4.5rem);
    height: clamp(3rem, 9vw, 4.5rem);
}

.trumpet {
    font-size: clamp(3rem, 9vw, 4.5rem);
    line-height: 1;
    opacity: 0;
    filter: drop-shadow(0 10px 16px rgb(0 0 0 / 0.3));
    animation: horn-play 2.7s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    animation-delay: var(--horn-delay);
}

.horn {
    display: block;
}

/* The air the three of them push out, pulsing once per horn. */
.blast {
    position: absolute;
    top: 50%;
    left: 50%;
    width: 11rem;
    height: 11rem;
    margin: -5.5rem 0 0 -5.5rem;
    border-radius: 9999px;
    background: radial-gradient(
        circle,
        rgb(255 255 255 / 0.32),
        rgb(255 255 255 / 0) 70%
    );
    opacity: 0;
    animation: blast-pulse 0.65s ease-out 3;
}

@keyframes horn-play {
    0% {
        opacity: 0;
        transform: translateY(26px) scale(0.4);
    }

    /* Landing and playing are the same beat: it arrives blowing. */
    14% {
        opacity: 1;
        transform: translateY(-7px) scale(1.15);
    }

    26% {
        transform: translateY(0) scale(1);
    }

    36% {
        transform: translateY(-4px) scale(1.07);
    }

    46% {
        transform: translateY(0) scale(1);
    }

    84% {
        opacity: 1;
        transform: translateY(0) scale(1);
    }

    100% {
        opacity: 0;
        transform: translateY(-20px) scale(0.85);
    }
}

@keyframes blast-pulse {
    0% {
        opacity: 0.5;
        transform: scale(0.35);
    }

    100% {
        opacity: 0;
        transform: scale(1.9);
    }
}

@keyframes party-drift {
    to {
        background-position: -300% 0;
    }
}

@keyframes pennant-sway {
    0%,
    100% {
        transform: rotate(-6deg);
    }

    50% {
        transform: rotate(6deg);
    }
}

@keyframes balloon-bob {
    0%,
    100% {
        transform: translateY(0) rotate(-4deg);
    }

    50% {
        transform: translateY(-12px) rotate(4deg);
    }
}

@keyframes twinkle {
    0%,
    100% {
        opacity: 0.25;
        transform: scale(0.85);
    }

    50% {
        opacity: 1;
        transform: scale(1.15);
    }
}

@keyframes medallion-pop {
    0%,
    88%,
    100% {
        transform: scale(1) rotate(0deg);
    }

    92% {
        transform: scale(1.12) rotate(-8deg);
    }

    96% {
        transform: scale(1.12) rotate(8deg);
    }
}

/*
 * Reduced motion keeps the party and drops the movement: the decorations are
 * still there, they simply stop swaying, bobbing and twinkling.
 */
@media (prefers-reduced-motion: reduce) {
    .celebration,
    .pennant,
    .balloon,
    .sparkle,
    .medallion {
        animation: none;
    }

    /* The horn is motion and nothing else, so it simply does not appear. */
    .stage {
        display: none;
    }

    .sparkle {
        opacity: 0.8;
    }
}
</style>
