/**
 * Safe Route Helper for Inertia / Ziggy in multi-tenant & subdirectory environments.
 * Handles both root deployments (production) and subfolder paths like /inns/ in local WAMP.
 */
export function safeRoute(name: string, params?: any, fallback?: string): string {
    const base = (typeof window !== 'undefined' && window.location.pathname.startsWith('/inns')) ? '/inns' : '';

    // If fallback has query string, merge query params into resolvedParams
    let resolvedParams = params ? { ...params } : undefined;
    if (fallback && fallback.includes('?')) {
        try {
            const queryString = fallback.split('?')[1];
            const searchParams = new URLSearchParams(queryString);
            if (!resolvedParams) resolvedParams = {};
            searchParams.forEach((val, key) => {
                if (resolvedParams[key] === undefined) {
                    resolvedParams[key] = val;
                }
            });
        } catch {
            // ignore
        }
    }

    try {
        if (typeof window !== 'undefined' && typeof (window as any).route === 'function') {
            let res = (window as any).route(name, resolvedParams);
            if (typeof res === 'string') {
                // If Ziggy returned a full absolute URL (e.g. http://localhost/...), convert to relative path
                if (res.startsWith('http://') || res.startsWith('https://')) {
                    try {
                        const parsed = new URL(res);
                        let pathname = parsed.pathname.replace('/inns/public/', '/inns/').replace('/public/', '/');
                        if (base && !pathname.startsWith(base)) {
                            pathname = base + (pathname.startsWith('/') ? pathname : `/${pathname}`);
                        }
                        res = pathname + parsed.search + parsed.hash;
                    } catch {
                        // ignore
                    }
                } else if (res.startsWith('/')) {
                    res = res.replace('/inns/public/', '/inns/').replace('/public/', '/');
                    if (base && !res.startsWith(base)) {
                        res = base + res;
                    }
                }

                // Normalize naked subfolder path
                if (res === '/inns' || res === 'http://localhost/inns' || res === 'http://127.0.0.1/inns') {
                    res = base ? `${base}/` : '/';
                }
            }
            return res;
        }
    } catch {
        // fallback
    }

    if (fallback) {
        let cleanFallback = fallback.replace('/inns/public/', '/inns/').replace('/public/', '/');
        if (cleanFallback.startsWith('/') && base && !cleanFallback.startsWith(base)) {
            return base + cleanFallback;
        }
        return cleanFallback;
    }

    return base ? `${base}/` : '/';
}
