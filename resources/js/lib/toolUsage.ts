/**
 * Remembers which tool runs this browser has made, so a consultation, scorecard
 * or profiles submission can carry them along and the sales team opens a lead
 * already knowing what the visitor scored or modelled.
 *
 * sessionStorage rather than a store: the tools also live on pages of their
 * own, and the token has to survive the walk back to /contact. It is cleared
 * when the tab closes, which is the right lifetime for it.
 */
const KEY = 'corepath.tool-tokens';

type TokenMap = Record<string, string>;

/** Storage throws outright in some privacy modes, so every access is guarded. */
function read(): TokenMap {
    try {
        const raw = window.sessionStorage.getItem(KEY);

        return raw ? (JSON.parse(raw) as TokenMap) : {};
    } catch {
        return {};
    }
}

export function rememberToolToken(tool: string, token: string): void {
    try {
        window.sessionStorage.setItem(
            KEY,
            JSON.stringify({ ...read(), [tool]: token }),
        );
    } catch {
        // A visitor who blocks storage still gets the tool; only the
        // carry-through to the form is lost, and that is not worth an error.
    }
}

export function toolToken(tool: string): string | null {
    return read()[tool] ?? null;
}

/** Every run this browser has made, for a form to submit alongside itself. */
export function toolTokens(): string[] {
    return Object.values(read());
}

/**
 * Pull the run's token out of the log response.
 *
 * Written defensively because the useHttp success payload is the decoded body
 * in some paths and a wrapper around it in others; either shape is accepted
 * rather than silently losing the carry-through.
 */
export function tokenFrom(response: unknown): string | null {
    const payload = (response ?? {}) as {
        token?: unknown;
        data?: { token?: unknown };
    };

    if (typeof payload.token === 'string') {
        return payload.token;
    }

    return typeof payload.data?.token === 'string' ? payload.data.token : null;
}
