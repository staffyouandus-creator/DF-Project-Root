import { resolve } from 'node:path';

/** Internal CI-only App Router build; never deployed as the public DealFinder UI. */
const config = {
  output: 'export',
  trailingSlash: true,
  images: { unoptimized: true },
  poweredByHeader: false,
  turbopack: {
    root: resolve(process.cwd(), '../..'),
  },
};

export default config;
