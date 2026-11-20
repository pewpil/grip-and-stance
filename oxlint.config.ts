import { defineConfig } from 'oxlint';
import solidV2 from 'eslint-plugin-solid/configs/v2';

export default defineConfig({
  jsPlugins: ['eslint-plugin-solid'],
  ignorePatterns: ['**/*.gen.*', 'dist'],
  settings: solidV2.settings,
  rules: {
    ...solidV2.rules,
    'typescript/explicit-module-boundary-types': 'error',
    'typescript/explicit-function-return-type': ['error', { allowExpressions: true }],
    'typescript/no-explicit-any': 'error',
  },
});
