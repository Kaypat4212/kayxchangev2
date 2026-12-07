const canvasHost = document.getElementById('kx-bitcoin-scene');
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

async function renderBitcoinScene() {
    if (!canvasHost || reducedMotion.matches || !window.WebGL2RenderingContext) return;

    const THREE = await import('https://cdn.jsdelivr.net/npm/three@0.180.0/build/three.module.js');
    const renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.5));
    renderer.domElement.style.opacity = '0.55';
    canvasHost.append(renderer.domElement);

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(42, 1, 0.1, 50);
    camera.position.z = 8;

    const face = document.createElement('canvas');
    face.width = face.height = 256;
    const context = face.getContext('2d');
    context.fillStyle = '#f7931a';
    context.fillRect(0, 0, 256, 256);
    context.fillStyle = '#612c06';
    context.textAlign = 'center';
    context.textBaseline = 'middle';
    context.font = 'bold 162px Arial, sans-serif';
    context.fillText('\u20bf', 128, 133);
    const texture = new THREE.CanvasTexture(face);
    texture.colorSpace = THREE.SRGBColorSpace;
    const faceMaterial = new THREE.MeshBasicMaterial({ map: texture });
    const rim = new THREE.MeshBasicMaterial({ color: '#a95d17' });
    const coin = new THREE.Mesh(
        new THREE.CylinderGeometry(1, 1, 0.14, 64),
        [rim, faceMaterial, faceMaterial]
    );
    coin.rotation.x = Math.PI / 2;
    const turntable = new THREE.Group();
    turntable.add(coin);
    scene.add(turntable);

    const resize = () => {
        const { clientWidth: width, clientHeight: height } = canvasHost;
        if (!width || !height) return;
        renderer.setSize(width, height);
        camera.aspect = width / height;
        camera.updateProjectionMatrix();
        turntable.position.set(width < 768 ? 0 : camera.aspect * 2.1, width < 768 ? -1.7 : 1.4, 0);
        turntable.scale.setScalar(width < 768 ? 0.45 : 0.65);
    };
    new ResizeObserver(resize).observe(canvasHost);
    resize();

    let visible = false;
    const draw = (time) => {
        turntable.rotation.y = 0.45 + Math.sin(time / 2300) * 0.55;
        turntable.rotation.z = -0.15;
        renderer.render(scene, camera);
    };
    const sync = () => {
        const enabled = !reducedMotion.matches;
        canvasHost.hidden = !enabled;
        renderer.setAnimationLoop(enabled && visible && !document.hidden ? draw : null);
    };
    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        sync();
    }).observe(canvasHost);
    reducedMotion.addEventListener('change', sync);
    document.addEventListener('visibilitychange', sync);
}

renderBitcoinScene().catch(() => {
    canvasHost?.replaceChildren();
});
