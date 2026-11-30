/* Vanilla WordPress adaptation of the page-mascot sprite interaction. */
document.querySelectorAll('.game-mascot').forEach((button) => {
  'use strict';

  const body = button.querySelector('.game-mascot-body');
  const directions = button.querySelector('.game-mascot-directions');
  const reactions = button.querySelector('.game-mascot-reactions');
  const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  // Clockwise from right, expressed as indices in the 3 x 3 directions atlas.
  const clockwise = [5, 8, 7, 6, 3, 0, 1, 2];
  const sectorSize = Math.PI / 4;
  let sector = -1;
  let pointer = null;
  let frame = 0;
  let timers = [];
  let clicks = 0;
  let lastClick = 0;
  let bounce = null;

  const cell = (layer, index) => {
    layer.style.backgroundPosition = `${(index % 3) * 50}% ${Math.floor(index / 3) * 50}%`;
  };

  const center = () => {
    pointer = null;
    sector = -1;
    cell(directions, 4);
  };

  const aim = () => {
    frame = 0;
    if (!pointer || button.hidden) return;
    const box = button.getBoundingClientRect();
    const dx = pointer.x - (box.left + box.width / 2);
    const dy = pointer.y - (box.top + box.height / 2);
    if (Math.hypot(dx, dy) < box.width / 2) {
      sector = -1;
      cell(directions, 4);
      return;
    }
    const angle = Math.atan2(dy, dx);
    const difference = angle - sector * sectorSize;
    // A small buffer at sector boundaries prevents flickering between poses.
    if (sector !== -1 && Math.abs(Math.atan2(Math.sin(difference), Math.cos(difference))) < sectorSize / 2 + 0.12) return;
    sector = (Math.round(angle / sectorSize) + 8) % 8;
    cell(directions, clockwise[sector]);
  };

  const queueAim = () => {
    if (!frame) frame = window.requestAnimationFrame(aim);
  };

  window.addEventListener('pointermove', (event) => {
    if (!finePointer.matches || event.pointerType === 'touch') return;
    pointer = { x: event.clientX, y: event.clientY };
    queueAim();
  }, { passive: true });
  window.addEventListener('resize', queueAim, { passive: true });
  window.addEventListener('scroll', queueAim, { passive: true });
  window.addEventListener('blur', center);
  document.documentElement.addEventListener('pointerleave', center);

  const clearReaction = () => {
    timers.forEach(window.clearTimeout);
    timers = [];
    button.classList.remove('is-reacting');
    if (bounce) bounce.cancel();
  };

  button.addEventListener('click', () => {
    clearReaction();
    const now = Date.now();
    clicks = now - lastClick < 1600 ? clicks + 1 : 1;
    lastClick = now;
    button.classList.add('is-reacting');

    if (clicks >= 4) {
      clicks = 0;
      cell(reactions, 7);
      timers.push(window.setTimeout(clearReaction, 1100));
    } else {
      cell(reactions, 0);
      const payoff = [1, 2, 8][clicks - 1];
      timers.push(window.setTimeout(() => cell(reactions, payoff), 120));
      timers.push(window.setTimeout(clearReaction, 560));
    }

    if (!reducedMotion.matches && body.animate) {
      bounce = body.animate([
        { transform: 'scale(1, 1)', easing: 'ease-in' },
        { transform: 'scale(1.10, 0.86)', offset: 0.18, easing: 'ease-out' },
        { transform: 'scale(0.95, 1.08)', offset: 0.45, easing: 'ease-in-out' },
        { transform: 'scale(1.03, 0.97)', offset: 0.72, easing: 'ease-in-out' },
        { transform: 'scale(1, 1)' },
      ], { duration: 420, easing: 'linear' });
    }
  });

  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      clearReaction();
      center();
    }
  });
  button.hidden = false;
});
