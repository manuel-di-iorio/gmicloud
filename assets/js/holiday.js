// Holiday theme: New Year 2027 countdown, snowfall.
// Active until Epiphany ends (7 January 2027, 00:00 Europe/Rome).
(function () {
  'use strict';

  var body = document.body;
  var defaultNewYear = new Date(2027, 0, 1, 0, 0, 0).getTime();
  var defaultEnd = new Date(2027, 0, 7, 0, 0, 0).getTime();
  function readTimeAttr(name, fallback) {
    var raw = body ? body.getAttribute(name) : null;
    var parsed = raw !== null ? parseInt(raw, 10) : NaN;
    return isNaN(parsed) ? fallback : parsed;
  }
  var epiphanyEnd = new Date(readTimeAttr('data-holiday-until', defaultEnd));
  var newYear = new Date(readTimeAttr('data-holiday-newyear', defaultNewYear));
  // Local previews pass an offset so JS uses the same simulated clock as PHP.
  var clockOffset = readTimeAttr('data-holiday-now-offset', 0);
  function nowMs() { return Date.now() + clockOffset; }
  var cleanupDone = false;
  var stopSnow = function () {};

  function cleanupHoliday() {
    if (cleanupDone) return;
    cleanupDone = true;
    stopSnow();
    var nodes = document.querySelectorAll('#holiday-banner, .ds-holiday-snow, .ds-holiday-hat, .ds-holiday-garland, .ds-holiday-section');
    for (var i = 0; i < nodes.length; i++) {
      if (nodes[i].parentNode) nodes[i].parentNode.removeChild(nodes[i]);
    }
    if (document.body) document.body.style.setProperty('--ds-holiday-banner-height', '0px');
  }

  if (nowMs() >= epiphanyEnd.getTime()) {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', cleanupHoliday);
    } else {
      cleanupHoliday();
    }
    return;
  }

  // Remove the whole theme as soon as Epiphany ends, even without a reload.
  function scheduleCleanup() {
    var delay = epiphanyEnd.getTime() - nowMs();
    if (delay <= 0) { cleanupHoliday(); return; }
    if (delay > 2147483647) {
      setTimeout(scheduleCleanup, 2147483647);
    } else {
      setTimeout(cleanupHoliday, delay + 50);
    }
  }
  scheduleCleanup();

  // Keep the sidebar and landing header below the banner and push the page
  // content down by the real banner height.
  var banner = document.getElementById('holiday-banner');
  if (banner) {
    var syncBanner = function () {
      document.body.style.setProperty('--ds-holiday-banner-height', banner.offsetHeight + 'px');
    };
    syncBanner();
    window.addEventListener('resize', syncBanner);
    if (window.ResizeObserver) new ResizeObserver(syncBanner).observe(banner);
  }

  // Countdown to New Year 2027 only; once it arrives, show the greeting.
  var countdown = document.querySelector('[data-holiday-countdown]');
  if (countdown) {
    var labelNewYear = countdown.getAttribute('data-label-newyear') || '';
    var labelEl = countdown.querySelector('.ds-holiday-countdown__label');
    var unitsEl = countdown.querySelector('.ds-holiday-countdown__units');
    var doneEl = countdown.querySelector('.ds-holiday-countdown__done');
    var units = {
      days: countdown.querySelector('[data-unit="days"]'),
      hours: countdown.querySelector('[data-unit="hours"]'),
      minutes: countdown.querySelector('[data-unit="minutes"]'),
      seconds: countdown.querySelector('[data-unit="seconds"]')
    };

    function pad(n) { return n < 10 ? '0' + n : String(n); }

    function tick() {
      var now = new Date(nowMs());
      if (now >= epiphanyEnd) {
        cleanupHoliday();
        return;
      }
      if (now >= newYear) {
        if (labelEl) labelEl.hidden = true;
        if (unitsEl) unitsEl.hidden = true;
        if (doneEl) doneEl.hidden = false;
        return;
      }
      if (labelEl) {
        labelEl.hidden = false;
        labelEl.textContent = labelNewYear;
      }
      if (unitsEl) unitsEl.hidden = false;
      if (doneEl) doneEl.hidden = true;
      var diff = Math.max(0, Math.floor((newYear.getTime() - now.getTime()) / 1000));
      if (units.days) units.days.textContent = String(Math.floor(diff / 86400));
      if (units.hours) units.hours.textContent = pad(Math.floor((diff % 86400) / 3600));
      if (units.minutes) units.minutes.textContent = pad(Math.floor((diff % 3600) / 60));
      if (units.seconds) units.seconds.textContent = pad(diff % 60);
      setTimeout(tick, 1000);
    }
    tick();
  }

  // Snowfall on a fixed canvas, skipped for reduced motion or data saving.
  function startSnow() {
    if (cleanupDone) return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    if (navigator.connection && navigator.connection.saveData) return;
    if (!document.createElement('canvas').getContext) return;

    var canvas = document.createElement('canvas');
    canvas.className = 'ds-holiday-snow';
    canvas.setAttribute('aria-hidden', 'true');
    document.body.appendChild(canvas);
    var ctx = canvas.getContext('2d');
    if (!ctx) { canvas.remove(); return; }

    var flakes = [];
    var width = 0;
    var height = 0;
    var dpr = 1;
    var removed = false;

    function resetFlake(flake, randomY) {
      flake.x = Math.random() * width;
      flake.y = randomY ? Math.random() * height : -8;
      flake.r = 1 + Math.random() * 2.2;
      flake.speed = 0.4 + Math.random() * 1.1;
      flake.drift = (Math.random() - 0.5) * 0.6;
      flake.phase = Math.random() * Math.PI * 2;
      flake.alpha = 0.35 + Math.random() * 0.5;
    }

    function resize() {
      width = window.innerWidth;
      height = window.innerHeight;
      dpr = Math.min(window.devicePixelRatio || 1, 1.5);
      canvas.width = Math.floor(width * dpr);
      canvas.height = Math.floor(height * dpr);
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      var target = Math.max(36, Math.min(130, Math.floor(width / 14)));
      while (flakes.length < target) {
        var flake = {};
        resetFlake(flake, true);
        flakes.push(flake);
      }
      flakes.length = target;
    }

    var rafId = null;
    function frame() {
      if (removed) return;
      ctx.clearRect(0, 0, width, height);
      ctx.fillStyle = '#ffffff';
      for (var i = 0; i < flakes.length; i++) {
        var f = flakes[i];
        f.phase += 0.015;
        f.y += f.speed;
        f.x += f.drift + Math.sin(f.phase) * 0.35;
        if (f.y - f.r > height || f.x < -10 || f.x > width + 10) {
          resetFlake(f, false);
        }
        ctx.globalAlpha = f.alpha;
        ctx.beginPath();
        ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
        ctx.fill();
      }
      ctx.globalAlpha = 1;
      rafId = window.requestAnimationFrame(frame);
    }

    function start() {
      if (removed || rafId !== null) return;
      rafId = window.requestAnimationFrame(frame);
    }
    function stop() {
      if (rafId === null) return;
      window.cancelAnimationFrame(rafId);
      rafId = null;
    }

    stopSnow = function () {
      if (removed) return;
      removed = true;
      stop();
      window.removeEventListener('resize', resize);
      if (canvas.parentNode) canvas.parentNode.removeChild(canvas);
    };

    resize();
    start();
    window.addEventListener('resize', resize);
    document.addEventListener('visibilitychange', function () {
      if (document.hidden) stop(); else start();
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', startSnow);
  } else {
    startSnow();
  }
})();
