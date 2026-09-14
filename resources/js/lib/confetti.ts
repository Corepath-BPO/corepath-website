/**
 * A fiesta burst of confetti, drawn on a throwaway canvas over the page.
 *
 * Hand-rolled rather than pulled from a package: it is one canvas, a few
 * hundred rectangles and a gravity loop, and the app carries no animation
 * dependency to pin, audit and upgrade for the sake of one greeting.
 *
 * Three waves, not a running party: it pops three times over a couple of
 * seconds, falls, and is gone. One canvas carries all three, so there is
 * still a single loop to stop and a single element to clean up.
 *
 * Nothing is drawn for a reader who asks for reduced motion -- a
 * screenful of spinning paper is exactly what that setting is asking us not
 * to do -- and the canvas removes itself once the last piece has fallen past
 * the fold, so it never sits in the DOM swallowing clicks.
 */

/** Fiesta: hot pinks, gold and streamer green, not the brand palette. */
const COLORS = [
    '#f43f5e',
    '#fb7185',
    '#f59e0b',
    '#fbbf24',
    '#22c55e',
    '#38bdf8',
    '#a855f7',
    '#ec4899',
];

/** Waves per celebration, and the beat between them. */
const WAVES = 3;
const WAVE_GAP_MS = 650;

type Piece = {
    x: number;
    y: number;
    vx: number;
    vy: number;
    width: number;
    height: number;
    color: string;
    angle: number;
    spin: number;
    /** Drives the side-to-side flutter, so pieces fall like paper, not rain. */
    wobble: number;
    wobbleSpeed: number;
    ribbon: boolean;
};

/**
 * A burst in flight. Stopping it early is what keeps a page the reader has
 * already left from finishing its party over the top of the next one.
 */
export type ConfettiRun = { stop: () => void };

const random = (min: number, max: number): number =>
    min + Math.random() * (max - min);

const prefersReducedMotion = (): boolean =>
    typeof window !== 'undefined' &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/**
 * A cannon of confetti fired from one point, aimed at an angle in degrees
 * measured anticlockwise from due east (90 is straight up).
 */
const cannon = (
    x: number,
    y: number,
    angleDegrees: number,
    spread: number,
    count: number,
    power: number,
): Piece[] =>
    Array.from({ length: count }, (): Piece => {
        const angle =
            ((angleDegrees + random(-spread / 2, spread / 2)) * Math.PI) / 180;
        const velocity = power * random(0.6, 1);
        const ribbon = Math.random() < 0.35;

        return {
            x,
            y,
            vx: Math.cos(angle) * velocity,
            vy: -Math.sin(angle) * velocity,
            width: ribbon ? random(4, 6) : random(7, 11),
            height: ribbon ? random(12, 20) : random(7, 11),
            color: COLORS[Math.floor(Math.random() * COLORS.length)]!,
            angle: random(0, Math.PI * 2),
            spin: random(-0.25, 0.25),
            wobble: random(0, Math.PI * 2),
            wobbleSpeed: random(0.04, 0.09),
            ribbon,
        };
    });

/**
 * Fire the confetti. Safe to call again while a burst is still falling -- each
 * call owns its own canvas, so stop the previous run first if only one party
 * should be going at a time.
 */
export const fiesta = (): ConfettiRun => {
    if (typeof window === 'undefined' || prefersReducedMotion()) {
        return { stop: () => {} };
    }

    const canvas = document.createElement('canvas');

    canvas.setAttribute('aria-hidden', 'true');
    canvas.style.cssText =
        'position:fixed;inset:0;width:100vw;height:100vh;pointer-events:none;z-index:60';

    const context = canvas.getContext('2d');

    if (context === null) {
        return { stop: () => {} };
    }

    document.body.appendChild(canvas);

    const ratio = Math.min(window.devicePixelRatio || 1, 2);
    let width = window.innerWidth;
    let height = window.innerHeight;

    const size = (): void => {
        width = window.innerWidth;
        height = window.innerHeight;
        canvas.width = width * ratio;
        canvas.height = height * ratio;
        context.setTransform(ratio, 0, 0, ratio, 0, 0);
    };

    size();
    window.addEventListener('resize', size);

    /**
     * Two corner cannons and a scatter overhead: the corners read as a party
     * popper going off, the scatter keeps the screen filled while they fall.
     * Later waves alternate which corner leads, so the three do not land as
     * one repeated animation.
     */
    const wave = (index: number): Piece[] => [
        ...cannon(0, height, 60, 55, index === 1 ? 45 : 60, 24),
        ...cannon(width, height, 120, 55, index === 2 ? 45 : 60, 24),
        ...cannon(width / 2, height * 0.28, 90, 360, 50, 12),
    ];

    const pieces: Piece[] = wave(0);

    let frame = 0;
    let raf = 0;
    let previous = 0;
    let elapsed = 0;
    let fired = 1;

    const stop = (): void => {
        cancelAnimationFrame(raf);
        window.removeEventListener('resize', size);
        canvas.remove();
    };

    const tick = (now: number): void => {
        frame += 1;

        // Waves are timed off the frame clock rather than a timer, so a
        // backgrounded tab resumes the party where it left off instead of
        // firing every remaining wave at once on return.
        const delta = previous === 0 ? 16.7 : Math.min(now - previous, 100);

        previous = now;
        elapsed += delta;

        while (fired < WAVES && elapsed >= fired * WAVE_GAP_MS) {
            pieces.push(...wave(fired));
            fired += 1;
        }

        context.clearRect(0, 0, width, height);

        let alive = 0;

        for (const piece of pieces) {
            piece.vy += 0.32; // gravity
            piece.vx *= 0.99; // drag
            piece.vy *= 0.99;
            piece.wobble += piece.wobbleSpeed;
            piece.x += piece.vx + Math.sin(piece.wobble) * 1.4;
            piece.y += piece.vy;
            piece.angle += piece.spin;

            if (piece.y - piece.height > height) {
                continue;
            }

            alive += 1;

            context.save();
            context.translate(piece.x, piece.y);
            context.rotate(piece.angle);
            context.fillStyle = piece.color;
            // A ribbon squashed on its own axis is a strip of paper turning
            // edge-on; a flat rectangle just spins like a coin.
            context.fillRect(
                -piece.width / 2,
                -piece.height / 2,
                piece.width,
                piece.height * (piece.ribbon ? Math.cos(piece.wobble) : 1),
            );
            context.restore();
        }

        // The frame cap is the backstop: a piece caught in an updraught on a
        // very tall window must not keep a canvas alive forever. An empty
        // screen only ends it once every wave has been fired -- the gap
        // between waves would otherwise stop the party on the first beat.
        if ((alive === 0 && fired === WAVES) || frame > 600) {
            stop();

            return;
        }

        raf = requestAnimationFrame(tick);
    };

    raf = requestAnimationFrame(tick);

    return { stop };
};
