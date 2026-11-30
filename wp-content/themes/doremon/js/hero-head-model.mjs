/* Original geometry and visor shader for the rental site's robot. */
export function createRobotHead(T) {
  const root = new T.Group();
  const head = new T.Group();
  root.add(head);
  head.rotation.set(0.04, -0.22, 0);
  const shell = new T.MeshPhysicalMaterial({ color: 0x202834, metalness: 0.78, roughness: 0.24, clearcoat: 0.9, clearcoatRoughness: 0.18 });
  const trim = new T.MeshStandardMaterial({ color: 0x637080, metalness: 0.85, roughness: 0.3 });
  const rubber = new T.MeshStandardMaterial({ color: 0x070d15, metalness: 0.2, roughness: 0.6 });
  const cyan = new T.MeshBasicMaterial({ color: 0x72e6ff });
  const purple = new T.MeshBasicMaterial({ color: 0xa878ff });
  function mesh(geometry, material, position, scale, parent = head) {
    const object = new T.Mesh(geometry, material);
    object.position.set(...position);
    if (scale) object.scale.set(...scale);
    parent.add(object);
    return object;
  }
  const sphere = new T.SphereGeometry(1, 48, 32);
  mesh(sphere, shell, [0, 0.13, 0], [1.02, 1.2, 0.87]);
  mesh(sphere, trim, [0, -0.67, 0.18], [0.73, 0.51, 0.66]);
  mesh(sphere, shell, [0, -0.69, 0.25], [0.69, 0.46, 0.65]);

  // The goggles curve around the front of the helmet, including their bevels.
  const outline = new T.Shape();
  outline.moveTo(-0.98, 0.28);
  outline.quadraticCurveTo(0, 0.5, 0.98, 0.28);
  outline.quadraticCurveTo(1.12, 0.2, 1.03, -0.21);
  outline.quadraticCurveTo(0.91, -0.42, 0.34, -0.3);
  outline.quadraticCurveTo(0.17, -0.25, 0.14, -0.1);
  outline.quadraticCurveTo(0, 0.07, -0.14, -0.1);
  outline.quadraticCurveTo(-0.17, -0.25, -0.34, -0.3);
  outline.quadraticCurveTo(-0.91, -0.42, -1.03, -0.21);
  outline.quadraticCurveTo(-1.12, 0.2, -0.98, 0.28);
  function curve(geometry) {
    const points = geometry.attributes.position;
    for (let i = 0; i < points.count; i++) points.setZ(i, points.getZ(i) - 0.2 * points.getX(i) ** 2);
    geometry.computeVertexNormals();
    return geometry;
  }
  const frame = curve(new T.ExtrudeGeometry(outline, { depth: 0.11, bevelEnabled: true, bevelThickness: 0.045, bevelSize: 0.045, bevelSegments: 3, steps: 1, curveSegments: 24 }));
  mesh(frame, trim, [0, 0.23, 0.79]);
  mesh(frame, rubber, [0, 0.23, 0.82], [0.98, 0.98, 1]);

  const visor = new T.ShaderMaterial({
    uniforms: { uTime: { value: 0 }, uPalette: { value: 0 } },
    vertexShader: `varying vec2 vFace;
      void main() { vFace = position.xy; gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0); }`,
    fragmentShader: `precision highp float;
      varying vec2 vFace;
      uniform float uTime;
      uniform float uPalette;
      float ring(vec2 p, vec2 center) { float d = length(p - center); return 1.0 - smoothstep(0.012, 0.032, abs(d - 0.125)); }
      void main() {
        vec2 p = vFace;
        float phase = p.x * 1.55 + uTime * 0.15 + uPalette * 1.7;
        vec3 neon = 0.55 + 0.45 * cos(phase + vec3(0.0, 2.1, 4.2));
        vec3 color = neon * 0.48;
        float eyes = max(ring(p, vec2(-0.48, 0.025)), ring(p, vec2(0.48, 0.025)));
        float glow = exp(-18.0 * abs(length(p - vec2(-0.48, 0.025)) - 0.125)) + exp(-18.0 * abs(length(p - vec2(0.48, 0.025)) - 0.125));
        color += vec3(0.5, 0.94, 1.0) * (eyes * 1.4 + glow * 0.23);
        float scan = 0.89 + 0.11 * sin(p.y * 230.0 + uTime * 2.0);
        color *= scan;
        float reflection = exp(-pow((p.y - 0.19 - p.x * 0.06) * 28.0, 2.0));
        color += vec3(0.4, 0.7, 0.8) * reflection * 0.32;
        gl_FragColor = vec4(color, 1.0);
        #include <tonemapping_fragment>
        #include <colorspace_fragment>
      }`,
  });
  mesh(curve(new T.ShapeGeometry(outline, 32)), visor, [0, 0.23, 0.994], [0.93, 0.88, 1]);

  for (const side of [-1, 1]) {
    mesh(sphere, shell, [side * 0.68, -0.48, 0.52], [0.3, 0.4, 0.3]);
    const ear = mesh(new T.CylinderGeometry(0.37, 0.37, 0.23, 48), rubber, [side * 1.03, 0.13, 0]);
    ear.rotation.z = Math.PI / 2;
    const plate = mesh(new T.CylinderGeometry(0.29, 0.29, 0.245, 48), trim, [side * 1.06, 0.13, 0]);
    plate.rotation.z = Math.PI / 2;
    const earRing = mesh(new T.TorusGeometry(0.22, 0.023, 8, 48), side < 0 ? purple : cyan, [side * 1.2, 0.13, 0]);
    earRing.rotation.y = Math.PI / 2;
    const earCenter = mesh(new T.CylinderGeometry(0.17, 0.17, 0.26, 32), shell, [side * 1.08, 0.13, 0]);
    earCenter.rotation.z = Math.PI / 2;
    for (let i = 0; i < 3; i++) {
      const vent = mesh(new T.BoxGeometry(0.15, 0.028, 0.025), cyan, [side * 0.67, -0.55 - i * 0.085, 0.793]);
      vent.rotation.z = side * 0.22;
    }
  }
  const mask = new T.Shape();
  mask.moveTo(-0.18, 0.24); mask.lineTo(0.18, 0.24); mask.lineTo(0.35, -0.14);
  mask.quadraticCurveTo(0.31, -0.36, 0, -0.39); mask.quadraticCurveTo(-0.31, -0.36, -0.35, -0.14); mask.closePath();
  mesh(new T.ExtrudeGeometry(mask, { depth: 0.09, bevelEnabled: true, bevelSegments: 3, bevelSize: 0.035, bevelThickness: 0.025, steps: 1 }), shell, [0, -0.5, 0.79]);
  for (let i = -2; i <= 2; i++) mesh(new T.BoxGeometry(0.035, 0.21 - Math.abs(i) * 0.025, 0.018), rubber, [i * 0.09, -0.58, 0.921]);
  for (let i = 0; i < 2; i++) mesh(new T.CylinderGeometry(0.36, 0.4, 0.09, 48), i ? rubber : trim, [0, -1.12 - i * 0.1, 0.02]);
  const forehead = mesh(new T.BoxGeometry(0.22, 0.045, 0.035), cyan, [0, 0.89, 0.679]);
  forehead.rotation.x = -0.55;

  const halo = new T.Group();
  root.add(halo);
  const orbitMaterial = new T.MeshBasicMaterial({ color: 0x72e6ff, transparent: true, opacity: 0.24 });
  const orbit = mesh(new T.TorusGeometry(1.62, 0.008, 6, 120), orbitMaterial, [0, 0, -0.72], null, halo);
  orbit.rotation.set(0.25, -0.3, 0);
  const base = mesh(new T.TorusGeometry(0.86, 0.009, 6, 80), orbitMaterial, [0, -1.59, 0], [1, 1, 1], root);
  base.rotation.x = Math.PI / 2;
  const particles = [];
  for (let i = 0; i < 40; i++) {
    const angle = i * 2.39996;
    const radius = 1.55 + (i % 7) * 0.08;
    particles.push(Math.cos(angle) * radius, Math.sin(angle) * radius, -0.7 - (i % 3) * 0.3);
  }
  const stars = new T.BufferGeometry();
  stars.setAttribute('position', new T.Float32BufferAttribute(particles, 3));
  halo.add(new T.Points(stars, new T.PointsMaterial({ color: 0xb6c9e9, size: 0.018, transparent: true, opacity: 0.65, depthWrite: false })));
  return { root, head, halo, visor };
}
