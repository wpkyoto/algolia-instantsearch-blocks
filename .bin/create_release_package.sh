#!/bin/bash
set -euo pipefail
npm ci
npm run build
wget https://cdn.jsdelivr.net/npm/instantsearch.css@7.3.1/themes/reset-min.css -P build
wget https://cdn.jsdelivr.net/npm/instantsearch.css@7.3.1/themes/algolia-min.css -P build
zip -r "./algolia-instantsearch-blocks.zip" . -x \.git/\* -x node_modules/\* -x vendor/\* -x tests/\* -x composer.json -x composer.lock -x phpunit.xml.dist -x .phpunit.result.cache
