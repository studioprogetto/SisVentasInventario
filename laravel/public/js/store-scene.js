(() => {
  'use strict';
  const holder = document.querySelector('[data-scene]');
  if (!holder || matchMedia('(max-width: 700px), (prefers-reduced-motion: reduce)').matches) return;
  function build() {
    if (!window.THREE || !holder.isConnected) return;
    const THREE = window.THREE;
    let renderer;
    try { renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'low-power' }); }
    catch { return; }
    renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 1.5));
    renderer.outputEncoding = THREE.sRGBEncoding;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = .86;
    renderer.setClearColor(0x000000, 0);
    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(35, 1, .1, 100);
    camera.position.set(7, 9, 11);
    camera.lookAt(0, 0, 0);
    const ambient = new THREE.HemisphereLight(0xf8f6e9, 0x244235, .86); scene.add(ambient);
    const sunlight = new THREE.DirectionalLight(0xffffff, .9); sunlight.position.set(-4, 12, 6); scene.add(sunlight);
    const group = new THREE.Group(); scene.add(group);
    const mat = color => new THREE.MeshStandardMaterial({ color, roughness: .82, metalness: .04 });
    const cream = mat(0xf0e9d9), white = mat(0xfaf9ef), green = mat(0x174f43), lime = mat(0xd8ef83), wood = mat(0xb99768), graphite = mat(0x243241), blue = mat(0x99b9b4);
    function box(w, h, d, material, x, y, z, rotation = 0) {
      const mesh = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), material);
      mesh.position.set(x, y, z); mesh.rotation.y = rotation; group.add(mesh); return mesh;
    }
    // Working surface, layered papers, a scale model, and drafting tools.
    box(9.4, .26, 7.5, wood, 0, -.32, 0);
    box(8.8, .04, 6.9, green, 0, -.17, 0);
    box(4.25, .055, 3.2, cream, -.9, -.105, -.35, -.19);
    box(4.05, .04, 3.05, white, -.69, -.06, -.17, .1);
    box(2.9, .045, 2.2, blue, 1.7, -.07, 1.2, -.28);
    box(2.9, .07, 2.2, white, 1.74, .03, 1.17, -.28);
    const base = box(2.35, .11, 2.2, cream, 1.05, .11, -.85, .22);
    const model = new THREE.Group(); model.rotation.y = .22; model.position.set(1.05, .16, -.85); group.add(model);
    function modelBox(w, h, d, x, y, z, material = white) {
      const mesh = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), material); mesh.position.set(x, y, z); model.add(mesh);
    }
    modelBox(1.35, .1, 1.22, 0, .13, 0, blue);
    modelBox(.9, .9, .12, -.5, .58, -.45);
    modelBox(.12, .9, .95, -.88, .58, .08);
    modelBox(1.65, .12, 1.1, -.15, 1.07, 0);
    modelBox(.7, .65, .1, .28, .46, .44);
    modelBox(.11, .65, .85, .57, .46, .03);
    box(4.6, .08, .22, lime, -.75, .04, 1.65, -.72);
    for (let i = 0; i < 14; i++) box(.012, .003, i % 5 === 0 ? .14 : .07, green, -2.5 + i * .19, .092, 2.15 - i * .12, -.72);
    const pencil = box(3.5, .12, .12, wood, -1.5, .12, -1.4, .46);
    const lead = new THREE.Mesh(new THREE.ConeGeometry(.075, .28, 6), graphite);
    lead.rotation.z = Math.PI / 2; lead.position.set(.1, .13, -.65); group.add(lead);
    const marker = box(2.4, .18, .18, graphite, -2.35, .14, .65, .85);
    box(.35, .21, .21, lime, -3.05, .14, -.32, .85);
    const ring = new THREE.Mesh(new THREE.TorusGeometry(.62, .11, 8, 28), lime);
    ring.rotation.x = -Math.PI / 2; ring.position.set(-2.75, .16, -1.75); group.add(ring);
    for (let i = 0; i < 3; i++) box(.48, .035, .48, i === 0 ? lime : cream, 2.95 + i * .1, -.06 + i * .055, -1.35 + i * .08, .2);
    function resize() { const { width, height } = holder.getBoundingClientRect(); if (!width || !height) return; renderer.setSize(width, height, false); camera.aspect = width / height; camera.updateProjectionMatrix(); }
    holder.append(renderer.domElement); resize(); holder.parentElement.classList.add('scene-active');
    const resizeObserver = new ResizeObserver(resize); resizeObserver.observe(holder);
    let pointerX = 0, pointerY = 0, visible = true, frame = 0;
    const viewport = new IntersectionObserver(entries => { visible = entries[0]?.isIntersecting ?? false; if (visible && !frame) frame = requestAnimationFrame(tick); }); viewport.observe(holder);
    holder.parentElement.addEventListener('pointermove', event => { const r = holder.getBoundingClientRect(); pointerX = ((event.clientX - r.left) / r.width - .5) * .17; pointerY = ((event.clientY - r.top) / r.height - .5) * .1; }, { passive: true });
    holder.parentElement.addEventListener('pointerleave', () => { pointerX = pointerY = 0; });
    function tick(time) {
      frame = 0; if (!visible || document.hidden) return;
      group.rotation.y += (pointerX - group.rotation.y) * .03;
      group.rotation.x += (pointerY - group.rotation.x) * .03;
      model.position.y = .16 + Math.sin(time * .0008) * .025;
      renderer.render(scene, camera); frame = requestAnimationFrame(tick);
    }
    document.addEventListener('visibilitychange', () => { if (!document.hidden && visible && !frame) frame = requestAnimationFrame(tick); });
    frame = requestAnimationFrame(tick);
  }
  if (window.THREE) { build(); return; }
  const script = document.createElement('script');
  script.src = document.body.dataset.threeScript;
  script.async = true;
  script.onload = build;
  document.head.append(script);
})();
