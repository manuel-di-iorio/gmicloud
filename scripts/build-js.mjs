import { context } from 'esbuild';
import { mkdirSync, statSync } from 'node:fs';
import path from 'node:path';

const root = process.cwd();
const watch = process.argv.includes('--watch');
const entry = path.join(root, 'assets/ui-kit/components/index.js');
const outfile = path.join(root, 'assets/ui-kit/dist/ui-kit.min.js');

mkdirSync(path.dirname(outfile), { recursive: true });

const options = {
  entryPoints: [entry],
  outfile,
  bundle: true,
  format: 'iife',
  target: ['es2019'],
  minify: true,
  sourcemap: false,
  legalComments: 'none',
  logLevel: watch ? 'info' : 'silent',
  plugins: [
    {
      name: 'log-size',
      setup(build) {
        build.onEnd((result) => {
          if (result.errors.length) return;
          const bytes = statSync(outfile).size;
          console.log(`[build:js] wrote ${path.relative(root, outfile)} (${(bytes / 1024).toFixed(1)} KiB)`);
        });
      },
    },
  ],
};

const ctx = await context(options);

if (watch) {
  await ctx.watch();
  console.log('[build:js] watching assets/ui-kit/components…');
} else {
  await ctx.rebuild();
  await ctx.dispose();
}
