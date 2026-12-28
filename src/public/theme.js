{
    const cookieName = "webpage-blog-theme";
    const system = window.matchMedia("(prefers-color-scheme: dark)");
    let preference = "system";

    function readThemeCookie() {
        const prefix = `${cookieName}=`;
        return document.cookie
            .split(";")
            .map((cookie) => cookie.trim())
            .find((cookie) => cookie.startsWith(prefix))
            ?.slice(prefix.length);
    }

    function saveThemeCookie(value) {
        const secure = window.location.protocol === "https:" ? "; Secure" : "";
        // biome-ignore lint/suspicious/noDocumentCookie: the theme preference must work without a Cookie Store API.
        document.cookie = `${cookieName}=${value}; Path=/; Max-Age=31536000; SameSite=Lax${secure}`;
    }

    try {
        const saved = readThemeCookie();
        if (saved === "system" || saved === "light" || saved === "dark") {
            preference = saved;
        } else {
            const legacy = window.localStorage.getItem(cookieName);
            if (legacy === "light" || legacy === "dark") {
                preference = legacy;
                saveThemeCookie(legacy);
                if (readThemeCookie() === legacy) {
                    window.localStorage.removeItem(cookieName);
                }
            }
        }
    } catch {
        // The controls still work when browser storage is disabled.
    }

    function applyTheme() {
        document.documentElement.dataset.bsTheme =
            preference === "system"
                ? system.matches
                    ? "dark"
                    : "light"
                : preference;
    }

    applyTheme();
    system.addEventListener("change", applyTheme);

    document.addEventListener("DOMContentLoaded", () => {
        const controls = document.getElementById("site-theme");
        if (!controls) {
            return;
        }

        for (const radio of controls.querySelectorAll("input")) {
            radio.checked = radio.value === preference;
        }

        controls.addEventListener("change", ({ target }) => {
            preference = target.value;
            applyTheme();
            try {
                saveThemeCookie(preference);
            } catch {
                // The selected theme still applies on the current page.
            }
        });
    });
}
