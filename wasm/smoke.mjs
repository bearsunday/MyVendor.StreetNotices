import { PhpCgiNode } from 'php-cgi-wasm/PhpCgiNode';
import phar from 'php-wasm-phar';
import sqlite from 'php-wasm-sqlite';
import mbstring from 'php-wasm-mbstring';
import { chmodSync, mkdirSync, readFileSync, readdirSync, rmSync, writeFileSync } from 'node:fs';

// PhpCgiNode keeps /persist in ./persist; start from the seed database every run.
rmSync('persist', { recursive: true, force: true });

const php = new PhpCgiNode({
    version: '8.5',
    docroot: '/',
    prefix: '/',
    sharedLibs: [phar, sqlite, mbstring],
    ini: 'sys_temp_dir=/tmp\ndisplay_errors=0\n',
});

const app = new Uint8Array(readFileSync(new URL('../app.phar', import.meta.url)));

// Same as sw.js: a PHP instance refreshed after a non-zero exit has lost the phar.
async function loadApp() {
    if (!(await php.analyzePath('/index.php')).exists) {
        await php.writeFile('/index.php', app);
    }
}

// php-cgi-wasm passes PHP no request headers. Like sw.js, tell PHP where the request comes from in its environment.
async function request(method, path, body, site = 'same-origin') {
    const headers = body === undefined ? {} : { 'Content-Type': 'application/x-www-form-urlencoded' };
    php.env.HTTP_SEC_FETCH_SITE = site;
    await loadApp();
    const response = await php.request({ url: path, method, headers, body: body === undefined ? undefined : new Response(body).body });
    const html = await response.text();
    const location = response.headers.get('location');
    console.log(`${method} ${path} -> ${response.status} ${location ?? ''}`);
    if (response.status >= 500) {
        console.log(html.slice(0, 2000));
    }

    return { status: response.status, location, html };
}

const post = (path, fields, site) => request('POST', path, new URLSearchParams(fields).toString(), site);

function expect(ok, message) {
    if (!ok) {
        throw new Error(message);
    }
}

function csrf(html) {
    const field = html.match(/<input[^>]*type="hidden"[^>]*name="([^"]+)"[^>]*value="([^"]+)"/);
    expect(field !== null, 'the page has no CSRF field');

    return [[field[1], field[2]]];
}

let r = await request('GET', '/');
expect(r.status === 303 && r.location === '/notices', 'the start page does not go to the notice list');
r = await request('GET', '/notices');
expect(r.status === 200 && r.html.includes('class="goNotice"'), 'the notice list shows no sample notices');
expect(r.html.includes('/css/level3.css'), 'the app does not start with the finished look');

r = await request('GET', '/office-notices');
expect(r.status === 200 && r.html.includes('class="doCreateNotice"'), 'the office page has no form to post a notice');
const token = csrf(r.html);

const title = 'Smoke sale';
const notice = [...token, ['title', title], ['body', 'From the wasm smoke test'], ['shopIds[]', '1']];
r = await post('/office-notices', notice, 'cross-site');
expect(r.status === 403, 'a form from another site is not refused');

r = await post('/office-notices', [...token, ['title', ''], ['body', 'x']]);
expect(r.status === 400 && r.html.includes('題名と本文を入れてください'), 'a blank title is not refused in one sentence');

r = await post('/office-notices', notice);
expect(r.status === 303 && r.location?.startsWith('/office-notice?noticeId='), 'posting does not go to the posted notice');
r = await request('GET', r.location);
expect(r.status === 200 && r.html.includes(title), 'the posted notice does not show its title');
r = await request('GET', '/notices');
expect(r.html.includes(title), 'the notice list does not show the posted notice');
r = await request('GET', '/shop?shopId=1');
expect(r.html.includes(title), 'the shop does not show the posted notice');
r = await request('GET', '/notice-feed');
expect(r.status === 200 && r.html.includes(title), 'the notice feed does not show the posted notice');

// Reset before any error page: a failed request restarts PHP, which empties the cache by itself.
r = await request('GET', '/?reset');
expect(r.status === 200 && r.html.includes('初めの状態に戻しました'), 'a reset does not say so');
r = await request('GET', '/notices');
expect(r.status === 200 && !r.html.includes(title), 'the posted notice is still in the list after a reset');
r = await request('GET', '/shop?shopId=1');
expect(r.status === 200 && !r.html.includes(title), 'the posted notice is still in the shop after a reset');
r = await request('GET', '/notice-feed');
expect(r.status === 200 && !r.html.includes(title), 'the posted notice is still in the feed after a reset');

// The rest runs with the wireframe look, through an error page.
r = await request('GET', '/?level=2');
expect(r.status === 303 && r.location === '/', 'choosing a look does not go to the start page');
r = await request('GET', '/notices');
expect(r.html.includes('/css/level2.css') && !r.html.includes('/css/level3.css'), 'the chosen look is not used');
r = await request('GET', '/no-such-page');
expect(r.status === 404 && r.html.includes('href="/notices"'), 'the not-found page has no way back');
r = await request('GET', '/office-notices');
expect(r.html.includes('/css/level2.css'), 'the chosen look is lost after an error page');

// A reset recovers a broken database. The office's pages are never cached, so they read the broken file.
writeFileSync('persist/street-notices.sqlite3', '');
r = await request('GET', '/office-notices');
expect(r.status >= 500, 'an empty database does not fail');
await request('GET', '/?reset');
r = await request('GET', '/notices');
expect(r.status === 200 && r.html.includes('class="goNotice"'), 'a reset does not bring the notices back');

// A reset that cannot copy the seed says so and keeps the sessions; one that keeps a session says it is incomplete.
await request('GET', '/office-notices');
const sessions = readdirSync('persist/street-notices-sessions');
// Read-only on the host: PHP's filesystem caches the file's node, so swapping the file for a directory would not show.
chmodSync('persist/street-notices.sqlite3', 0o444);
r = await request('GET', '/?reset');
chmodSync('persist/street-notices.sqlite3', 0o644);
expect(r.status === 500 && r.html.includes('戻せませんでした'), 'a failed copy is not reported');
expect(sessions.length > 0 && readdirSync('persist/street-notices-sessions').length === sessions.length, 'a failed reset deletes sessions');
mkdirSync('persist/street-notices-sessions/stuck');
r = await request('GET', '/?reset');
expect(r.status === 500 && r.html.includes('消しきれませんでした'), 'a session left behind is not reported');
rmSync('persist/street-notices-sessions/stuck', { recursive: true });
r = await request('GET', '/?reset');
expect(r.status === 200 && r.html.includes('初めの状態に戻しました'), 'a reset after the failures does not succeed');

r = await request('GET', '/?level=3');
r = await request('GET', '/notices');
expect(r.html.includes('/css/level3.css'), 'the finished look does not come back');

console.log('smoke test passed');
