// Smoke test for the Agentic DB Monitor desktop app, on Windows, macOS and Linux.
//
// Launches the real app with Chromium remote debugging, attaches Playwright and:
// registers two throwaway QA users (an admin if the app has none yet, then a staf),
// opens every page as each, checks role-gated pages, logs out and back in, and
// fails on HTTP 5xx, error screens or JavaScript errors. The QA users are deleted
// again at the end. Screenshots of every page go to <temp>/agentic-db-monitor-smoke.
//
//   npm run desktop:smoke                      # the installed app
//   npm run desktop:smoke -- <app executable>  # e.g. a build in nativephp/electron/dist
//
// Installed app locations it uses by default:
//   Windows  %LOCALAPPDATA%\Programs\agentic-db-monitor\agentic-db-monitor.exe
//   macOS    /Applications/Agentic DB Monitor.app/Contents/MacOS/Agentic DB Monitor
//   Linux    /opt/Agentic DB Monitor/agentic-db-monitor (the .deb)
// It closes a running copy of the app first. Needs Node 22.13+.
// SMOKE_TIMEOUT sets how many seconds to wait for the window (default 90), and
// SMOKE_SHOTS where the screenshots go.
import { chromium } from 'playwright-core';
import { spawn, execSync } from 'node:child_process';
import { mkdirSync, rmSync } from 'node:fs';
import { homedir, tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import { DatabaseSync } from 'node:sqlite';

const appName = 'Agentic DB Monitor';
const fileName = 'agentic-db-monitor';
const os = process.platform;

const exe = resolve(process.argv[2] ?? {
    win32: join(process.env.LOCALAPPDATA ?? '', 'Programs', fileName, fileName + '.exe'),
    darwin: join('/Applications', appName + '.app', 'Contents', 'MacOS', appName),
    linux: join('/opt', appName, fileName),
}[os]);

// Electron's userData folder, where NativePHP keeps the app's SQLite database.
const userData = {
    win32: join(process.env.APPDATA ?? '', fileName),
    darwin: join(homedir(), 'Library', 'Application Support', fileName),
    linux: join(process.env.XDG_CONFIG_HOME ?? join(homedir(), '.config'), fileName),
}[os];
const dbPath = join(userData, 'database', 'database.sqlite');
// The folder holding the app's own files: the .app bundle on macOS.
const appRoot = os === 'darwin' && exe.includes('.app/') ? exe.slice(0, exe.indexOf('.app/') + 4) : dirname(exe);

const shots = process.env.SMOKE_SHOTS ?? join(tmpdir(), 'agentic-db-monitor-smoke');
const port = 9333;
const timeout = Number(process.env.SMOKE_TIMEOUT ?? 90);
rmSync(shots, { recursive: true, force: true });
mkdirSync(shots, { recursive: true });


const results = [];
const record = (step, ok, detail = '') => {
    results.push({ step, ok, detail });
    console.log(`${ok ? 'PASS' : 'FAIL'}  ${step}${detail ? '  - ' + detail : ''}`);
};

// The first user to register becomes admin and takes over chats nobody owns; deleting
// a QA user later would delete those chats with it. Refuse to run in that case.
function guardExistingData() {
    let db;
    try { db = new DatabaseSync(dbPath, { readOnly: true }); } catch { return; } // fresh install
    const users = db.prepare('select count(*) n from users').get().n;
    const orphans = db.prepare('select count(*) n from chat_sessions where user_id is null').get().n;
    db.close();
    if (users === 0 && orphans > 0) {
        console.error(`Refusing to run: no users yet but ${orphans} unowned chat(s); a QA user would take them over. Register your own account first.`);
        process.exit(2);
    }
}

function deleteQaUsers(emails) {
    if (!emails.length) return;
    const db = new DatabaseSync(dbPath);
    db.exec('PRAGMA foreign_keys = ON');
    const marks = emails.map(() => '?').join(',');
    const ids = db.prepare(`select id from users where email in (${marks})`).all(...emails).map((r) => r.id);
    for (const id of ids) {
        db.prepare("delete from model_has_roles where model_id = ? and model_type like '%User'").run(id);
        db.prepare('delete from sessions where user_id = ?').run(id);
        db.prepare('delete from users where id = ?').run(id);
    }
    db.close();
    record('delete QA users', true, `${ids.length} removed`);
}

guardExistingData();

// Close a running copy: only one instance can run, and it must start with the debug port.
function closeApp() {
    if (os === 'win32') {
        try { execSync(`taskkill /IM "${fileName}.exe" /F`, { stdio: 'ignore' }); } catch {}
        return;
    }
    // Everything started from the app's folder: Electron and its bundled PHP. This
    // script's own command line starts with node, so it never matches.
    const pids = execSync('ps -axo pid=,args=').toString().split('\n')
        .map((line) => line.trim().match(/^(\d+)\s+(.*)$/))
        .filter((m) => m && m[2].startsWith(appRoot))
        .map((m) => Number(m[1]));
    for (const pid of pids) { try { process.kill(pid, 'SIGKILL'); } catch {} }
}
closeApp();
await new Promise((r) => setTimeout(r, 2000));

const args = [`--remote-debugging-port=${port}`];
// An unpacked Linux build has no setuid chrome-sandbox, which CI runners need.
if (os === 'linux' && process.env.CI) args.push('--no-sandbox');
const started = Date.now();
spawn(exe, args, { detached: true, stdio: 'ignore' }).unref();

// The window shows once PHP has booted; wait for a page served by the app.
let browser, page;
for (let i = 0; i < timeout && !page; i++) {
    await new Promise((r) => setTimeout(r, 1000));
    try {
        browser ??= await chromium.connectOverCDP(`http://127.0.0.1:${port}`);
        page = browser.contexts().flatMap((c) => c.pages()).find((p) => p.url().startsWith('http://127.0.0.1'));
    } catch {}
}
if (!page) {
    record('app window opens', false, `no app page within ${timeout}s (does the bundled PHP start?)`);
    closeApp();
    process.exit(1);
}
await page.waitForLoadState('networkidle').catch(() => {});
record('app window opens', true, `${((Date.now() - started) / 1000).toFixed(1)}s`);
const base = new URL(page.url()).origin;
const rel = () => page.url().replace(base, '');

const jsErrors = [];
const serverErrors = [];
page.on('pageerror', (e) => jsErrors.push(`${rel()}: ${e.message}`));
page.on('console', (m) => m.type() === 'error' && jsErrors.push(`${rel()}: ${m.text()}`));
page.on('response', (r) => r.status() >= 500 && serverErrors.push(`${r.status()} ${r.url().replace(base, '')}`));

const errorText = /Server Error|Internal Server Error|Whoops|SQLSTATE|Undefined (variable|array key|index)|Call to (a member function|undefined)/i;

async function goto(path) {
    // A Livewire request from the previous page can abort the navigation; retry once.
    for (let attempt = 0; attempt < 2; attempt++) {
        try { return await page.goto(base + path, { waitUntil: 'networkidle' }); } catch (e) { if (attempt) throw e; }
    }
}

async function visit(path, expect, label) {
    const before = { js: jsErrors.length, server: serverErrors.length };
    const status = (await goto(path).catch(() => null))?.status() ?? 0;
    await page.waitForTimeout(1500); // let lazy components load
    const body = await page.locator('body').innerText().catch(() => '');
    await page.screenshot({ path: join(shots, `${label}${path}`.replace(/[^a-z0-9]+/gi, '_') + '.png'), fullPage: true }).catch(() => {});
    const problems = [];
    if (status !== expect) problems.push(`HTTP ${status}, expected ${expect}`);
    if (expect === 200 && errorText.test(body)) problems.push(`error text "${body.match(errorText)[0]}"`);
    if (serverErrors.length > before.server) problems.push(serverErrors.slice(before.server).join(', '));
    // Chromium logs the expected 403 itself as a console error.
    const js = jsErrors.slice(before.js).filter((m) => !(expect === 403 && m.includes('status of 403')));
    if (js.length) problems.push('JS: ' + [...new Set(js)].join(' | '));
    record(`[${label}] ${path} -> ${expect}`, problems.length === 0, problems.join('; '));
}

async function submit() {
    await Promise.all([page.waitForLoadState('networkidle'), page.locator('form [type="submit"]').first().click()]);
    await page.waitForLoadState('networkidle');
}

async function register(name) {
    const email = `qa+${name}-${Date.now()}@example.com`;
    await goto('/register');
    await page.fill('input[name="name"]', `QA ${name}`);
    await page.fill('input[name="email"]', email);
    await page.fill('input[name="password"]', password);
    await page.fill('input[name="password_confirmation"]', password);
    await submit();
    record(`register ${name}`, rel().startsWith('/dashboard'), `${email} -> ${rel()}`);
    created.push(email);
    return email;
}

async function logout() {
    await goto('/dashboard');
    await page.evaluate(async () => {
        const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
        await fetch('/logout', { method: 'POST', headers: { 'X-CSRF-TOKEN': token } });
    });
    await goto('/dashboard');
    record('log out', rel().startsWith('/login'), rel());
}

const password = 'QaSmokeTest!2026';
const created = [];
const pages = ['/dashboard', '/chat', '/chat/history', '/approvals', '/thresholds', '/scan', '/tools/logs'];
const adminPages = ['/settings/ai', '/admin/users', '/panel'];

try {
    await visit('/login', 200, 'guest');

    // First QA user: admin only if the app had no admin yet.
    await register('first');
    const isAdmin = (await goto('/admin/users'))?.status() === 200;
    const firstRole = isAdmin ? 'admin' : 'staf';
    for (const p of pages) await visit(p, 200, firstRole);
    for (const p of adminPages) await visit(p, isAdmin ? 200 : 403, firstRole);
    await logout();

    // Second QA user: there is an admin now, so this one is staf.
    const staf = await register('second');
    for (const p of adminPages) await visit(p, 403, 'staf');
    await logout();

    // Log back in through the form.
    await page.fill('input[name="email"]', staf);
    await page.fill('input[name="password"]', password);
    await submit();
    record('log in', rel().startsWith('/dashboard'), rel());
} catch (e) {
    record('test run', false, e.message.split('\n')[0]);
} finally {
    await logout().catch(() => {});
    deleteQaUsers(created);
}

const failed = results.filter((r) => !r.ok).length;
console.log(`\n${results.length - failed}/${results.length} passed. Screenshots: ${shots}`);
await browser.close().catch(() => {});
process.exit(failed ? 1 : 0);
