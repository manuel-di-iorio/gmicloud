// Landing page New Year 2027 fireworks: active on 1 January 2027 (Europe/Rome)
// from 00:00 until 23:59:59. The canvas is decorative, never blocks clicks,
// pauses in background tabs and removes itself when the day is over without a
// reload.
(function () {
  'use strict';

  var body = document.body;
  if (!body) return;

  var MAX_TIMEOUT = 2147483647;
  var TAU = Math.PI * 2;

  function readTimeAttr(name, fallback) {
    var raw = body.getAttribute(name);
    var parsed = raw !== null ? parseInt(raw, 10) : NaN;
    return isNaN(parsed) ? fallback : parsed;
  }

  // Local previews pass an offset so JS ticks from the simulated PHP clock.
  var clockOffset = readTimeAttr('data-holiday-now-offset', 0);
  var startMs = readTimeAttr('data-fireworks-start', new Date(2027, 0, 1, 0, 0, 0).getTime());
  var endMs = readTimeAttr('data-fireworks-end', new Date(2027, 0, 2, 0, 0, 0).getTime());

  function nowMs() { return Date.now() + clockOffset; }

  if (nowMs() >= endMs) return;

  // Respect reduced-motion and data-saving preferences.
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  if (navigator.connection && navigator.connection.saveData) return;
  if (!document.createElement('canvas').getContext) return;

  // Long waits are split because setTimeout overflows above 2^31-1 ms.
  function scheduleAt(targetMs, fn) {
    function wait() {
      var delay = targetMs - nowMs();
      if (delay <= 0) { fn(); return; }
      setTimeout(wait, Math.min(delay + 25, MAX_TIMEOUT));
    }
    wait();
  }

  var COLORS = [
    [255, 209, 102], // gold
    [255, 159, 28],  // orange
    [255, 77, 109],  // rose
    [239, 35, 60],   // red
    [74, 222, 128],  // green
    [45, 212, 191],  // teal
    [96, 165, 250],  // blue
    [167, 139, 250], // violet
    [244, 114, 182], // pink
    [254, 240, 199]  // warm white
  ];
  var GOLD = [255, 200, 96];
  var AMBER = [255, 170, 64];
  var WARM_WHITE = [255, 236, 190];

  var MAX_PARTICLES = 900;
  var canvas = null;
  var ctx = null;
  var width = 0;
  var height = 0;
  var dpr = 1;
  var started = false;
  var stopped = false;
  var running = false;
  var rafId = null;
  var lastFrame = 0;
  var launchClock = 0;
  var openingLeft = 0;
  var volleyLeft = 0;
  var rockets = [];
  var particles = [];
  var flashes = [];
  var spriteCache = {};

  function rgba(color, alpha) {
    return 'rgba(' + color[0] + ',' + color[1] + ',' + color[2] + ',' + alpha + ')';
  }

  function glowSprite(color) {
    var key = color[0] + ',' + color[1] + ',' + color[2];
    if (spriteCache[key]) return spriteCache[key];
    var size = 64;
    var sprite = document.createElement('canvas');
    sprite.width = size;
    sprite.height = size;
    var g = sprite.getContext('2d');
    var center = size / 2;
    var gradient = g.createRadialGradient(center, center, 0, center, center, center);
    gradient.addColorStop(0, 'rgba(255,255,255,0.9)');
    gradient.addColorStop(0.16, rgba(color, 0.85));
    gradient.addColorStop(0.42, rgba(color, 0.38));
    gradient.addColorStop(0.75, rgba(color, 0.09));
    gradient.addColorStop(1, rgba(color, 0));
    g.fillStyle = gradient;
    g.fillRect(0, 0, size, size);
    spriteCache[key] = sprite;
    return sprite;
  }

  function pickColor() {
    return COLORS[Math.floor(Math.random() * COLORS.length)];
  }

  function pickShell() {
    var roll = Math.random();
    if (roll < 0.34) return 'peony';
    if (roll < 0.52) return 'crackle';
    if (roll < 0.69) return 'ring';
    if (roll < 0.86) return 'willow';
    return 'palm';
  }

  function viewScale() {
    return Math.max(0.62, Math.min(1.2, Math.min(width, height) / 820));
  }

  function density() {
    if (width < 600) return 0.66;
    if (width < 1000) return 0.84;
    return 1;
  }

  function addParticle(x, y, vx, vy, color, life, size, opts) {
    if (particles.length >= MAX_PARTICLES) return;
    particles.push({
      x: x,
      y: y,
      vx: vx,
      vy: vy,
      color: color,
      life: life,
      maxLife: life,
      size: size,
      drag: opts.drag,
      gravity: opts.gravity,
      twinkle: !!opts.twinkle,
      twinkleRate: 12 + Math.random() * 16,
      twinklePhase: Math.random() * TAU
    });
  }

  function addFlash(x, y, color, size) {
    flashes.push({ x: x, y: y, color: color, size: size, life: 0.24, maxLife: 0.24 });
  }

  function spawnPeony(x, y, colorA, colorB, count, speedMin, speedMax, opts) {
    var dual = colorA !== colorB && Math.random() < 0.6;
    for (var i = 0; i < count; i++) {
      var angle = Math.random() * TAU;
      var speed = (speedMin + Math.random() * (speedMax - speedMin)) * (0.58 + 0.42 * Math.sqrt(Math.random()));
      var color = dual && Math.random() < 0.5 ? colorB : colorA;
      addParticle(
        x, y,
        Math.cos(angle) * speed, Math.sin(angle) * speed,
        color,
        opts.lifeMin + Math.random() * (opts.lifeMax - opts.lifeMin),
        opts.sizeMin + Math.random() * (opts.sizeMax - opts.sizeMin),
        opts
      );
    }
  }

  function spawnCrackle(x, y, color, count, scale) {
    for (var i = 0; i < count; i++) {
      var angle = Math.random() * TAU;
      var speed = (90 + Math.random() * 240) * scale;
      var sparkColor = Math.random() < 0.55 ? GOLD : (Math.random() < 0.5 ? WARM_WHITE : color);
      addParticle(
        x, y,
        Math.cos(angle) * speed, Math.sin(angle) * speed,
        sparkColor,
        0.85 + Math.random() * 0.75,
        8 + Math.random() * 4,
        { drag: 1.7, gravity: 70, twinkle: true }
      );
    }
  }

  function spawnRing(x, y, colorA, colorB, count, scale) {
    var speed = (250 + Math.random() * 45) * scale;
    var rotation = Math.random() * TAU;
    var squash = 0.36 + Math.random() * 0.3;
    var alternating = colorA !== colorB;
    for (var i = 0; i < count; i++) {
      var angle = rotation + (i / count) * TAU;
      var particleSpeed = speed * (0.94 + Math.random() * 0.12);
      addParticle(
        x, y,
        Math.cos(angle) * particleSpeed, Math.sin(angle) * particleSpeed * squash,
        alternating && i % 2 ? colorB : colorA,
        1.2 + Math.random() * 0.45,
        11 + Math.random() * 4,
        { drag: 1.4, gravity: 55 }
      );
    }
    // A small inner burst gives the ring a bright core.
    spawnPeony(x, y, colorA, colorA, Math.round(count * 0.22), 90 * scale, 190 * scale, {
      lifeMin: 0.9, lifeMax: 1.3, sizeMin: 10, sizeMax: 13, drag: 1.6, gravity: 60
    });
  }

  function spawnWillow(x, y, colorA, colorB, count, scale) {
    for (var i = 0; i < count; i++) {
      var angle = Math.random() * TAU;
      var speed = (150 + Math.random() * 175) * scale;
      var color = Math.random() < 0.35 ? colorB : colorA;
      addParticle(
        x, y,
        Math.cos(angle) * speed, Math.sin(angle) * speed,
        color,
        1.9 + Math.random() * 0.95,
        12 + Math.random() * 5,
        { drag: 0.85, gravity: 155 }
      );
    }
  }

  function spawnPalm(x, y, colorA, colorB, count, scale) {
    for (var i = 0; i < count; i++) {
      var angle = (i / count) * TAU + Math.random() * 0.18;
      var speed = (230 + Math.random() * 100) * scale;
      var color = i % 2 ? colorA : colorB;
      var cos = Math.cos(angle);
      var sin = Math.sin(angle);
      addParticle(
        x, y, cos * speed, sin * speed,
        color,
        1.7 + Math.random() * 0.65,
        17 + Math.random() * 6,
        { drag: 1.05, gravity: 125 }
      );
      // Two lighter side sparks make each arm look like a palm frond.
      for (var j = 0; j < 2; j++) {
        var spread = (Math.random() - 0.5) * 0.28;
        var sideSpeed = speed * (0.74 + Math.random() * 0.18);
        addParticle(
          x, y,
          Math.cos(angle + spread) * sideSpeed, Math.sin(angle + spread) * sideSpeed,
          color,
          1.25 + Math.random() * 0.6,
          10 + Math.random() * 4,
          { drag: 1.15, gravity: 120 }
        );
      }
    }
  }

  function explode(rocket) {
    var x = rocket.x;
    var y = rocket.y;
    var scale = viewScale();
    var dens = density();
    var primary = rocket.color;
    var secondary = rocket.secondary;

    addFlash(x, y, primary, (width < 600 ? 135 : 195) * scale);

    if (rocket.shell === 'peony') {
      spawnPeony(x, y, primary, secondary, Math.round(68 * dens), 185 * scale, 350 * scale, {
        lifeMin: 1.15, lifeMax: 1.75, sizeMin: 11, sizeMax: 16, drag: 1.55, gravity: 75
      });
    } else if (rocket.shell === 'crackle') {
      spawnPeony(x, y, primary, secondary, Math.round(52 * dens), 180 * scale, 335 * scale, {
        lifeMin: 1.1, lifeMax: 1.65, sizeMin: 11, sizeMax: 15, drag: 1.6, gravity: 72
      });
      spawnCrackle(x, y, primary, Math.round(28 * dens), scale);
    } else if (rocket.shell === 'ring') {
      spawnRing(x, y, primary, secondary, Math.round(58 * dens), scale);
    } else if (rocket.shell === 'willow') {
      spawnWillow(x, y, GOLD, Math.random() < 0.4 ? AMBER : primary, Math.round(58 * dens), scale);
    } else {
      spawnPalm(x, y, primary, secondary, Math.max(12, Math.round(18 * dens)), scale);
    }
  }

  function launchRocket() {
    var x = width * (0.12 + Math.random() * 0.76);
    var targetX = x + (Math.random() - 0.5) * width * 0.16;
    targetX = Math.max(width * 0.08, Math.min(width * 0.92, targetX));
    var targetY = height * (0.12 + Math.random() * 0.3);
    var travel = 0.82 + Math.random() * 0.32;
    var gravity = 260;
    var startY = height + 12;
    var vy = (targetY - startY) / travel + 0.5 * gravity * travel;
    var vx = (targetX - x) / travel;
    var primary = pickColor();
    var secondary = Math.random() < 0.45 ? pickColor() : primary;
    rockets.push({
      x: x,
      y: startY,
      vx: vx,
      vy: vy,
      gravity: gravity,
      age: 0,
      travel: travel,
      shell: pickShell(),
      color: primary,
      secondary: secondary,
      trailClock: 0
    });
  }

  function resize() {
    if (!canvas) return;
    width = canvas.clientWidth || window.innerWidth;
    height = canvas.clientHeight || window.innerHeight;
    dpr = Math.min(window.devicePixelRatio || 1, 1.75);
    canvas.width = Math.max(1, Math.floor(width * dpr));
    canvas.height = Math.max(1, Math.floor(height * dpr));
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
  }

  function update(dt) {
    launchClock -= dt;
    if (launchClock <= 0) {
      if (rockets.length < 10) launchRocket();
      if (openingLeft > 0) {
        openingLeft--;
        launchClock = 0.3 + Math.random() * 0.15;
      } else if (volleyLeft > 0) {
        volleyLeft--;
        launchClock = 0.22 + Math.random() * 0.12;
      } else if (Math.random() < 0.14) {
        volleyLeft = 1 + Math.floor(Math.random() * 2);
        launchClock = 0.22;
      } else {
        launchClock = 0.85 + Math.random() * 1.0;
      }
    }

    for (var i = flashes.length - 1; i >= 0; i--) {
      flashes[i].life -= dt;
      if (flashes[i].life <= 0) {
        flashes[i] = flashes[flashes.length - 1];
        flashes.pop();
      }
    }

    for (var r = rockets.length - 1; r >= 0; r--) {
      var rocket = rockets[r];
      rocket.age += dt;
      rocket.vy += rocket.gravity * dt;
      rocket.x += rocket.vx * dt;
      rocket.y += rocket.vy * dt;
      rocket.trailClock -= dt;
      if (rocket.trailClock <= 0) {
        rocket.trailClock = 0.018;
        addParticle(
          rocket.x + (Math.random() - 0.5) * 3,
          rocket.y + Math.random() * 5,
          -rocket.vx * 0.06 + (Math.random() - 0.5) * 28,
          18 + Math.random() * 34,
          WARM_WHITE,
          0.3 + Math.random() * 0.35,
          7 + Math.random() * 4,
          { drag: 0.9, gravity: 28 }
        );
      }
      if (rocket.age >= rocket.travel) {
        explode(rocket);
        rockets[r] = rockets[rockets.length - 1];
        rockets.pop();
      }
    }

    for (var p = particles.length - 1; p >= 0; p--) {
      var particle = particles[p];
      var damping = Math.exp(-particle.drag * dt);
      particle.vx *= damping;
      particle.vy = particle.vy * damping + particle.gravity * dt;
      particle.x += particle.vx * dt;
      particle.y += particle.vy * dt;
      particle.life -= dt;
      if (particle.life <= 0 || particle.y > height + 90 || particle.x < -140 || particle.x > width + 140) {
        particles[p] = particles[particles.length - 1];
        particles.pop();
      }
    }
  }

  function render(dt) {
    // Fade old pixels by erasing alpha, so the page behind stays fully visible.
    var fade = 1 - Math.exp(-dt * 5.6);
    ctx.globalAlpha = 1;
    ctx.globalCompositeOperation = 'destination-out';
    ctx.fillStyle = 'rgba(0,0,0,' + fade + ')';
    ctx.fillRect(0, 0, width, height);
    ctx.globalCompositeOperation = 'lighter';

    var i;
    for (i = 0; i < flashes.length; i++) {
      var flash = flashes[i];
      var flashRatio = Math.max(0, flash.life / flash.maxLife);
      var flashSize = flash.size * (1.15 - 0.25 * flashRatio);
      ctx.globalAlpha = Math.pow(flashRatio, 2.2) * 0.75;
      ctx.drawImage(glowSprite(flash.color), flash.x - flashSize / 2, flash.y - flashSize / 2, flashSize, flashSize);
    }

    for (i = 0; i < rockets.length; i++) {
      var rocket = rockets[i];
      var rocketSize = 15;
      ctx.globalAlpha = 0.9;
      ctx.drawImage(glowSprite(WARM_WHITE), rocket.x - rocketSize / 2, rocket.y - rocketSize / 2, rocketSize, rocketSize);
    }

    for (i = 0; i < particles.length; i++) {
      var particle = particles[i];
      var ratio = Math.max(0, particle.life / particle.maxLife);
      var alpha = Math.pow(ratio, 0.95) * 0.82;
      if (particle.twinkle) {
        alpha *= 0.55 + 0.45 * Math.sin(particle.twinklePhase + (particle.maxLife - particle.life) * particle.twinkleRate);
      }
      var size = particle.size * (0.65 + 0.35 * ratio);
      ctx.globalAlpha = Math.max(0, Math.min(1, alpha));
      ctx.drawImage(glowSprite(particle.color), particle.x - size / 2, particle.y - size / 2, size, size);
    }
    ctx.globalAlpha = 1;
    ctx.globalCompositeOperation = 'source-over';
  }

  function frame(timestamp) {
    if (stopped || !running) return;
    if (nowMs() >= endMs) { stop(); return; }
    if (!lastFrame) lastFrame = timestamp;
    var dt = (timestamp - lastFrame) / 1000;
    lastFrame = timestamp;
    if (dt > 0.05) dt = 0.05;
    if (dt < 0) dt = 0;
    update(dt);
    render(dt);
    rafId = window.requestAnimationFrame(frame);
  }

  function pause() {
    if (!running) return;
    running = false;
    if (rafId !== null) window.cancelAnimationFrame(rafId);
    rafId = null;
  }

  function run() {
    if (stopped || !started || running) return;
    if (nowMs() >= endMs) { stop(); return; }
    if (document.hidden) return;
    running = true;
    lastFrame = 0;
    rafId = window.requestAnimationFrame(frame);
  }

  function onVisibilityChange() {
    if (document.hidden) pause(); else run();
  }

  function ensureCanvas() {
    canvas = document.getElementById('holiday-fireworks');
    if (!canvas) {
      canvas = document.createElement('canvas');
      canvas.id = 'holiday-fireworks';
      body.appendChild(canvas);
    }
    canvas.className = 'ds-fireworks';
    canvas.setAttribute('aria-hidden', 'true');
  }

  function stop() {
    if (stopped) return;
    stopped = true;
    started = false;
    pause();
    window.removeEventListener('resize', resize);
    document.removeEventListener('visibilitychange', onVisibilityChange);
    rockets.length = 0;
    particles.length = 0;
    flashes.length = 0;
    if (canvas && canvas.parentNode) canvas.parentNode.removeChild(canvas);
    canvas = null;
    ctx = null;
  }

  function start() {
    if (stopped || started) return;
    if (nowMs() >= endMs) { stop(); return; }

    started = true;
    ensureCanvas();
    ctx = canvas.getContext('2d');
    if (!ctx) { stop(); return; }
    resize();
    openingLeft = width < 600 ? 1 : 2;
    launchClock = 0;
    volleyLeft = 0;
    window.addEventListener('resize', resize);
    document.addEventListener('visibilitychange', onVisibilityChange);
    scheduleAt(endMs, stop);
    run();
  }

  if (nowMs() < startMs) {
    scheduleAt(startMs, start);
  } else {
    start();
  }
})();
