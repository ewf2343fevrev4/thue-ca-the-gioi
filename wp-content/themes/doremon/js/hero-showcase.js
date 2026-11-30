/**
 * 3D Revolving Glass Showcase (Thang kính xoay 3D Game & Quần áo)
 * Smooth 60fps CSS 3D Transforms with Inertia Drag & Touch Physics.
 */
(() => {
	'use strict';

	const host = document.getElementById('heroShowcase');
	if (!host) return;

	const rotor = document.getElementById('showcaseRotor');
	if (!rotor) return;

	const cards = Array.from(host.querySelectorAll('.showcase-card'));
	if (!cards.length) return;

	const prevBtn = document.getElementById('showcasePrev');
	const nextBtn = document.getElementById('showcaseNext');
	const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

	const count = cards.length;
	const angleStep = 360 / count;

	// State variables
	let currentRotation = 0;
	let targetRotation = 0;
	let velocity = 0;
	let isDragging = false;
	let isHovered = false;
	let isTargetAnimating = false;
	let hasDragged = false;

	let startX = 0;
	let lastX = 0;
	let lastMoveTime = 0;
	let lastFrameTime = performance.now();
	let suppressClickTimer = null;
	let suppressClick = false;

	// Speed settings
	const autoSpinSpeed = reducedMotion.matches ? 0 : 8.5; // degrees per second
	const friction = 0.935; // momentum friction decay

	// ==========================================
	// DEMON EYES TRACKING & BLINKING LOGIC
	// ==========================================
	const demonEyes = document.getElementById('demonEyes');
	const leftPupil = document.getElementById('leftPupil');
	const rightPupil = document.getElementById('rightPupil');
	let updateDemonEyes = () => {};

	if (demonEyes && leftPupil && rightPupil) {
		const demonSvg = demonEyes.querySelector('svg');
		let mouseScreenX = window.innerWidth * 0.5;
		let mouseScreenY = window.innerHeight * 0.4;
		let currL = { x: 0, y: 0 };
		let currR = { x: 0, y: 0 };
		let targetL = { x: 0, y: 0 };
		let targetR = { x: 0, y: 0 };

		window.addEventListener('pointermove', (e) => {
			mouseScreenX = e.clientX;
			mouseScreenY = e.clientY;
		}, { passive: true });

		// Click reaction: angry demonic energy burst!
		demonEyes.addEventListener('click', (e) => {
			e.stopPropagation();
			demonEyes.classList.add('is-angry');
			setTimeout(() => {
				demonEyes.classList.remove('is-angry');
			}, 600);
		});

		updateDemonEyes = () => {
			if (!demonSvg) return;
			const rect = demonSvg.getBoundingClientRect();
			if (!rect.width || !rect.height) return;

			const scaleX = rect.width / 160;
			const scaleY = rect.height / 50;

			const leftEyeX = rect.left + 43 * scaleX;
			const leftEyeY = rect.top + 24 * scaleY;
			const rightEyeX = rect.left + 117 * scaleX;
			const rightEyeY = rect.top + 24 * scaleY;

			// Left eye gaze
			const dxL = mouseScreenX - leftEyeX;
			const dyL = mouseScreenY - leftEyeY;
			const distL = Math.hypot(dxL, dyL);
			const angleL = Math.atan2(dyL, dxL);
			const factorL = Math.min(distL / 420, 1);
			targetL.x = Math.cos(angleL) * 8.5 * factorL;
			targetL.y = Math.sin(angleL) * 4.2 * factorL;

			// Right eye gaze
			const dxR = mouseScreenX - rightEyeX;
			const dyR = mouseScreenY - rightEyeY;
			const distR = Math.hypot(dxR, dyR);
			const angleR = Math.atan2(dyR, dxR);
			const factorR = Math.min(distR / 420, 1);
			targetR.x = Math.cos(angleR) * 8.5 * factorR;
			targetR.y = Math.sin(angleR) * 4.2 * factorR;

			// Smooth easing (lerp)
			currL.x += (targetL.x - currL.x) * 0.16;
			currL.y += (targetL.y - currL.y) * 0.16;
			currR.x += (targetR.x - currR.x) * 0.16;
			currR.y += (targetR.y - currR.y) * 0.16;

			leftPupil.setAttribute('transform', `translate(${currL.x.toFixed(2)}, ${currL.y.toFixed(2)})`);
			rightPupil.setAttribute('transform', `translate(${currR.x.toFixed(2)}, ${currR.y.toFixed(2)})`);

			// Narrow eyes when cursor comes close
			if (Math.min(distL, distR) < 140) {
				demonEyes.classList.add('is-narrowed');
			} else {
				demonEyes.classList.remove('is-narrowed');
			}
		};

		// Periodic realistic blinking
		const scheduleDemonBlink = () => {
			const delay = 3200 + Math.random() * 4000;
			setTimeout(() => {
				demonEyes.classList.add('is-blinking');
				setTimeout(() => {
					demonEyes.classList.remove('is-blinking');
					// 25% chance of double blink
					if (Math.random() < 0.25) {
						setTimeout(() => {
							demonEyes.classList.add('is-blinking');
							setTimeout(() => {
								demonEyes.classList.remove('is-blinking');
								scheduleDemonBlink();
							}, 110);
						}, 130);
					} else {
						scheduleDemonBlink();
					}
				}, 130);
			}, delay);
		};
		scheduleDemonBlink();
	}

	function getRadius() {
		const isMobile = window.innerWidth <= 680;
		const cardWidth = isMobile ? 170 : 215;
		const minRadius = isMobile ? 190 : 265;
		const calculated = Math.round((cardWidth / 2) / Math.tan(Math.PI / count)) + (isMobile ? 22 : 38);
		return Math.max(minRadius, calculated);
	}

	let currentRadius = getRadius();

	function updateCards3D() {
		const rad = (Math.PI / 180);

		cards.forEach((card, i) => {
			const baseAngle = i * angleStep;
			// Relative angle of card to camera (-180 to 180)
			const totalAngle = (baseAngle + currentRotation) % 360;
			const normalizedAngle = ((totalAngle + 540) % 360) - 180;
			const cosA = Math.cos(normalizedAngle * rad); // 1 = front, -1 = back

			// Visual depth attributes based on 3D position
			const depth01 = (cosA + 1) / 2; // 0 (back) to 1 (front)
			const opacity = 0.35 + (0.65 * depth01);
			const scale = 0.88 + (0.12 * depth01);
			const zIndex = Math.round(depth01 * 50);
			const blurPx = Math.max(0, (1 - cosA) * 0.7);
			const brightness = 0.72 + (0.28 * depth01);

			card.style.transform = `rotateY(${baseAngle}deg) translateZ(${currentRadius}px) scale(${scale})`;
			card.style.opacity = opacity.toFixed(3);
			card.style.zIndex = zIndex;
			card.style.filter = `brightness(${brightness.toFixed(3)}) blur(${blurPx.toFixed(2)}px)`;
			
			// Only allow clicking and hovering when card is in the front hemisphere
			card.style.pointerEvents = cosA > 0.15 ? 'auto' : 'none';
		});

		rotor.style.transform = `rotateX(-4deg) rotateY(${currentRotation}deg)`;
	}

	// Main animation loop
	function tick(now) {
		const dt = Math.min((now - lastFrameTime) / 1000, 0.05);
		lastFrameTime = now;

		if (isDragging) {
			// Being actively dragged by user
		} else if (Math.abs(velocity) > 0.04) {
			// Inertia spin after drag release
			currentRotation += velocity;
			velocity *= friction;
		} else if (isTargetAnimating) {
			// Smoothly snap to target rotation from next/prev buttons
			const diff = targetRotation - currentRotation;
			if (Math.abs(diff) < 0.1) {
				currentRotation = targetRotation;
				isTargetAnimating = false;
			} else {
				currentRotation += diff * 0.12;
			}
		} else if (!isHovered && !reducedMotion.matches) {
			// Idle auto rotation
			currentRotation += autoSpinSpeed * dt;
		}

		updateCards3D();
		updateDemonEyes();
		requestAnimationFrame(tick);
	}

	// Pointer / Drag events (Pushing the revolving showcase)
	function onPointerDown(e) {
		// Only primary button or touch
		if (e.button && e.button !== 0) return;

		isDragging = true;
		hasDragged = false;
		isTargetAnimating = false;
		velocity = 0;

		startX = e.clientX;
		lastX = e.clientX;
		lastMoveTime = performance.now();

		if (host.setPointerCapture) {
			try { host.setPointerCapture(e.pointerId); } catch (err) {}
		}
	}

	function onPointerMove(e) {
		if (!isDragging) return;

		const dx = e.clientX - lastX;
		const totalDx = Math.abs(e.clientX - startX);

		if (totalDx > 6) {
			hasDragged = true;
			suppressClick = true;
		}

		lastX = e.clientX;
		const now = performance.now();
		const dt = Math.max(now - lastMoveTime, 1);
		lastMoveTime = now;

		// Immediate response to drag
		velocity = (dx / dt) * 14;
		currentRotation += dx * 0.42;
	}

	function onPointerUp(e) {
		if (!isDragging) return;
		isDragging = false;

		if (host.releasePointerCapture) {
			try { host.releasePointerCapture(e.pointerId); } catch (err) {}
		}

		// Keep suppressing click briefly so mouseup doesn't navigate
		if (hasDragged) {
			clearTimeout(suppressClickTimer);
			suppressClickTimer = setTimeout(() => {
				suppressClick = false;
			}, 200);
		} else {
			suppressClick = false;
		}
	}

	host.addEventListener('pointerdown', onPointerDown);
	window.addEventListener('pointermove', onPointerMove, { passive: true });
	window.addEventListener('pointerup', onPointerUp);
	window.addEventListener('pointercancel', onPointerUp);

	// Prevent click on card if user was dragging/swiping
	cards.forEach(card => {
		const link = card.querySelector('a');
		if (link) {
			link.addEventListener('click', (e) => {
				if (suppressClick || hasDragged) {
					e.preventDefault();
					e.stopPropagation();
				}
			});
		}

		// Pause auto-spin on hover so user can inspect details
		card.addEventListener('mouseenter', () => { isHovered = true; });
		card.addEventListener('mouseleave', () => { isHovered = false; });
	});

	// Next / Prev button controls
	if (prevBtn) {
		prevBtn.addEventListener('click', (e) => {
			e.stopPropagation();
			velocity = 0;
			targetRotation = Math.round(currentRotation / angleStep) * angleStep + angleStep;
			isTargetAnimating = true;
		});
	}

	if (nextBtn) {
		nextBtn.addEventListener('click', (e) => {
			e.stopPropagation();
			velocity = 0;
			targetRotation = Math.round(currentRotation / angleStep) * angleStep - angleStep;
			isTargetAnimating = true;
		});
	}

	// Handle screen resize
	window.addEventListener('resize', () => {
		currentRadius = getRadius();
		updateCards3D();
	}, { passive: true });

	// Pause when page is hidden to save battery
	document.addEventListener('visibilitychange', () => {
		if (document.hidden) {
			velocity = 0;
		} else {
			lastFrameTime = performance.now();
		}
	});

	// Initialize
	currentRadius = getRadius();
	updateCards3D();
	requestAnimationFrame(tick);
})();

