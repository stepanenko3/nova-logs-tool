// Loads the built tool (dist/js/tool.js) with real Vue 3 and the real laravel-nova-ui Icon (Heroicons v2),
// mounts the Inertia page with a mocked API and fails on any Vue warning or error.
// Run: npm run build && npm test
const { JSDOM } = require("jsdom");
const fs = require("fs");
const path = require("path");
const vm = require("vm");
const assert = require("assert");

const dom = new JSDOM('<!doctype html><div id="app"></div>', { url: "https://nova.test/nova/logs", pretendToBeVisual: true });
const win = dom.window;
for (const key of ["window", "document", "Element", "SVGElement", "HTMLElement"]) global[key] = key === "window" ? win : win[key];
const Vue = require("vue/dist/vue.cjs.js");
// Stand-in for Nova 5's LaravelNovaUi.Icon (props: name = Heroicons v2 name, type = outline|solid|mini|micro)
// that reports names Heroicons v2 does not have; those render nothing in Nova.
const heroicons = require("@heroicons/vue/24/outline");
const iconProblems = [];
const LaravelNovaUi = {
    Icon: {
        props: { name: { default: "ellipsis-horizontal" }, type: { default: "outline" } },
        setup(props) {
            const component = props.name.replace(/(^|-)([a-z0-9])/g, (_, __, c) => c.toUpperCase()) + "Icon";
            if (!heroicons[component]) iconProblems.push(`unknown Heroicons v2 icon "${props.name}"`);
            if (!["outline", "solid", "mini", "micro"].includes(props.type)) iconProblems.push(`invalid icon type "${props.type}"`);
            return () => Vue.h("svg", { "data-icon": props.name });
        },
    },
};

const files = [
    { name: "laravel.log", path: "/app/storage/logs/laravel.log", sizeFormatted: "1.20 KB" },
    { name: "nested/worker #1.log", path: "/app/storage/logs/nested/worker #1.log", sizeFormatted: "10 bytes" },
];
const levels = ["debug", "info", "notice", "warning", "error", "critical", "alert", "emergency"];
const log = (index, level, text) => ({
    index, level: { value: level }, text, fullText: text + "\n#0 trace", environment: "local",
    time: "2026-12-20T10:00:00.000000Z", fileName: "laravel.log", filePosition: index * 100,
});
const logsPayload = {
    files,
    file: {
        name: "laravel.log", path: files[0].path,
        levels: Object.fromEntries(levels.map((l) => [l, { level: { value: l }, count: 1, selected: true }])),
        logs: {
            currentPage: 1, data: levels.map((l, i) => log(i, l, `A ${l} message`)), total: 8, perPage: 25, lastPage: 1,
            elements: [{ page: 1, url: "?page=1", active: true }], onFirstPage: true, hasMorePages: false, prevPage: 1, nextPage: 1,
        },
        memoryUsage: "2.00 MB", requestTime: "5ms",
    },
};
const requests = [];
const request = () => ({
    get: async (url) => {
        requests.push(["get", url]);
        if (url.includes("permissions")) return { data: { canDownload: true, canDelete: true } };
        const name = new URL(url, "https://nova.test").searchParams.get("file") || "laravel.log";
        return { data: { ...logsPayload, file: { ...logsPayload.file, name } } };
    },
    delete: async (url) => { requests.push(["delete", url]); return { data: { success: true } }; },
});
const pages = {};
const Nova = {
    booting(cb) { cb({ component() {} }, {}, {}); },
    inertia(name, component) { pages[name] = component; },
    request, config: (key) => ({ userTimezone: "Europe/Kyiv", timezone: "UTC" })[key],
    $toasted: { show() {} }, success() {}, error() {},
};
const opened = [];
win.open = (url) => opened.push(url);

const ctx = vm.createContext({ window: win, document: win.document, Vue, LaravelNova: {}, LaravelNovaUi, Nova, console, setInterval, clearInterval, setTimeout, clearTimeout, URLSearchParams, Intl, Date, Math, Object, JSON, Promise, globalThis: null });
ctx.globalThis = ctx; ctx.self = ctx;
vm.runInContext(fs.readFileSync(path.join(__dirname, "../../dist/js/tool.js"), "utf8"), ctx);
global.Nova = Nova;
win.Nova = Nova;

const problems = [];
(async () => {
    assert.ok(pages.NovaLogs, "registers the NovaLogs Inertia page");

    const root = win.document.getElementById("app");
    const app = Vue.createApp(pages.NovaLogs, { basePath: "logs" });
    app.component("Loader", { template: "<span></span>" });
    app.directive("tooltip", {});
    app.config.globalProperties.__ = (s) => s;
    app.config.warnHandler = (msg) => problems.push(msg);
    app.config.errorHandler = (err) => problems.push(String(err && err.stack));
    const vmRoot = app.mount(root);
    for (let i = 0; i < 10; i++) { await new Promise((r) => setTimeout(r, 0)); await Vue.nextTick(); }

    const text = root.textContent.replace(/\s+/g, " ");
    assert.match(text, /laravel\.log \(1\.20 KB\)/, "file list shows sizeFormatted");
    for (const l of levels) assert.ok(text.includes(`A ${l} message`), `renders the ${l} entry`);
    // Every level icon and toolbar icon is a real Heroicons v2 icon (an <svg> is rendered).
    assert.ok(root.querySelectorAll("svg").length >= levels.length + 3, `icons rendered: ${root.querySelectorAll("svg").length}`);

    assert.deepStrictEqual([...new Set(iconProblems)], [], "icons");

    // Download builds an encoded query, so names with "#", spaces or "../" survive.
    const select = root.querySelector("select");
    select.value = "nested/worker #1.log";
    select.dispatchEvent(new win.Event("change"));
    for (let i = 0; i < 5; i++) { await new Promise((r) => setTimeout(r, 0)); await Vue.nextTick(); }
    const downloadButton = root.querySelector('svg[data-icon="arrow-down-tray"]')?.closest("button");
    if (downloadButton) {
        downloadButton.click();
        assert.ok(opened.length === 1, "download opened");
        assert.match(opened[0], /logs\/download\?file=nested%2Fworker\+%231\.log&time=\d+/, opened[0]);
    } else {
        problems.push("download button (arrow-down-tray icon) not found");
    }

    assert.deepStrictEqual([...new Set(iconProblems)], [], "icons");
    assert.deepStrictEqual(problems, [], "no Vue warnings or errors:\n" + problems.join("\n"));
    console.log(`ok - NovaLogs page rendered ${levels.length} entries; ${requests.length} API calls`);
    process.exit(0);
})().catch((e) => { console.error(e); console.error(problems.join("\n")); process.exit(1); });
