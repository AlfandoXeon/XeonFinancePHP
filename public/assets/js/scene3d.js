(function () {
  var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reducedMotion || typeof window.THREE === 'undefined') {
    return;
  }

  function initScene(canvas) {
    var mode = canvas.getAttribute('data-three-scene');
    var parent = canvas.parentElement;
    if (!parent) return;

    var renderer;
    try {
      renderer = new window.THREE.WebGLRenderer({ canvas: canvas, alpha: true, antialias: true, powerPreference: 'low-power' });
    } catch (e) {
      return;
    }

    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));

    var scene = new window.THREE.Scene();
    var camera = new window.THREE.PerspectiveCamera(42, 1, 0.1, 100);
    camera.position.z = 7.5;

    var group = new window.THREE.Group();
    scene.add(group);

    // Lighting
    var ambient = new window.THREE.AmbientLight(0xffffff, 0.85);
    scene.add(ambient);
    var dirLight = new window.THREE.DirectionalLight(0xfff5cc, 1.15);
    dirLight.position.set(4, 5, 6);
    scene.add(dirLight);

    if (mode === 'hero') {
      // Subtle obsidian-charcoal geometric rings & faceted coin on right side of yellow hero
      var ringGeo = new window.THREE.TorusGeometry(1.55, 0.055, 16, 64);
      var ringMat = new window.THREE.MeshStandardMaterial({ color: 0x141413, metalness: 0.4, roughness: 0.35 });
      var ring1 = new window.THREE.Mesh(ringGeo, ringMat);
      ring1.position.set(2.8, 0.15, 0);
      ring1.rotation.set(0.6, 0.4, 0.2);
      group.add(ring1);

      var ring2Geo = new window.THREE.TorusGeometry(1.05, 0.04, 14, 48);
      var ring2 = new window.THREE.Mesh(ring2Geo, ringMat);
      ring2.position.set(2.8, 0.15, 0.2);
      ring2.rotation.set(-0.5, 0.8, 0.1);
      group.add(ring2);

      var polyGeo = new window.THREE.OctahedronGeometry(0.58, 0);
      var polyMat = new window.THREE.MeshStandardMaterial({ color: 0x242320, metalness: 0.55, roughness: 0.25, flatShading: true });
      var poly = new window.THREE.Mesh(polyGeo, polyMat);
      poly.position.set(2.8, 0.15, 0.35);
      group.add(poly);
    } else {
      // Auth charcoal backdrop: warm golden floating rings
      var goldMat = new window.THREE.MeshStandardMaterial({ color: 0xffcc00, metalness: 0.72, roughness: 0.28 });
      var wireMat = new window.THREE.MeshBasicMaterial({ color: 0xffcc00, wireframe: true, transparent: true, opacity: 0.22 });

      var bigRing = new window.THREE.Mesh(new window.THREE.TorusGeometry(2.3, 0.045, 16, 72), goldMat);
      bigRing.position.set(1.6, 1.4, -1.2);
      bigRing.rotation.set(0.7, 0.3, 0);
      group.add(bigRing);

      var smallRing = new window.THREE.Mesh(new window.THREE.TorusGeometry(1.25, 0.035, 14, 54), goldMat);
      smallRing.position.set(-1.9, -1.5, -0.8);
      smallRing.rotation.set(-0.6, 0.5, 0.2);
      group.add(smallRing);

      var ico = new window.THREE.Mesh(new window.THREE.IcosahedronGeometry(1.05, 0), wireMat);
      ico.position.set(1.6, 1.4, -1.2);
      group.add(ico);
    }

    function resize() {
      var rect = parent.getBoundingClientRect();
      var w = Math.max(1, Math.floor(rect.width));
      var h = Math.max(1, Math.floor(rect.height));
      renderer.setSize(w, h, false);
      camera.aspect = w / h;
      camera.updateProjectionMatrix();
    }

    resize();
    if (typeof ResizeObserver !== 'undefined') {
      new ResizeObserver(resize).observe(parent);
    } else {
      window.addEventListener('resize', resize);
    }

    var targetX = 0;
    var targetY = 0;
    parent.addEventListener('pointermove', function (e) {
      var rect = parent.getBoundingClientRect();
      targetX = ((e.clientX - rect.left) / Math.max(1, rect.width) - 0.5) * 0.45;
      targetY = ((e.clientY - rect.top) / Math.max(1, rect.height) - 0.5) * 0.35;
    });

    function animate() {
      if (!document.hidden) {
        group.rotation.y += (targetX - group.rotation.y) * 0.05;
        group.rotation.x += (targetY - group.rotation.x) * 0.05;
        group.children.forEach(function (mesh, idx) {
          mesh.rotation.z += 0.0022 * (idx % 2 === 0 ? 1 : -1);
          mesh.rotation.y += 0.003;
        });
        renderer.render(scene, camera);
      }
      window.requestAnimationFrame(animate);
    }

    animate();
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('canvas[data-three-scene]').forEach(initScene);
  });
})();
