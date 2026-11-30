import { spawn } from 'node:child_process';
import http from 'node:http';
import fs from 'node:fs';

const CHROME_PATH = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const PORT = 9224;
const APP_URL = 'http://127.0.0.1:8080';
const SCREENSHOT_DIR = 'C:\\Users\\hp\\.gemini\\antigravity\\brain\\2034499c-cb82-4abd-ac4e-781f3ee0f122\\screenshots';

if (!fs.existsSync(SCREENSHOT_DIR)) {
  fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });
}

console.log('Launching headless Chrome on port ' + PORT + '...');
const chromeProc = spawn(CHROME_PATH, [
  '--headless=new',
  `--remote-debugging-port=${PORT}`,
  '--disable-gpu',
  '--no-first-run',
  '--no-default-browser-check',
  '--window-size=1280,900',
  'about:blank'
]);

await new Promise(r => setTimeout(r, 2000));

async function getJson(endpoint) {
  return new Promise((resolve, reject) => {
    http.get(`http://127.0.0.1:${PORT}${endpoint}`, (res) => {
      let data = '';
      res.on('data', chunk => data += chunk);
      res.on('end', () => resolve(JSON.parse(data)));
    }).on('error', reject);
  });
}

const targets = await getJson('/json');
const target = targets.find(t => t.type === 'page') || targets[0];
console.log('Connecting to target:', target.webSocketDebuggerUrl);

class CDPClient {
  constructor(url) {
    this.ws = new WebSocket(url);
    this.id = 1;
    this.callbacks = new Map();
    this.ready = new Promise(resolve => {
      this.ws.onopen = resolve;
    });
    this.ws.onmessage = (event) => {
      const msg = JSON.parse(event.data);
      if (msg.id && this.callbacks.has(msg.id)) {
        const { resolve, reject } = this.callbacks.get(msg.id);
        this.callbacks.delete(msg.id);
        if (msg.error) reject(msg.error);
        else resolve(msg.result);
      }
    };
  }

  async send(method, params = {}) {
    await this.ready;
    const id = this.id++;
    return new Promise((resolve, reject) => {
      this.callbacks.set(id, { resolve, reject });
      this.ws.send(JSON.stringify({ id, method, params }));
    });
  }
}

const client = new CDPClient(target.webSocketDebuggerUrl);
await client.send('Page.enable');
await client.send('DOM.enable');

const VIEWPORTS = [
  { name: '320px-narrow-mobile', width: 320, height: 640 },
  { name: '390px-iphone-12', width: 390, height: 844 },
  { name: '768px-tablet-portrait', width: 768, height: 1024 },
  { name: '1280px-desktop', width: 1280, height: 800 }
];

async function setViewport(width, height) {
  await client.send('Emulation.setDeviceMetricsOverride', {
    width,
    height,
    deviceScaleFactor: 2,
    mobile: width < 768
  });
}

async function evalJs(expr) {
  const res = await client.send('Runtime.evaluate', {
    expression: expr,
    returnByValue: true
  });
  return res.result ? res.result.value : null;
}

async function captureScreenshot(filepath) {
  const result = await client.send('Page.captureScreenshot', { format: 'png' });
  fs.writeFileSync(filepath, Buffer.from(result.data, 'base64'));
}

console.log('\n--- 1. Testing Homepage Redirect Interceptor on #error=access_denied&error_code=otp_expired ---');
await setViewport(390, 844);
await client.send('Page.navigate', {
  url: `${APP_URL}/#error=access_denied&error_code=otp_expired&error_description=Email+link+is+invalid+or+has+expired`
});
await new Promise(r => setTimeout(r, 800));

const currentPath = await evalJs('window.location.pathname');
console.log(`[Homepage Interceptor] Redirected from / to: ${currentPath} (Expected: /reset-password)`);
const errorVisible = await evalJs('document.getElementById("reset-error-box").style.display !== "none"');
console.log(`[Homepage Interceptor] Error card visible: ${errorVisible ? 'YES' : 'NO'}`);
const errorText = await evalJs('document.getElementById("reset-error-message").textContent');
console.log(`[Homepage Interceptor] Error message text: ${errorText.substring(0, 70)}...`);

