import { spawn } from 'node:child_process';
import http from 'node:http';
import fs from 'node:fs';

const CHROME_PATH = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const PORT = 9223;
const APP_URL = 'http://127.0.0.1:8088';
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
}

const client = new CDPClient(target.webSocketDebuggerUrl);
await client.send('Page.enable');
await client.send('DOM.enable');

const VIEWPORTS = [
  { name: '320px-narrow-mobile', width: 320, height: 640 },
  { name: '360px-android', width: 360, height: 740 },
  { name: '375px-iphone-se', width: 375, height: 667 },
  { name: '390px-iphone-12', width: 390, height: 844 },
  { name: '412px-pixel-7', width: 412, height: 915 },
  { name: '430px-iphone-14-pro-max', width: 430, height: 932 },
  { name: '768px-tablet-portrait', width: 768, height: 1024 },
  { name: '1280px-desktop', width: 1280, height: 800 },
];

async function setViewport(w, h) {
  await client.send('Emulation.setDeviceMetricsOverride', {
    width: w,
    height: h,
    deviceScaleFactor: 2,
    mobile: w < 992
  });
}

async function navigate(url) {
  await client.send('Page.navigate', { url });
  await new Promise(r => setTimeout(r, 1200));
}

async function evaluate(expression) {
  const res = await client.send('Runtime.evaluate', {
    expression,
    returnByValue: true,
    awaitPromise: true
  });
  return res.result ? res.result.value : null;
}

async function captureScreenshot(filename) {
  const res = await client.send('Page.captureScreenshot', { format: 'png' });
  const buffer = Buffer.from(res.data, 'base64');
  fs.writeFileSync(`${SCREENSHOT_DIR}/${filename}.png`, buffer);
  console.log(`Saved screenshot: ${filename}.png`);
}

let allPassed = true;

