// Wspólne funkcje ruchu dla kompozycji: wszystko jest czystą funkcją czasu (bez stanu między klatkami).
// Ładowanie: <script src="../_shared/lib/motion.js"></script> -> window.M
(() => {
    const clamp = (value, min = 0, max = 1) => Math.min(max, Math.max(min, value));
    const lerp = (from, to, amount) => from + (to - from) * amount;
    /** Postęp 0..1 odcinka [start, end] w czasie t. */
    const seg = (t, start, end) => clamp((t - start) / (end - start));

    const easeOutExpo = (x) => (x >= 1 ? 1 : 1 - 2 ** (-10 * x));
    const easeInExpo = (x) => (x <= 0 ? 0 : 2 ** (10 * x - 10));
    const easeInOutExpo = (x) => (x <= 0 ? 0 : x >= 1 ? 1 : x < 0.5 ? 2 ** (20 * x - 10) / 2 : (2 - 2 ** (-20 * x + 10)) / 2);
    const easeOutCubic = (x) => 1 - (1 - clamp(x)) ** 3;
    const easeInOutCubic = (x) => (x < 0.5 ? 4 * x ** 3 : 1 - (-2 * x + 2) ** 3 / 2);

    /**
     * Sprężyna tłumiona od 0 do 1; `since` to sekundy od startu ruchu (wartość ujemna daje 0).
     * `frequency` w Hz (szybkość), `damping` 0..1 (1 = bez przeskoku, 0.8 = przeskok ok. 1.5%, 0.7 = ok. 4.6%).
     */
    const spring = (since, { frequency = 3, damping = 0.82 } = {}) => {
        if (since <= 0) return 0;
        const omega = 2 * Math.PI * frequency;
        if (damping >= 1) return 1 - Math.exp(-omega * since) * (1 + omega * since);
        const damped = omega * Math.sqrt(1 - damping * damping);
        return 1 - Math.exp(-damping * omega * since) * (Math.cos(damped * since) + ((damping * omega) / damped) * Math.sin(damped * since));
    };

    /** Prędkość funkcji czasu (jednostki na sekundę): do rozmycia zależnego od szybkości i kierunku. */
    const velocity = (fn, t, dt = 1 / 240) => (fn(t + dt) - fn(t - dt)) / (2 * dt);

    /** Interpolacja po punktach kluczowych [[czas, wartość], ...] z funkcją wygładzania na każdym odcinku. */
    const keys = (t, points, ease = easeInOutCubic) => {
        if (t <= points[0][0]) return points[0][1];
        for (let index = 1; index < points.length; index++) {
            const [time, value, own] = points[index];
            if (t <= time) {
                const [previousTime, previousValue] = points[index - 1];
                return lerp(previousValue, value, (own ?? ease)((t - previousTime) / (time - previousTime)));
            }
        }
        return points[points.length - 1][1];
    };

    /** Szum deterministyczny 0..1 z liczby całkowitej (np. numeru litery), zamiast Math.random(). */
    const hash = (n) => {
        const x = Math.sin(n * 127.1 + 311.7) * 43758.5453;
        return x - Math.floor(x);
    };

    window.M = { clamp, lerp, seg, easeOutExpo, easeInExpo, easeInOutExpo, easeOutCubic, easeInOutCubic, spring, velocity, keys, hash };
})();
