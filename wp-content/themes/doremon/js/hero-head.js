/* Local procedural 3D: no Spline account, remote model or iframe. */
(() => {
  'use strict';
  const host = document.getElementById('heroHead');
  if (!host) return;
  const scriptUrl = document.currentScript.src;
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');
  let started = false;

  async function start() {
    if (started) return;
    started = true;
    try {
      const THREE = await import(new URL('./vendor/three/three.module.min.js', scriptUrl).href);
      const { createRobotHead } = await import(new URL('./hero-head-model.mjs', scriptUrl).href);
      const canvas = host.querySelector('canvas');
      const renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: true, powerPreference: 'low-power' });
      renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.5));
      renderer.setClearColor(0x000000, 0);
      renderer.toneMapping = THREE.ACESFilmicToneMapping;
      renderer.toneMappingExposure = 1.3;
      const scene = new THREE.Scene();
      const camera = new THREE.PerspectiveCamera(36, 1, 0.1, 30);
      camera.position.set(0, 0.12, 6.5);
      camera.lookAt(0, 0, 0);
      scene.add(new THREE.HemisphereLight(0xcdeaff, 0x10101c, 2.5));
      const light = (color, intensity, x, y, z) => {
        const lamp = new THREE.DirectionalLight(color, intensity);
        lamp.position.set(x, y, z);
        scene.add(lamp);
      };
      light(0xe5f1ff, 5, -3, 4, 5);
      light(0x64edff, 4, 4, 1, -2);
      light(0xae68ff, 5, -3, -1, -2);

      // Procedural studio reflections, with no external textures to load.
      const studio = document.createElement('canvas');
      studio.width = 512; studio.height = 256;
      const ctx = studio.getContext('2d');
      ctx.fillStyle = '#10131d'; ctx.fillRect(0, 0, 512, 256);
      for (const [x, color] of [[85, '#d9efff'], [280, '#667da6'], [450, '#b7a8df']]) {
        const gradient = ctx.createRadialGradient(x, 100, 5, x, 100, 100);
        gradient.addColorStop(0, color); gradient.addColorStop(1, '#10131d');
        ctx.fillStyle = gradient; ctx.fillRect(x - 100, 0, 200, 256);
      }
      const texture = new THREE.CanvasTexture(studio);
      texture.mapping = THREE.EquirectangularReflectionMapping;
      texture.colorSpace = THREE.SRGBColorSpace;
      const pmrem = new THREE.PMREMGenerator(renderer);
      const environment = pmrem.fromEquirectangular(texture);
      scene.environment = environment.texture;
      texture.dispose(); pmrem.dispose();

      const robot = createRobotHead(THREE);
      scene.add(robot.root);
      let targetX = 0.04, targetY = -0.22;
      let frame = 0, lastTime = 0, elapsed = 0, active = true, lost = false;
      let colorTarget = 0, colorPhase = 0;
      function draw(now) {
        frame = 0;
        if (!active || document.hidden || lost) return;
        const dt = lastTime ? Math.min((now - lastTime) / 1000, 0.05) : 0;
        lastTime = now;
        if (!reduced.matches) elapsed += dt;
        const smoothing = reduced.matches ? 1 : 1 - Math.exp(-8 * dt);
        robot.head.rotation.x += (targetX - robot.head.rotation.x) * smoothing;
        robot.head.rotation.y += (targetY - robot.head.rotation.y) * smoothing;
        robot.head.rotation.z = reduced.matches ? 0 : Math.sin(elapsed * 0.55) * 0.025;
        robot.head.position.y = reduced.matches ? 0 : Math.sin(elapsed * 1.25) * 0.07;
        colorPhase += (colorTarget - colorPhase) * (reduced.matches ? 1 : 1 - Math.exp(-4 * dt));
        robot.visor.uniforms.uTime.value = elapsed;
        robot.visor.uniforms.uPalette.value = colorPhase;
        robot.halo.rotation.z = reduced.matches ? 0 : elapsed * 0.035;
        renderer.render(scene, camera);
        host.classList.add('is-ready');
        if (!reduced.matches) frame = requestAnimationFrame(draw);
      }
      function wake() {
        if (!frame && active && !document.hidden && !lost) frame = requestAnimationFrame(draw);
      }
      function pause() { cancelAnimationFrame(frame); frame = 0; lastTime = 0; }
      function resize() {
        const width = host.clientWidth, height = host.clientHeight;
        if (!width || !height) return;
        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        camera.position.z = Math.max(6.5, 5.7 / camera.aspect);
        camera.updateProjectionMatrix();
        wake();
      }
      const sizeObserver = new ResizeObserver(resize);
      sizeObserver.observe(host);
      const visibility = new IntersectionObserver(([entry]) => {
        active = entry.isIntersecting;
        if (active) wake(); else pause();
      });
      visibility.observe(host);
      window.addEventListener('pointermove', (event) => {
        if (!finePointer.matches || event.pointerType === 'touch' || !active) return;
        const bounds = host.getBoundingClientRect();
        targetY = THREE.MathUtils.clamp((event.clientX - bounds.left - bounds.width / 2) / (window.innerWidth * 0.5), -1, 1) * 0.65;
        targetX = THREE.MathUtils.clamp((event.clientY - bounds.top - bounds.height / 2) / (window.innerHeight * 0.5), -1, 1) * 0.3;
        wake();
      }, { passive: true });
      function rest() { targetX = 0.04; targetY = -0.22; wake(); }
      document.documentElement.addEventListener('pointerleave', rest);
      window.addEventListener('blur', rest);
      host.addEventListener('click', () => { colorTarget += 1; wake(); });
      reduced.addEventListener('change', () => { pause(); wake(); });
      document.addEventListener('visibilitychange', () => { if (document.hidden) pause(); else wake(); });
      canvas.addEventListener('webglcontextlost', (event) => {
        event.preventDefault(); lost = true; pause(); host.classList.remove('is-ready');
      });
      canvas.addEventListener('webglcontextrestored', () => { lost = false; resize(); wake(); });
      window.addEventListener('pagehide', pause);
      window.addEventListener('pageshow', wake);
      resize();
    } catch (error) {
      // Keep the local CSS illustration when WebGL2 or module loading is unavailable.
      host.classList.remove('is-ready');
      console.warn('Robot illustration is using its lightweight fallback.', error);
    }
  }
  if ('IntersectionObserver' in window) {
    const loader = new IntersectionObserver(([entry]) => {
      if (entry.isIntersecting) { loader.disconnect(); start(); }
    }, { rootMargin: '150px' });
    loader.observe(host);
  } else start();
})();