try {
  console.log('\n======================================================');
  console.log('TEST SUITE 1: Product Details Page (PDP) Responsiveness');
  console.log('======================================================');

  const pdpUrl = `${APP_URL}/product/scandinavian-shoe-cabinet-entryway-organizer`;

  for (const vp of VIEWPORTS) {
    await setViewport(vp.width, vp.height);
    await navigate(pdpUrl);

    const check = await evaluate(`(() => {
      const docW = document.documentElement.clientWidth;
      const scrollW = document.documentElement.scrollWidth;
      const gallery = document.querySelector('.pdp-gallery');
      const galleryPos = gallery ? window.getComputedStyle(gallery).position : null;
      const title = document.querySelector('.pdp-title');
      const titleSize = title ? window.getComputedStyle(title).fontSize : null;
      const stepper = document.querySelector('.pdp-qty-stepper');
      const stepperW = stepper ? stepper.offsetWidth : 0;
      const ctaBtn = document.querySelector('.pdp-cta-btn');
      const ctaBtnW = ctaBtn ? ctaBtn.offsetWidth : 0;
      const actionRow = document.querySelector('.pdp-action-row');
      const rowFlexDir = actionRow ? window.getComputedStyle(actionRow).flexDirection : null;

      return {
        docW,
        scrollW,
        hasOverflow: scrollW > docW,
        galleryPos,
        titleSize,
        stepperW,
        ctaBtnW,
        rowFlexDir
      };
    })()`);

    console.log(`[PDP ${vp.width}px] Overflow: ${check.hasOverflow ? 'FAIL (' + check.scrollW + ' > ' + check.docW + ')' : 'OK'} | Gallery pos: ${check.galleryPos} | Stepper: ${check.stepperW}px | CTA: ${check.ctaBtnW}px | Row dir: ${check.rowFlexDir}`);

    if (check.hasOverflow) {
      console.error(`FAILED: Horizontal overflow detected on PDP at ${vp.width}px!`);
      allPassed = false;
    }

    if (vp.width < 920 && check.galleryPos !== 'static') {
      console.error(`FAILED: PDP gallery position is '${check.galleryPos}' on mobile (${vp.width}px), expected 'static'!`);
      allPassed = false;
    }

    if (vp.width >= 920 && check.galleryPos !== 'sticky') {
      console.error(`FAILED: PDP gallery position is '${check.galleryPos}' on desktop (${vp.width}px), expected 'sticky'!`);
      allPassed = false;
    }

    if (['320px-narrow-mobile', '390px-iphone-12', '1280px-desktop'].includes(vp.name)) {
      await captureScreenshot(`pdp-${vp.name}`);
    }
  }

  console.log('\n======================================================');
  console.log('TEST SUITE 2: Add Product to Cart & Cart Page Testing');
  console.log('======================================================');

  await setViewport(390, 844);
  await navigate(pdpUrl);

  // Click Add to Cart
  const addResult = await evaluate(`(() => {
    const btn = document.querySelector('.pdp-cta-btn');
    if (!btn) return 'no-btn';
    btn.click();
    return 'clicked';
  })()`);
  console.log('Add to cart button click:', addResult);
  await new Promise(r => setTimeout(r, 1500));

  // Navigate to /cart
  await navigate(`${APP_URL}/cart`);
  for (const vp of [VIEWPORTS[0], VIEWPORTS[3], VIEWPORTS[7]]) {
    await setViewport(vp.width, vp.height);
    await new Promise(r => setTimeout(r, 400));
    const cartCheck = await evaluate(`(() => {
      const docW = document.documentElement.clientWidth;
      const scrollW = document.documentElement.scrollWidth;
      const summary = document.querySelector('.cart-summary-card');
      const summaryPos = summary ? window.getComputedStyle(summary).position : null;
      return { docW, scrollW, hasOverflow: scrollW > docW, summaryPos };
    })()`);
    console.log(`[Cart ${vp.width}px] Overflow: ${cartCheck.hasOverflow ? 'FAIL' : 'OK'} | Summary pos: ${cartCheck.summaryPos}`);
    if (cartCheck.hasOverflow) {
      allPassed = false;
    }
    await captureScreenshot(`cart-${vp.name}`);
  }

  console.log('\n======================================================');
  console.log('TEST SUITE 3: Secure Checkout Page Responsiveness');
  console.log('======================================================');

  const checkoutUrl = `${APP_URL}/checkout`;

  for (const vp of VIEWPORTS) {
    await setViewport(vp.width, vp.height);
    await navigate(checkoutUrl);

    const coCheck = await evaluate(`(() => {
      const docW = document.documentElement.clientWidth;
      const scrollW = document.documentElement.scrollWidth;
      const countrySelect = document.getElementById('cust-country-code');
      const defaultCode = countrySelect ? countrySelect.value : null;

      const rails = Array.from(document.querySelectorAll('.payment-rail-card')).map(r => {
        const titleEl = r.querySelector('.payment-rail-title');
        const descEl = r.querySelector('.payment-rail-desc');
        const radio = r.querySelector('input[type="radio"]');
        return {
          title: titleEl ? titleEl.textContent.trim() : '',
          width: r.offsetWidth,
          isOverflowing: r.scrollWidth > r.clientWidth,
          hasRadio: !!radio
        };
      });

      const cardLogos = document.querySelector('.payment-card-logos');
      const svgs = cardLogos ? cardLogos.querySelectorAll('svg').length : 0;

      const summaryCard = document.querySelector('.checkout-summary-card');
      const summaryPos = summaryCard ? window.getComputedStyle(summaryCard).position : null;

      const submitBtn = document.getElementById('checkout-submit-btn');
      const submitBtnW = submitBtn ? submitBtn.offsetWidth : 0;

      return {
        docW,
        scrollW,
        hasOverflow: scrollW > docW,
        defaultCode,
        rails,
        svgs,
        summaryPos,
        submitBtnW
      };
    })()`);

    console.log(`[Checkout ${vp.width}px] Overflow: ${coCheck.hasOverflow ? 'FAIL (' + coCheck.scrollW + ' > ' + coCheck.docW + ')' : 'OK'} | Default code: ${coCheck.defaultCode} | Card SVGs: ${coCheck.svgs} | Summary pos: ${coCheck.summaryPos} | Submit Btn: ${coCheck.submitBtnW}px`);

    if (coCheck.hasOverflow) {
      console.error(`FAILED: Horizontal overflow detected on Checkout at ${vp.width}px!`);
      allPassed = false;
    }

    if (coCheck.defaultCode !== '+92') {
      console.error(`FAILED: Default country code is '${coCheck.defaultCode}', expected '+92'!`);
      allPassed = false;
    }

    for (const r of coCheck.rails) {
      if (r.isOverflowing) {
        console.error(`FAILED: Payment rail '${r.title}' overflows its container at ${vp.width}px!`);
        allPassed = false;
      }
    }

    if (vp.width < 1024 && coCheck.summaryPos !== 'static') {
      console.error(`FAILED: Order summary is '${coCheck.summaryPos}' on mobile (${vp.width}px), expected 'static'!`);
      allPassed = false;
    }

    if (['320px-narrow-mobile', '390px-iphone-12', '768px-tablet-portrait', '1280px-desktop'].includes(vp.name)) {
      await captureScreenshot(`checkout-${vp.name}`);
    }
  }

  console.log('\n======================================================');
  console.log('TEST SUITE 4: Interactive Payment Switching on Mobile');
  console.log('======================================================');

  await setViewport(390, 844);
  await navigate(checkoutUrl);

  const methods = ['easypaisa', 'jazzcash', 'bank_transfer', 'card', 'cod'];
  for (const m of methods) {
    const switchRes = await evaluate(`((methodVal) => {
      const radio = document.querySelector('input[name="payment_method"][value="' + methodVal + '"]');
      if (!radio) return { found: false };
      radio.click();
      radio.dispatchEvent(new Event('change', { bubbles: true }));
      const pane = document.getElementById('pane-' + methodVal);
      const isActive = pane ? pane.classList.contains('is-active') : false;
      const btn = document.getElementById('checkout-submit-btn');
      const btnText = btn ? btn.textContent.trim() : '';
      return { found: true, isActive, btnText };
    })('${m}')`);

    console.log(`[Payment Switch -> ${m}] Found: ${switchRes.found} | Pane active: ${switchRes.isActive} | Button: "${switchRes.btnText}"`);
    if (!switchRes.isActive) {
      console.error(`FAILED: Pane for '${m}' did not activate!`);
      allPassed = false;
    }
  }
  await captureScreenshot('checkout-payment-switched-390px');

  console.log('\n======================================================');
  console.log('TEST SUITE 5: Email Verification 6-Digit OTP Mobile Test');
  console.log('======================================================');

  for (const vp of [VIEWPORTS[0], VIEWPORTS[3]]) {
    await setViewport(vp.width, vp.height);
    await navigate(`${APP_URL}/verify-email?email=test%40example.com`);
    const otpCheck = await evaluate(`(() => {
      const docW = document.documentElement.clientWidth;
      const scrollW = document.documentElement.scrollWidth;
      const wrap = document.querySelector('.otp-inputs-wrap');
      const wrapW = wrap ? wrap.offsetWidth : 0;
      const boxes = Array.from(document.querySelectorAll('.otp-digit-box')).map(b => b.offsetWidth);
      return { docW, scrollW, hasOverflow: scrollW > docW, wrapW, boxes };
    })()`);
    console.log(`[Verify Email ${vp.width}px] Overflow: ${otpCheck.hasOverflow ? 'FAIL' : 'OK'} | Wrap width: ${otpCheck.wrapW}px | Boxes: ${otpCheck.boxes.join('px, ')}px`);
    if (otpCheck.hasOverflow) {
      console.error(`FAILED: Overflow on verify-email at ${vp.width}px!`);
      allPassed = false;
    }
    await captureScreenshot(`verify-email-${vp.name}`);
  }

} catch (err) {
  console.error('Test execution error:', err);
  allPassed = false;
} finally {
  try {
    chromeProc.kill();
  } catch (e) {}
}

console.log('\n======================================================');
if (allPassed) {
  console.log('>>> ALL RESPONSIVE MOBILE & DESKTOP TESTS PASSED! <<<');
  process.exit(0);
} else {
  console.error('>>> SOME RESPONSIVE TESTS FAILED! <<<');
  process.exit(1);
}
