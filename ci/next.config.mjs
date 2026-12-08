import { resolve } from 'node:path';

/** CI overlay: include the sibling R12 contract directory in the Turbopack workspace. */
const config = {
  output: 'export',
  basePath: '/__df_next_r13',
  trailingSlash: true,
  images: { unoptimized: true },
  poweredByHeader: false,
  turbopack: {
    root: resolve(process.cwd(), '..'),
  },
};
export default config;
