const fs = require('fs');

const SYSTEM_BROWSERS = [
  process.env.PUPPETEER_EXECUTABLE_PATH,
  'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
  'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
  'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
  'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
].filter(Boolean);

/**
 * Lazy-loads Puppeteer so unit tests and non-browser operations run without
 * requiring Chromium to be downloaded or launched.
 */
async function launchBrowser() {
  let puppeteer;
  try {
    puppeteer = require('puppeteer');
  } catch (err) {
    throw new Error(
      'Puppeteer is not installed. Install it in services/scraper or provide a custom scraper in tests.'
    );
  }

  const executablePath = SYSTEM_BROWSERS.find((p) => fs.existsSync(p));

  return puppeteer.launch({
    headless: 'new',
    ...(executablePath ? { executablePath } : {}),
    args: ['--no-sandbox', '--disable-setuid-sandbox', '--disable-dev-shm-usage'],
  });
}

module.exports = { launchBrowser };
