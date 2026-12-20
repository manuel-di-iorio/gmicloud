import { build, transform } from 'esbuild';
import { mkdirSync, readFileSync, statSync, watch, writeFileSync } from 'node:fs';
import path from 'node:path';

const root = process.cwd();
const watchMode = process.argv.includes('--watch');

// `bundle: true` is only needed for the UI kit, which is made of ES modules.
// The other entries are classic scripts: minifying them with `transform` keeps
// their top-level functions (openModal, w3_open, …) global for inline handlers.
const jobs = [
  {
    entry: 'assets/ui-kit/components/index.js',
    outfile: 'assets/ui-kit/dist/ui-kit.min.js',
    bundle: true,
  },
  { entry: 'assets/js/main.js', outfile: 'assets/js/dist/main.min.js' },
  { entry: 'assets/js/support-chat.js', outfile: 'assets/js/dist/support-chat.min.js' },
  { entry: 'assets/js/table-filters.js', outfile: 'assets/js/dist/table-filters.min.js' },
  { entry: 'assets/js/hero-game.js', outfile: 'assets/js/dist/hero-game.min.js' },
  { entry: 'assets/ui-kit/Toast/toast.js', outfile: 'assets/ui-kit/dist/toast.min.js', bundle: true },
  { entry: 'assets/ui-kit/Tutorial/tutorial.js', outfile: 'assets/ui-kit/dist/tutorial.min.js' },
];

async function buildOne(job) {
  const entry = path.join(root, job.entry);
  const outfile = path.join(root, job.outfile);
  mkdirSync(path.dirname(outfile), { recursive: true });

  if (job.bundle) {
    await build({
      entryPoints: [entry],
      outfile,
      bundle: true,
      format: 'iife',
      target: ['es2019'],
      minify: true,
      sourcemap: false,
      legalComments: 'none',
      logLevel: 'silent',
    });
  } else {
    const source = readFileSync(entry, 'utf8');
    const result = await transform(source, {
      loader: 'js',
      target: ['es2019'],
      minify: true,
      legalComments: 'none',
    });
    writeFileSync(outfile, result.code);
  }

  const bytes = statSync(outfile).size;
  console.log(`[build:js] wrote ${path.relative(root, outfile)} (${(bytes / 1024).toFixed(1)} KiB)`);
}

async function buildAll() {
  for (const job of jobs) await buildOne(job);
}

await buildAll();

if (watchMode) {
  console.log('[build:js] watching assets/js and assets/ui-kit…');
  const dirs = [path.join(root, 'assets/js'), path.join(root, 'assets/ui-kit')];
  let timer = null;
  const trigger = () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
      buildAll().catch((e) => console.error(e.message));
    }, 150);
  };
  for (const dir of dirs) {
    try {
      watch(dir, { recursive: true }, (event, filename) => {
        if (filename && (filename.includes(`${path.sep}dist${path.sep}`) || filename.endsWith('.min.js'))) return;
        trigger();
      });
    } catch (e) {
      console.error(`cannot watch ${dir}: ${e.message}`);
    }
  }
  setInterval(() => {}, 10000);
}
