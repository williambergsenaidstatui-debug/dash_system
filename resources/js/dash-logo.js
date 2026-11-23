// Load the renderer only on pages that display the Dash symbol.
const stage = document.querySelector('[data-logo-stage]');

if (stage) {
    Promise.all([
        import('three'),
        import('three/examples/jsm/environments/RoomEnvironment.js'),
    ]).then(([THREE, { RoomEnvironment }]) => {
        const canvas = stage.querySelector('canvas');
        let renderer;
        try {
            renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'low-power' });
        } catch {
            return;
        }
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.5));
        renderer.outputColorSpace = THREE.SRGBColorSpace;
        renderer.toneMapping = THREE.ACESFilmicToneMapping;
        renderer.toneMappingExposure = 1;

        const scene = new THREE.Scene();
        const camera = new THREE.OrthographicCamera(-6, 6, 5, -5, .1, 60);
        camera.position.set(0, 0, 20);
        const environment = new RoomEnvironment();
        const pmrem = new THREE.PMREMGenerator(renderer);
        const environmentTarget = pmrem.fromScene(environment, .04);
        scene.environment = environmentTarget.texture;
        environment.dispose();
        pmrem.dispose();
        scene.add(new THREE.HemisphereLight(0xffffff, 0x5c6e92, 1));
        const key = new THREE.DirectionalLight(0xffffff, 2);
        key.position.set(-3, 5, 10);
        scene.add(key);
        const rim = new THREE.DirectionalLight(0x83a9ff, 2.5);
        rim.position.set(5, 1, -4);
        scene.add(rim);

        const white = new THREE.MeshPhysicalMaterial({ color: 0xf0f2f6, metalness: .35, roughness: .26, clearcoat: .8, clearcoatRoughness: .18, envMapIntensity: .7 });
        const blue = new THREE.MeshPhysicalMaterial({ color: 0x003acb, metalness: .3, roughness: .2, clearcoat: .2, clearcoatRoughness: .12, specularIntensity: .3, envMapIntensity: .35 });
        const extrusion = { depth: .55, bevelEnabled: true, bevelThickness: .055, bevelSize: .055, bevelSegments: 3, curveSegments: 32, steps: 1 };

        // Original Dash paths, extruded independently to preserve the mark.
        const whiteShape = new THREE.Shape();
        whiteShape.moveTo(-1.72, 2.52);
        whiteShape.lineTo(.92, 2.52);
        whiteShape.bezierCurveTo(2.76, 2.52, 4.1, 1.1, 4.1, -.72);
        whiteShape.bezierCurveTo(4.1, -2.55, 2.68, -4, .88, -4);
        whiteShape.lineTo(.18, -4);
        whiteShape.lineTo(.77, -2.75);
        whiteShape.bezierCurveTo(1.94, -2.75, 2.83, -1.87, 2.83, -.72);
        whiteShape.bezierCurveTo(2.83, .43, 1.93, 1.27, .78, 1.27);
        whiteShape.lineTo(-.98, 1.27);
        whiteShape.closePath();
        const blueShape = new THREE.Shape();
        blueShape.moveTo(-3.58, .05);
        blueShape.lineTo(.7, .05);
        blueShape.bezierCurveTo(1.1, .05, 1.42, -.28, 1.42, -.68);
        blueShape.bezierCurveTo(1.42, -.82, 1.38, -.96, 1.32, -1.1);
        blueShape.lineTo(.12, -4);
        blueShape.lineTo(-1.35, -4);
        blueShape.lineTo(-.12, -1.2);
        blueShape.lineTo(-4.15, -1.2);
        blueShape.closePath();

        const logo = new THREE.Group();
        const whiteGeometry = new THREE.ExtrudeGeometry(whiteShape, extrusion);
        const blueGeometry = new THREE.ExtrudeGeometry(blueShape, { ...extrusion, depth: .66 });
        const whiteMesh = new THREE.Mesh(whiteGeometry, white);
        const blueMesh = new THREE.Mesh(blueGeometry, blue);
        blueMesh.position.z = .12;
        logo.add(whiteMesh, blueMesh);
        const center = new THREE.Box3().setFromObject(logo).getCenter(new THREE.Vector3());
        whiteMesh.position.sub(center);
        blueMesh.position.sub(center);
        logo.rotation.set(-.1, -.25, -.1);
        scene.add(logo);

        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        const pointer = { x: 0, y: 0 };
        let visible = stage.getBoundingClientRect().top < window.innerHeight;
        let frame = 0;
        let startTime;
        const draw = (time) => {
            frame = 0;
            if (!visible || document.hidden) return;
            startTime ??= time;
            const elapsed = (time - startTime) / 1000;
            const moving = !reducedMotion.matches;
            const targetX = -.1 + (moving ? pointer.y * .12 : 0);
            const targetY = -.25 + (moving ? pointer.x * .22 : 0);
            logo.rotation.x += (targetX - logo.rotation.x) * .045;
            logo.rotation.y += (targetY - logo.rotation.y) * .045;
            logo.position.y = moving ? Math.sin(elapsed * .65) * .1 : 0;
            renderer.render(scene, camera);
            stage.classList.add('is-ready');
            if (moving) frame = requestAnimationFrame(draw);
        };
        const requestDraw = () => {
            if (visible && !document.hidden && !frame) frame = requestAnimationFrame(draw);
        };
        const resize = () => {
            const width = stage.clientWidth;
            const height = stage.clientHeight;
            if (!width || !height) return;
            const aspect = width / height;
            const halfHeight = Math.max(4.65, 5.1 / aspect);
            camera.left = -halfHeight * aspect;
            camera.right = halfHeight * aspect;
            camera.top = halfHeight;
            camera.bottom = -halfHeight;
            camera.updateProjectionMatrix();
            renderer.setSize(width, height, false);
            requestDraw();
        };
        stage.addEventListener('pointermove', (event) => {
            if (event.pointerType !== 'mouse' || reducedMotion.matches) return;
            const bounds = stage.getBoundingClientRect();
            pointer.x = ((event.clientX - bounds.left) / bounds.width - .5) * 2;
            pointer.y = ((event.clientY - bounds.top) / bounds.height - .5) * 2;
        });
        stage.addEventListener('pointerleave', () => { pointer.x = 0; pointer.y = 0; });
        const observer = new IntersectionObserver(([entry]) => {
            visible = entry.isIntersecting;
            requestDraw();
        });
        observer.observe(stage);
        const sizeObserver = new ResizeObserver(resize);
        sizeObserver.observe(stage);
        document.addEventListener('visibilitychange', requestDraw);
        reducedMotion.addEventListener('change', requestDraw);
        canvas.addEventListener('webglcontextlost', (event) => {
            event.preventDefault();
            stage.classList.remove('is-ready');
            visible = false;
            cancelAnimationFrame(frame);
        });
        resize();
    }).catch(() => {
        // Leave the stage empty if WebGL cannot initialize.
    });
}
