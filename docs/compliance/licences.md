# Third-party licences (CMP-08) — update on every dependency/asset change

| Component | Version | Licence | Use | Obligations |
|---|---|---|---|---|
| dompdf/dompdf | 3.1.6 | LGPL-2.1 | PDF generation (vendored) | Keep licence files in `vendor/`; unmodified library use; credit in README |
| dompdf/php-font-lib | 1.0.2 | LGPL-2.1-or-later | Dompdf dependency | as above |
| dompdf/php-svg-lib | 1.0.2 | LGPL-3.0-or-later | Dompdf dependency | as above |
| masterminds/html5 | 2.13.0 | MIT | Dompdf dependency | Keep notice |
| sabberworm/php-css-parser | 9.5.0 | MIT | Dompdf dependency | Keep notice |
| Icons (planned, CR-0003) | — | e.g. Lucide ISC | UI icons | Keep notice in `public/assets/icons.svg` comment |
| OpenStreetMap / Nominatim (F02) | — | ODbL data, usage policy | Reverse geocoding | Attribution "© OpenStreetMap contributors"; ≤ 1 req/s |

Source of versions: `composer.lock` (as of 2026-12-13). Our own code: proprietary to Yogan Solutions Pvt. Ltd. [confirm].
