// Opens Chrome, to see what really leaves the browser. Needs Chrome: its path in CHROME, or in the usual places.
import { spawn } from 'node:child_process';
import { existsSync, mkdtempSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { url } from './lib.mjs';

const chromePath = [process.env.CHROME, '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', '/usr/bin/google-chrome', '/usr/bin/chromium'].find((p) => p && existsSync(p));
const sleep = (ms) => new Promise((done) => setTimeout(done, ms));

/** Opens Chrome, out of sight and without other sites, and gives what is needed to drive one page. */
export async function open() {
  if (!chromePath) {
    console.log('  no Chrome: what happens in the browser was not tested');
    return null;
  }
  const folder = mkdtempSync(join(tmpdir(), 'openplug-'));
  const chrome = spawn(chromePath, ['--headless=new', '--remote-debugging-port=0', `--user-data-dir=${folder}`, '--no-first-run', '--window-size=1200,900', `--host-resolver-rules=MAP * ~NOTFOUND , EXCLUDE ${new URL(url).hostname} , EXCLUDE 127.0.0.1`, 'about:blank'], { stdio: ['ignore', 'ignore', 'pipe'] });
  const port = await new Promise((done) => {
    let text = '';
    chrome.stderr.on('data', (piece) => { text += piece; const found = text.match(/127\.0\.0\.1:(\d+)\/devtools/); if (found) done(found[1]); });
  });
  let target;
  for (let i = 0; i < 40 && !target; i++) {
    target = (await (await fetch(`http://127.0.0.1:${port}/json`, {})).json()).find((t) => t.type === 'page');
    if (!target) await sleep(100);
  }
  const socket = new WebSocket(target.webSocketDebuggerUrl);
  await new Promise((done) => { socket.onopen = done; });
  let n = 0;
  const waiting = {};
  const page = { errors: [], asked: [] };
  socket.onmessage = ({ data }) => {
    const message = JSON.parse(data);
    if (message.id) waiting[message.id]?.(message.result ?? message);
    else if (message.method === 'Runtime.exceptionThrown') page.errors.push(message.params.exceptionDetails.exception?.description ?? message.params.exceptionDetails.text);
    else if (message.method === 'Page.javascriptDialogOpening') page.send('Page.handleJavaScriptDialog', { accept: true }); // "Leave the page?"
    else if (message.method === 'Network.requestWillBeSent') page.asked.push(message.params.request.url);
  };
  page.send = (method, params = {}) => new Promise((done) => { waiting[++n] = done; socket.send(JSON.stringify({ id: n, method, params })); });
  page.run = async (expression) => {
    const r = await page.send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true, userGesture: true });
    return r.exceptionDetails ? `ERR ${r.exceptionDetails.exception?.description}` : r.result?.value;
  };
  page.go = async (address, more = 500) => {
    page.asked.length = 0;
    await page.send('Page.navigate', { url: new URL(address, url).href });
    for (let i = 0; i < 60; i++) { await sleep(100); if (await page.run(`location.href!=='about:blank'&&document.readyState==='complete'`) === true) break; }
    await sleep(more);
  };
  page.key = async (key, code) => { for (const type of ['keyDown', 'keyUp']) await page.send('Input.dispatchKeyEvent', { type, key, code: key, windowsVirtualKeyCode: code }); await sleep(100); };
  page.press = async (selector, more = 600) => { const r = await page.run(`document.querySelector(${JSON.stringify(selector)}).click()`); await sleep(more); return r; };
  page.close = async () => { chrome.kill(); await sleep(300); rmSync(folder, { recursive: true, force: true, maxRetries: 5 }); };
  for (const domain of ['Page', 'Runtime', 'Network']) await page.send(`${domain}.enable`);
  return page;
}
