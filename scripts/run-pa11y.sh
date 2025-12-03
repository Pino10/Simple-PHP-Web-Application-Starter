#!/bin/sh
# Wrapper to run the Node helper which launches Pa11y with container flags
# Usage: run-pa11y.sh <url>
node /usr/local/bin/run-pa11y.js "$@"
