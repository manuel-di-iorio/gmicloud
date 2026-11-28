import { spawn } from 'node:child_process';

const children = [
  spawn(process.execPath, ['scripts/build-css.mjs', '--watch'], { stdio: 'inherit' }),
  spawn(process.execPath, ['scripts/build-js.mjs', '--watch'], { stdio: 'inherit' }),
];

let shuttingDown = false;

function shutdown(code = 0) {
  if (shuttingDown) return;
  shuttingDown = true;
  for (const child of children) {
    if (!child.killed) child.kill();
  }
  process.exit(code);
}

for (const child of children) {
  child.on('exit', (code) => {
    if (!shuttingDown && code) shutdown(code);
  });
}

process.on('SIGINT', () => shutdown(0));
process.on('SIGTERM', () => shutdown(0));