const ssExpired390 = `${SCREENSHOT_DIR}\\reset-password-expired-390px.png`;
await captureScreenshot(ssExpired390);
console.log(`[Homepage Interceptor] Expired link screenshot saved: ${ssExpired390}`);

// Also test desktop expired view
await setViewport(1280, 800);
await new Promise(r => setTimeout(r, 300));
const ssExpired1280 = `${SCREENSHOT_DIR}\\reset-password-expired-1280px.png`;
await captureScreenshot(ssExpired1280);
console.log(`[Homepage Interceptor] Desktop expired link screenshot saved: ${ssExpired1280}`);

console.log('\n--- 2. Testing Valid Token Set New Password Flow Across Viewports ---');
for (const vp of VIEWPORTS) {
  await setViewport(vp.width, vp.height);
  // Navigate with a simulated hash fragment access_token
  await client.send('Page.navigate', {
    url: `${APP_URL}/reset-password#access_token=simulated_valid_jwt_token&type=recovery`
  });
  await new Promise(r => setTimeout(r, 600));

  // Test hash token extraction
  const tokenVal = await evalJs('document.getElementById("hidden-access-token").value');
  console.log(`[${vp.name}] Hash token populated into input: ${tokenVal === 'simulated_valid_jwt_token' ? 'YES' : 'NO'}`);

  // Test typing a weak password
  await evalJs(`{
    const input = document.getElementById('new-password');
    input.value = 'abc';
    input.dispatchEvent(new Event('input'));
  }`);
  const weakLabel = await evalJs('document.getElementById("strength-text").textContent');
  console.log(`[${vp.name}] Strength label for 'abc': ${weakLabel}`);

  // Test typing a strong password
  await evalJs(`{
    const input = document.getElementById('new-password');
    input.value = 'StrongP@ssw0rd123!';
    input.dispatchEvent(new Event('input'));
    const confirm = document.getElementById('confirm-new-password');
    confirm.value = 'StrongP@ssw0rd123!';
    confirm.dispatchEvent(new Event('input'));
  }`);
  const strongLabel = await evalJs('document.getElementById("strength-text").textContent');
  const matchStatus = await evalJs('document.getElementById("match-status").textContent');
  console.log(`[${vp.name}] Strength label for strong password: ${strongLabel}, Match: ${matchStatus}`);

  // Test show password toggle
  const typeBefore = await evalJs('document.getElementById("new-password").type');
  await evalJs('document.querySelector(".btn-toggle-password").click()');
  const typeAfter = await evalJs('document.getElementById("new-password").type');
  console.log(`[${vp.name}] Toggle password: ${typeBefore} -> ${typeAfter}`);

  // Check horizontal overflow
  const overflow = await evalJs('document.documentElement.scrollWidth > window.innerWidth');
  console.log(`[${vp.name}] Has horizontal overflow: ${overflow ? 'FAIL' : 'PASS (No overflow)'}`);

  const ssPath = `${SCREENSHOT_DIR}\\reset-password-${vp.name}.png`;
  await captureScreenshot(ssPath);
  console.log(`[${vp.name}] Screenshot saved: ${ssPath}`);
}

console.log('\n--- 3. Testing Forgot Password Page ---');
for (const vp of [VIEWPORTS[1], VIEWPORTS[3]]) {
  await setViewport(vp.width, vp.height);
  await client.send('Page.navigate', { url: `${APP_URL}/forgot-password` });
  await new Promise(r => setTimeout(r, 500));

  const overflow = await evalJs('document.documentElement.scrollWidth > window.innerWidth');
  console.log(`[${vp.name}] Forgot password horizontal overflow: ${overflow ? 'FAIL' : 'PASS (No overflow)'}`);

  const ssPath = `${SCREENSHOT_DIR}\\forgot-password-${vp.name}.png`;
  await captureScreenshot(ssPath);
  console.log(`[${vp.name}] Screenshot saved: ${ssPath}`);
}

client.ws.close();
chromeProc.kill();
console.log('\nAll browser visual & interaction checks finished successfully!');
process.exit(0);
