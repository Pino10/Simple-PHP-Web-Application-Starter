#!/usr/bin/env node
const pa11y = require('pa11y');

async function run() {
  const args = process.argv.slice(2);
  if (args.length === 0) {
    console.error('Usage: run-pa11y.js <url>');
    process.exit(2);
  }
  const url = args[0];
  try {
    const timeout = parseInt(process.env.PA11Y_TIMEOUT, 10) || 60000;
    const results = await pa11y(url, {
      timeout,
      chromeLaunchConfig: {
        args: ['--no-sandbox', '--disable-setuid-sandbox']
      }
    });
    // pa11y returns an object; output JSON to stdout
    console.log(JSON.stringify(results, null, 2));
  } catch (err) {
    console.error('Pa11y error:', err && err.message ? err.message : err);
    process.exit(1);
  }
}

run();
