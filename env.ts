import { z } from 'zod';

export default {
  server: {
    DATABASE_URL: z.url(),
    SESSION_SECRET: z.string().min(32),
    // Demo-only admin login (simulated, not production auth). At least one of
    // ADMIN_DEMO_PASSWORD or ADMIN_DEMO_PASSWORD_HASH must be set for login to
    // work; both are optional so builds and storefront-only work do not fail.
    ADMIN_DEMO_EMAIL: z.email().optional(),
    ADMIN_DEMO_PASSWORD: z.string().min(8).optional(),
    ADMIN_DEMO_PASSWORD_HASH: z.string().min(1).optional(),
  },
  client: {
    VITE_APP_NAME: z.string().min(1).default('Grip & Stance'),
  },
};
