const stage = document.querySelector('[data-laptop-stage]');
if (stage) {
    Promise.all([import('three'), import('three/examples/jsm/loaders/GLTFLoader.js'), import('three/examples/jsm/environments/RoomEnvironment.js')]).then(async ([T, { GLTFLoader }, { RoomEnvironment }]) => {
        const renderer = new T.WebGLRenderer({ canvas: stage.querySelector('canvas'), alpha: true, antialias: true });
        renderer.setPixelRatio(Math.min(devicePixelRatio, 1.5));
        renderer.toneMapping = T.ACESFilmicToneMapping;
        renderer.toneMappingExposure = 1.05;
        const scene = new T.Scene();
        const room = new RoomEnvironment();
        const pmrem = new T.PMREMGenerator(renderer);
        scene.environment = pmrem.fromScene(room, .04).texture;
        room.dispose();
        pmrem.dispose();
        scene.add(new T.HemisphereLight(0xffffff, 0x536381, 1.3));
        const light = new T.DirectionalLight(0xffffff, 2.5);
        light.position.set(4, 8, 6);
        scene.add(light);
        const loader = new GLTFLoader();
        const [gltf, screenTexture] = await Promise.all([
            loader.loadAsync('/models/laptop/dash-custom.glb'),
            new T.TextureLoader().loadAsync('/models/laptop/dash_screen.png'),
        ]);
        const object = gltf.scene;
        screenTexture.colorSpace = T.SRGBColorSpace;
        object.traverse(part => {
            if (!part.isMesh) return;
            const finish = source => {
                if (part.name.includes('Screen_Image') || (source.name || '').includes('Screen Image')) {
                    return new T.MeshBasicMaterial({ map: screenTexture, side: T.DoubleSide, polygonOffset: true, polygonOffsetFactor: -2, polygonOffsetUnits: -2 });
                }
                // Darken the chassis without affecting the display or keyboard legends.
                if (/Space Gray|Aluminium|Trackpad/i.test(source.name || '')) {
                    const graphite = source.clone();
                    graphite.color.set('#30323a');
                    graphite.metalness = .65;
                    graphite.roughness = .4;
                    graphite.envMapIntensity = .45;
                    return graphite;
                }
                return source;
            };
            part.material = Array.isArray(part.material) ? part.material.map(finish) : finish(part.material);
        });
        object.rotation.x = -Math.PI / 2;
        const box = new T.Box3().setFromObject(object);
        const center = box.getCenter(new T.Vector3());
        const size = box.getSize(new T.Vector3());
        object.position.sub(center);
        const group = new T.Group();
        group.add(object);
        group.scale.setScalar(5 / Math.max(size.x, size.y, size.z));
        scene.add(group);
        const camera = new T.PerspectiveCamera(35, 1, .01, 100);
        camera.position.set(5, 3.5, 7);
        camera.lookAt(0, 0, 0);
        const draw = () => renderer.render(scene, camera);
        new ResizeObserver(() => {
            renderer.setSize(stage.clientWidth, stage.clientHeight, false);
            camera.aspect = stage.clientWidth / stage.clientHeight;
            camera.updateProjectionMatrix();
            draw();
        }).observe(stage);
        stage.addEventListener('pointermove', e => {
            if (e.pointerType !== 'mouse' || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            const bounds = stage.getBoundingClientRect();
            group.rotation.y = ((e.clientX - bounds.left) / bounds.width - .5) * .5;
            draw();
        });
        stage.addEventListener('pointerleave', () => { group.rotation.y = 0; draw(); });
        stage.classList.add('is-ready');
        draw();

    }).catch(error => {
        console.error('Não foi possível carregar o notebook 3D.', error);
        stage.dataset.loadError = 'true';
    });
}
