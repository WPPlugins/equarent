Third-party libraries used by the EquaRent layout configurator (admin only), vendored as single
UMD files with no build step. These are the official distribution builds, used as published except
that the trailing //# sourceMappingURL=... comment has been removed (the map files are not shipped).
The exact version, license and the human-readable (unminified) source of each are listed below.

* Preact 10.29.8 — https://preactjs.com — (c) Jason Miller. License: MIT (see LICENSE-preact.txt).
  files:           preact.umd.js, preact-hooks.umd.js
  vendored build:  https://unpkg.com/preact@10.29.8/dist/preact.umd.js
                   https://unpkg.com/preact@10.29.8/hooks/dist/hooks.umd.js
  readable source: https://unpkg.com/browse/preact@10.29.8/src/   (ESM source)
                   https://github.com/preactjs/preact/tree/10.29.8/src

* htm 3.1.1 — https://github.com/developit/htm — (c) Jason Miller. License: Apache-2.0 (see LICENSE-htm.txt).
  file:            htm.umd.js
  vendored build:  https://unpkg.com/htm@3.1.1/dist/htm.umd.js
  readable source: https://unpkg.com/browse/htm@3.1.1/src/index.mjs
                   https://github.com/developit/htm/tree/3.1.1/src

Licenses (full text shipped alongside this file):
  * Preact — MIT — LICENSE-preact.txt — https://opensource.org/licenses/MIT
  * htm    — Apache License 2.0 — LICENSE-htm.txt — https://www.apache.org/licenses/LICENSE-2.0
Both licenses are compatible with the plugin's "GPLv2 or later" license (Apache-2.0 is compatible
with GPLv3, which "or later" allows).
