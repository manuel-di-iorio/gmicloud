// Holiday theme: New Year 2027 countdown, snowfall.
(function () {
  'use strict';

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

  // Countdown: New Year 2027, then Epiphany 2027, then a greeting.
  var countdown = document.querySelector('[data-holiday-countdown]');
  if (countdown) {
    var newYear = new Date(2027, 0, 1, 0, 0, 0);
    var epiphanyEnd = new Date(2027, 0, 7, 0, 0, 0);
    var labels = {
      newYear: countdown.getAttribute('data-label-newyear') || '',
      epiphany: countdown.getAttribute('data-label-epiphany') || '',
      done: countdown.getAttribute('data-label-done') || ''
    };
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
      var now = new Date();
      var target = now < newYear ? newYear : (now < epiphanyEnd ? epiphanyEnd : null);
      if (!target) {
        if (labelEl) labelEl.textContent = labels.done;
        if (unitsEl) unitsEl.hidden = true;
        if (doneEl) doneEl.hidden = true;
        return;
      }
      if (labelEl) labelEl.textContent = target === newYear ? labels.newYear : labels.epiphany;
      if (doneEl) doneEl.hidden = true;
      if (unitsEl) unitsEl.hidden = false;
      var diff = Math.max(0, Math.floor((target.getTime() - now.getTime()) / 1000));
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
      if (rafId !== null) return;
      rafId = window.requestAnimationFrame(frame);
    }
    function stop() {
      if (rafId === null) return;
      window.cancelAnimationFrame(rafId);
      rafId = null;
    }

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
