// The pinned panel expects short summary keys. Yii Debug API now uses collector FQCNs.
export function panelEntries({ data }) {
    return data
        .map(({ id, collectors, summary }) => {
            const entry = { id, collectors };
            for (const [collector, metrics] of Object.entries(summary)) {
                const name = collector.split("\\").pop().replace(/Collector$/, "");
                if (name === "Request") {
                    Object.assign(entry, metrics);
                    continue;
                }
                const aliases = {
                    WebAppInfo: "web",
                    Database: "db",
                    Log: "logger",
                    Router: "router",
                };
                entry[aliases[name] ?? name.toLowerCase()] = metrics;
            }
            return entry;
        })
        .filter((entry) => entry.web && entry.request && entry.request.path !== "/")
        .sort((a, b) => b.web.request.startTime - a.web.request.startTime);
}
