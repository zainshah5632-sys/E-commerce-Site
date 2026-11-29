import { spawn } from 'node:child_process';
import http from 'node:http';
import fs from 'node:fs';
import path from 'node:path';

const CHROME_PATH = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const PORT = 9222;
const APP_URL = 'http://127.0.0.1:8088';
const SCREENSHOT_DIR = 'C:\\Users\\hp\\.gemini\\antigravity\\brain\\2034499c-cb82-4abd-ac4e-781f3ee0f122\\screenshots';

if (!fs.existsSync(SCREENSHOT_DIR)) {
  fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });
}

// 1. Launch Chrome Headless
console.log('Launching headless Chrome...');
const chromeProc = spawn(CHROME_PATH, [
  '--headless=new',
  `--remote-debugging-port=${PORT}`,
  '--disable-gpu',
  '--no-first-run',
  '--no-default-browser-check',
  '--window-size=1280,900',
  'about:blank'
]);

// Wait for Chrome to be ready
await new Promise(r => setTimeout(r, 2000));

async function getJson(endpoint) {
  return new Promise((resolve, reject) => {
    http.get(`http://127.0.0.1:${PORT}${endpoint}`, res => {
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

  async eval(expression) {
    const res = await this.send('Runtime.evaluate', {
      expression,
      returnByValue: true,
      awaitPromise: true
    });
    return res.result?.value;
  }
}

const client = new CDPClient(target.webSocketDebuggerUrl);
await client.send('Page.enable');
await client.send('DOM.enable');

const viewports = [
  { width: 320, height: 600, label: '320px-narrow-mobile' },
  { width: 360, height: 740, label: '360px-android' },
  { width: 375, height: 812, label: '375px-iphone-se' },
  { width: 390, height: 844, label: '390px-iphone-12' },
  { width: 412, height: 915, label: '412px-pixel-7' },
  { width: 430, height: 932, label: '430px-iphone-14-pro-max' },
  { width: 768, height: 1024, label: '768px-tablet-portrait' },
  { width: 1280, height: 800, label: '1280px-desktop' },
];

console.log('\n--- BEGINNING RESPONSIVE TESTING SUITE ---\n');

let allPassed = true;

for (const vp of viewports) {
  console.log(`\n========================================`);
  console.log(`Testing Viewport: ${vp.width}x${vp.height} (${vp.label})`);
  console.log(`========================================`);

  await client.send('Emulation.setDeviceMetricsOverride', {
    width: vp.width,
    height: vp.height,
    deviceScaleFactor: 2,
    mobile: vp.width < 992
  });

  // Navigate to /shop
  await client.send('Page.navigate', { url: `${APP_URL}/shop` });
  await new Promise(r => setTimeout(r, 1200));

  // 1. Test Horizontal Scrolling (Viewport documentElement scroll overflow)
  const overflowCheck = await client.eval(`(() => {
    const docW = document.documentElement.clientWidth;
    const scrollW = document.documentElement.scrollWidth;
    const hasHScroll = scrollW > docW;
    return { docW, scrollW, hasHScroll };
  })()`);

  if (overflowCheck.hasHScroll) {
    console.error(`[FAIL] Horizontal scroll detected at ${vp.width}px! ClientW=${overflowCheck.docW}, ScrollW=${overflowCheck.scrollW}`);
    allPassed = false;
  } else {
    console.log(`[PASS] No horizontal scroll: clientWidth=${overflowCheck.docW}px, scrollWidth=${overflowCheck.scrollW}px`);
  }

  // 2. Test Sidebar vs Mobile Bar visibility
  const layoutCheck = await client.eval(`(() => {
    const mobileBar = document.querySelector('.shop-mobile-bar');
    const sidebar = document.querySelector('.shop-sidebar');
    const mobileBarVisible = mobileBar ? window.getComputedStyle(mobileBar).display !== 'none' : false;
    const sidebarVisible = sidebar ? window.getComputedStyle(sidebar).display !== 'none' : false;
    return { mobileBarVisible, sidebarVisible };
  })()`);

  if (vp.width < 992) {
    if (!layoutCheck.mobileBarVisible) {
      console.error(`[FAIL] Mobile filter/sort bar is NOT visible at ${vp.width}px!`);
      allPassed = false;
    } else {
      console.log(`[PASS] Mobile filter/sort bar is visible.`);
    }

    if (layoutCheck.sidebarVisible) {
      console.error(`[FAIL] Desktop sidebar is STILL visible at ${vp.width}px (causes overlap)!`);
      allPassed = false;
    } else {
      console.log(`[PASS] Desktop sidebar is cleanly hidden (display: none).`);
    }
  } else {
    if (layoutCheck.mobileBarVisible) {
      console.error(`[FAIL] Mobile filter/sort bar should be hidden on desktop!`);
      allPassed = false;
    }
    if (!layoutCheck.sidebarVisible) {
      console.error(`[FAIL] Desktop sidebar should be visible on desktop!`);
      allPassed = false;
    } else {
      console.log(`[PASS] Desktop sidebar is visible alongside product grid.`);
    }
  }

  // 3. Test Product Grid Columns
  const gridCheck = await client.eval(`(() => {
    const grid = document.querySelector('.shop-product-grid');
    if (!grid) return { cols: 0 };
    const style = window.getComputedStyle(grid);
    const cols = style.gridTemplateColumns.split(' ').length;
    const cards = grid.querySelectorAll('.product-card');
    return { cols, cardCount: cards.length };
  })()`);

  console.log(`[INFO] Product grid columns at ${vp.width}px: ${gridCheck.cols} columns (${gridCheck.cardCount} cards).`);
  if (vp.width >= 341 && vp.width <= 639) {
    if (gridCheck.cols === 2) {
      console.log(`[PASS] Standard mobile displays in 2-column grid!`);
    } else {
      console.error(`[FAIL] Expected 2 columns on mobile, got ${gridCheck.cols}`);
      allPassed = false;
    }
  } else if (vp.width <= 340) {
    if (gridCheck.cols === 1) {
      console.log(`[PASS] Very narrow mobile (320px) displays in 1-column grid!`);
    } else {
      console.error(`[FAIL] Expected 1 column on narrow mobile, got ${gridCheck.cols}`);
      allPassed = false;
    }
  }

  // 4. Test Mobile Filter Drawer open/close on mobile
  if (vp.width < 992) {
    const drawerOpen = await client.eval(`(() => {
      const btn = document.querySelector('[data-action="open-shop-filters"]');
      if (btn) btn.click();
      const drawer = document.getElementById('shop-filter-drawer');
      const backdrop = document.getElementById('shop-filter-backdrop');
      const isOpen = drawer && drawer.classList.contains('is-open');
      const backdropOpen = backdrop && backdrop.classList.contains('is-open');
      const hasBodyClass = document.body.classList.contains('has-drawer-open');
      return { isOpen, backdropOpen, hasBodyClass };
    })()`);

    if (drawerOpen.isOpen && drawerOpen.backdropOpen) {
      console.log(`[PASS] Mobile filter drawer opens cleanly with backdrop!`);
    } else {
      console.error(`[FAIL] Mobile filter drawer did not open on click!`, drawerOpen);
      allPassed = false;
    }

    // Close drawer
    await client.eval(`(() => {
      const closeBtn = document.querySelector('[data-action="close-shop-filters"]');
      if (closeBtn) closeBtn.click();
    })()`);
    await new Promise(r => setTimeout(r, 300));
  }

  // 5. Capture screenshot
  const shot = await client.send('Page.captureScreenshot', { format: 'png' });
  const shotPath = path.join(SCREENSHOT_DIR, `shop-${vp.label}.png`);
  fs.writeFileSync(shotPath, Buffer.from(shot.data, 'base64'));
  console.log(`[SAVED] Screenshot saved to: ${shotPath}`);

  // 6. Test Homepage Hero at this viewport
  await client.send('Page.navigate', { url: `${APP_URL}/` });
  await new Promise(r => setTimeout(r, 1000));
  const heroOverflow = await client.eval(`(() => {
    const docW = document.documentElement.clientWidth;
    const scrollW = document.documentElement.scrollWidth;
    const heroBtn = document.querySelector('.hero__cta-primary');
    const heroRect = heroBtn ? heroBtn.getBoundingClientRect() : null;
    return {
      hasHScroll: scrollW > docW,
      heroBtnFits: heroRect ? (heroRect.left >= 0 && heroRect.right <= docW) : true
    };
  })()`);

  if (!heroOverflow.hasHScroll && heroOverflow.heroBtnFits) {
    console.log(`[PASS] Homepage hero section and Explore Collection button fit viewport cleanly.`);
  } else {
    console.error(`[FAIL] Homepage overflow or button clipping at ${vp.width}px!`, heroOverflow);
    allPassed = false;
  }
}

console.log(`\n========================================`);
if (allPassed) {
  console.log(`ALL RESPONSIVE TESTS PASSED SUCCESSFULLY!`);
} else {
  console.error(`SOME RESPONSIVE TESTS FAILED.`);
}
console.log(`========================================\n`);

client.ws.close();
chromeProc.kill();
process.exit(allPassed ? 0 : 1);
