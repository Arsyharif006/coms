import * as THREE from 'three';

function createTextTexture(lines, {
    width = 512,
    height = 192,
    bg = '#111116',
    border = '#D4AF65',
    titleColor = '#D4AF65',
    subColor = '#F5F3EF',
    fontSizeTitle = 38,
    fontSizeSub = 22,
} = {}) {
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const ctx = canvas.getContext('2d');

    ctx.fillStyle = bg;
    ctx.fillRect(0, 0, width, height);

    if (border) {
        ctx.strokeStyle = border;
        ctx.lineWidth = 6;
        ctx.strokeRect(6, 6, width - 12, height - 12);
    }

    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';

    if (lines.length === 1) {
        ctx.fillStyle = titleColor;
        ctx.font = `bold ${fontSizeTitle}px Inter, system-ui, sans-serif`;
        ctx.fillText(lines[0], width / 2, height / 2);
    } else {
        ctx.fillStyle = titleColor;
        ctx.font = `bold ${fontSizeTitle}px Inter, system-ui, sans-serif`;
        ctx.fillText(lines[0], width / 2, height * 0.38);

        ctx.fillStyle = subColor;
        ctx.font = `600 ${fontSizeSub}px Inter, system-ui, sans-serif`;
        ctx.fillText(lines[1], width / 2, height * 0.70);
    }

    const tex = new THREE.CanvasTexture(canvas);
    tex.colorSpace = THREE.SRGBColorSpace;
    return tex;
}

export function initCinema3D(container, config) {
    if (!container || container.dataset.initialized === 'true') {
        return null;
    }
    container.dataset.initialized = 'true';

    const {
        studios = [],
        nowShowingMovies = [],
        targetStudioId = null,
        targetStudioName = 'Studio',
        movieTitle = 'Now Showing',
        showtimeText = '',
        seatGroups = {},
        soldCodes = [],
        myCodes = [],
        onZoneChange = () => {},
    } = config;

    // Scene & Renderer
    const scene = new THREE.Scene();
    scene.background = new THREE.Color(0x0c0b0d);
    scene.fog = new THREE.FogExp2(0x0c0b0d, 0.008);

    const width = container.clientWidth || 800;
    const height = container.clientHeight || 520;

    const camera = new THREE.PerspectiveCamera(68, width / height, 0.1, 160);
    const renderer = new THREE.WebGLRenderer({ antialias: true, powerPreference: 'high-performance' });
    renderer.setSize(width, height);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.2;
    container.appendChild(renderer.domElement);

    // =========================================================
    // COLLISION SYSTEM (AABB 2D Wall & Obstacle Colliders)
    // =========================================================
    const colliders = [];
    function addCollider(cx, cz, w, d) {
        colliders.push({
            minX: cx - w / 2,
            maxX: cx + w / 2,
            minZ: cz - d / 2,
            maxZ: cz + d / 2,
        });
    }

    function collidesAt(px, pz, radius = 0.45) {
        for (let i = 0; i < colliders.length; i++) {
            const c = colliders[i];
            if (
                px + radius > c.minX &&
                px - radius < c.maxX &&
                pz + radius > c.minZ &&
                pz - radius < c.maxZ
            ) {
                return true;
            }
        }
        return false;
    }

    function addWall(w, h, d, x, y, z, material, solid = true) {
        const mesh = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), material);
        mesh.position.set(x, y, z);
        mesh.receiveShadow = true;
        mesh.castShadow = true;
        scene.add(mesh);
        if (solid) addCollider(x, z, w, d);
        return mesh;
    }

    // =========================================================
    // LIGHTING: TERANG DI LOBBY/KORIDOR, GELAP ATMOSFERIK DI BIOSKOP
    // =========================================================
    scene.add(new THREE.AmbientLight(0xfff2de, 0.35));
    scene.add(new THREE.HemisphereLight(0xfff3df, 0x16141a, 0.32));

    // Bright Warm Lobby Lights
    const lobbyLightCenter = new THREE.PointLight(0xfff0d4, 5.5, 34, 1.1);
    lobbyLightCenter.position.set(0, 4.9, 14.5);
    scene.add(lobbyLightCenter);

    const lobbyLightLeft = new THREE.PointLight(0xffe6ba, 3.8, 22, 1.2);
    lobbyLightLeft.position.set(-5.5, 4.5, 14.5);
    scene.add(lobbyLightLeft);

    const lobbyLightRight = new THREE.PointLight(0xffe6ba, 3.8, 22, 1.2);
    lobbyLightRight.position.set(5.5, 4.5, 14.5);
    scene.add(lobbyLightRight);

    // Bright Warm Corridor Lights
    [5.0, -0.5, -6.0, -12.0].forEach((cz) => {
        const cl = new THREE.PointLight(0xffebc2, 3.6, 20, 1.2);
        cl.position.set(0, 4.5, cz);
        scene.add(cl);

        const lampHousing = new THREE.Mesh(
            new THREE.CylinderGeometry(0.45, 0.52, 0.12, 16),
            new THREE.MeshStandardMaterial({ color: 0x2b2620, metalness: 0.7, roughness: 0.3 })
        );
        lampHousing.position.set(0, 4.94, cz);
        scene.add(lampHousing);

        const lampBulb = new THREE.Mesh(
            new THREE.CylinderGeometry(0.35, 0.35, 0.05, 16),
            new THREE.MeshBasicMaterial({ color: 0xfff3d1 })
        );
        lampBulb.position.set(0, 4.87, cz);
        scene.add(lampBulb);
    });

    // Materials: Warm & Bright Outside, Dark Inside Auditorium
    const lobbyFloorMat = new THREE.MeshStandardMaterial({ color: 0x3a332d, roughness: 0.22, metalness: 0.15 });
    const lobbyWallMat = new THREE.MeshStandardMaterial({ color: 0x4b4238, roughness: 0.65 });
    const lobbyCeilingMat = new THREE.MeshStandardMaterial({ color: 0x3b342d, roughness: 0.75 });
    const corridorCarpetMat = new THREE.MeshStandardMaterial({ color: 0x3c1b25, roughness: 0.85 });

    const acousticWallMat = new THREE.MeshStandardMaterial({ color: 0x100f14, roughness: 0.94 });
    const audCarpetMat = new THREE.MeshStandardMaterial({ color: 0x160c11, roughness: 0.94 });
    const goldMat = new THREE.MeshStandardMaterial({ color: 0xd4af65, roughness: 0.28, metalness: 0.78, emissive: 0x3b2c10 });
    const darkWoodMat = new THREE.MeshStandardMaterial({ color: 0x2c1f17, roughness: 0.55 });
    const loungeVelvetMat = new THREE.MeshStandardMaterial({ color: 0x6b2737, roughness: 0.7 }); // Sofa beludru merah marun hangat
    const glassMat = new THREE.MeshPhysicalMaterial({
        color: 0xbce0ff,
        transparent: true,
        opacity: 0.28,
        roughness: 0.05,
        metalness: 0.1,
        reflectivity: 0.9,
        side: THREE.DoubleSide,
    });

    // Helper: Build Lounge Sofa + Coffee Table (Tempat Duduk-duduk di Luar Bioskop)
    function addLoungeArea(cx, cz, rotY = 0) {
        const grp = new THREE.Group();
        grp.position.set(cx, 0, cz);
        grp.rotation.y = rotY;

        // Sofa Base & Seat Cushion
        const sofaBase = new THREE.Mesh(new THREE.BoxGeometry(2.8, 0.35, 0.95), darkWoodMat);
        sofaBase.position.set(0, 0.175, 0);
        grp.add(sofaBase);

        const sofaCushion = new THREE.Mesh(new THREE.BoxGeometry(2.7, 0.18, 0.88), loungeVelvetMat);
        sofaCushion.position.set(0, 0.42, 0.02);
        grp.add(sofaCushion);

        const sofaBack = new THREE.Mesh(new THREE.BoxGeometry(2.75, 0.55, 0.18), loungeVelvetMat);
        sofaBack.position.set(0, 0.72, -0.38);
        grp.add(sofaBack);

        [-1.32, 1.32].forEach((ax) => {
            const arm = new THREE.Mesh(new THREE.BoxGeometry(0.16, 0.42, 0.92), loungeVelvetMat);
            arm.position.set(ax, 0.54, 0);
            grp.add(arm);
        });

        // Coffee Table in front of Sofa
        const tableTop = new THREE.Mesh(new THREE.CylinderGeometry(0.55, 0.55, 0.06, 20), goldMat);
        tableTop.position.set(0, 0.46, 1.05);
        grp.add(tableTop);

        const tableLeg = new THREE.Mesh(new THREE.CylinderGeometry(0.08, 0.18, 0.44, 12), darkWoodMat);
        tableLeg.position.set(0, 0.22, 1.05);
        grp.add(tableLeg);

        scene.add(grp);
        // Collider for sofa + table
        addCollider(cx, cz, rotY === 0 || Math.abs(rotY) === Math.PI ? 2.9 : 2.1, rotY === 0 || Math.abs(rotY) === Math.PI ? 2.1 : 2.9);
    }

    // Helper: Build Corridor Waiting Bench (Kursi tunggu koridor TANPA meja)
    function addCorridorBench(cx, cz, rotY = 0) {
        const grp = new THREE.Group();
        grp.position.set(cx, 0, cz);
        grp.rotation.y = rotY;

        const base = new THREE.Mesh(new THREE.BoxGeometry(2.2, 0.32, 0.68), darkWoodMat);
        base.position.set(0, 0.16, 0);
        grp.add(base);

        const cushion = new THREE.Mesh(new THREE.BoxGeometry(2.12, 0.14, 0.62), loungeVelvetMat);
        cushion.position.set(0, 0.39, 0.02);
        grp.add(cushion);

        const back = new THREE.Mesh(new THREE.BoxGeometry(2.14, 0.45, 0.14), loungeVelvetMat);
        back.position.set(0, 0.64, -0.25);
        grp.add(back);

        // Colokan listrik kecil di dinding samping bangku
        const outletGroup = new THREE.Group();
        outletGroup.position.set(1.28, 0.45, -0.32);

        const plate = new THREE.Mesh(
            new THREE.BoxGeometry(0.16, 0.16, 0.03),
            new THREE.MeshStandardMaterial({ color: 0xe5e5e5, roughness: 0.35 })
        );
        outletGroup.add(plate);

        const socketHole1 = new THREE.Mesh(
            new THREE.CylinderGeometry(0.012, 0.012, 0.035, 8),
            new THREE.MeshBasicMaterial({ color: 0x111111 })
        );
        socketHole1.rotation.x = Math.PI / 2;
        socketHole1.position.set(-0.025, 0, 0.005);
        outletGroup.add(socketHole1);

        const socketHole2 = socketHole1.clone();
        socketHole2.position.x = 0.025;
        outletGroup.add(socketHole2);

        const ledDot = new THREE.Mesh(
            new THREE.SphereGeometry(0.012, 8, 8),
            new THREE.MeshBasicMaterial({ color: 0x3faf83 })
        );
        ledDot.position.set(0, 0.045, 0.016);
        outletGroup.add(ledDot);

        grp.add(outletGroup);

        scene.add(grp);
        addCollider(cx, cz, rotY === 0 || Math.abs(rotY) === Math.PI ? 2.3 : 0.85, rotY === 0 || Math.abs(rotY) === Math.PI ? 0.85 : 2.3);
    }

    // Helper: Build 3D Cinema Speaker (Speaker Bioskop)
    function addCinemaSpeaker(x, y, z, rotY = 0, scale = 1.0) {
        const spk = new THREE.Group();
        spk.position.set(x, y, z);
        spk.rotation.y = rotY;
        spk.scale.setScalar(scale);

        const cab = new THREE.Mesh(
            new THREE.BoxGeometry(0.48, 0.76, 0.36),
            new THREE.MeshStandardMaterial({ color: 0x15151a, roughness: 0.6, metalness: 0.2 })
        );
        spk.add(cab);

        const woofer = new THREE.Mesh(
            new THREE.CylinderGeometry(0.16, 0.16, 0.04, 20),
            new THREE.MeshStandardMaterial({ color: 0x25252d, roughness: 0.4 })
        );
        woofer.rotation.x = Math.PI / 2;
        woofer.position.set(0, -0.14, 0.18);
        spk.add(woofer);

        const tweeter = new THREE.Mesh(
            new THREE.CylinderGeometry(0.08, 0.08, 0.04, 16),
            goldMat
        );
        tweeter.rotation.x = Math.PI / 2;
        tweeter.position.set(0, 0.18, 0.18);
        spk.add(tweeter);

        scene.add(spk);
    }

    // =========================================================
    // 1. LOBBY & LOKET TIKET (Diperlebar: x: -14.0..+14.0, z: 8..21)
    // =========================================================
    const lobbyFloor = new THREE.Mesh(new THREE.PlaneGeometry(28.4, 13.5), lobbyFloorMat);
    lobbyFloor.rotation.x = -Math.PI / 2;
    lobbyFloor.position.set(0, 0, 14.5);
    scene.add(lobbyFloor);

    const lobbyCeiling = new THREE.Mesh(new THREE.PlaneGeometry(28.4, 13.5), lobbyCeilingMat);
    lobbyCeiling.rotation.x = Math.PI / 2;
    lobbyCeiling.position.set(0, 5.5, 14.5);
    scene.add(lobbyCeiling);

    const chandelierRing = new THREE.Mesh(
        new THREE.TorusGeometry(1.8, 0.07, 12, 40),
        new THREE.MeshBasicMaterial({ color: 0xffe9aa })
    );
    chandelierRing.rotation.x = Math.PI / 2;
    chandelierRing.position.set(0, 5.1, 14.5);
    scene.add(chandelierRing);

    // Lobby Back Wall (Pintu Kaca Utama di kiri: x = -6.0..-2.0, center x = -4.0)
    addWall(8.0, 5.5, 0.4, -10.0, 2.75, 21.0, lobbyWallMat, true); // -14.0..-6.0
    addWall(16.0, 5.5, 0.4, 6.0, 2.75, 21.0, lobbyWallMat, true);   // -2.0..+14.0
    addWall(4.2, 1.8, 0.4, -4.0, 4.6, 21.0, lobbyWallMat, true);    // Atas pintu kaca

    // Pintu Kaca Utama Lobby (di sisi kiri: x = -4.0)
    [-5.0, -3.0].forEach((gx, idx) => {
        const mainGlassDoor = new THREE.Mesh(new THREE.BoxGeometry(1.95, 3.65, 0.08), glassMat);
        mainGlassDoor.position.set(gx, 1.825, 20.95);
        scene.add(mainGlassDoor);

        const handle = new THREE.Mesh(new THREE.CylinderGeometry(0.03, 0.03, 0.8, 10), goldMat);
        handle.position.set(idx === 0 ? -4.18 : -3.82, 1.35, 20.85);
        scene.add(handle);
    });
    addCollider(-4.0, 21.0, 4.2, 0.4);

    // POS MEJA KECIL PENGECEKAN / SCANNER POS (di dekat Pintu Kaca: x = -1.3, z = 19.6)
    const checkPost = new THREE.Group();
    checkPost.position.set(-1.3, 0, 19.6);
    checkPost.rotation.y = Math.PI;

    const deskBody = new THREE.Mesh(new THREE.BoxGeometry(0.95, 1.02, 0.62), darkWoodMat);
    deskBody.position.set(0, 0.51, 0);
    checkPost.add(deskBody);

    const deskTop = new THREE.Mesh(new THREE.BoxGeometry(1.05, 0.08, 0.7), goldMat);
    deskTop.position.set(0, 1.05, 0);
    checkPost.add(deskTop);

    const scannerBase = new THREE.Mesh(
        new THREE.BoxGeometry(0.18, 0.28, 0.14),
        new THREE.MeshStandardMaterial({ color: 0x111827, roughness: 0.3 })
    );
    scannerBase.position.set(-0.22, 1.22, 0.05);
    checkPost.add(scannerBase);
    const scannerGlow = new THREE.Mesh(
        new THREE.BoxGeometry(0.12, 0.08, 0.02),
        new THREE.MeshBasicMaterial({ color: 0x3faf83 })
    );
    scannerGlow.position.set(-0.22, 1.28, 0.13);
    checkPost.add(scannerGlow);

    const lampStem = new THREE.Mesh(new THREE.CylinderGeometry(0.025, 0.04, 0.32, 8), goldMat);
    lampStem.position.set(0.28, 1.24, -0.1);
    checkPost.add(lampStem);
    const lampShade = new THREE.Mesh(new THREE.ConeGeometry(0.14, 0.15, 12), new THREE.MeshBasicMaterial({ color: 0xffe49c }));
    lampShade.position.set(0.28, 1.42, -0.1);
    checkPost.add(lampShade);

    const checkPlaqueTex = createTextTexture(['CEK TIKET', 'SCANNER POS'], {
        width: 240, height: 100, bg: '#14110B', border: '#D4AF65', titleColor: '#FFD770', subColor: '#3FAF83', fontSizeTitle: 28, fontSizeSub: 18,
    });
    const checkPlaque = new THREE.Mesh(new THREE.BoxGeometry(0.75, 0.35, 0.04), new THREE.MeshBasicMaterial({ map: checkPlaqueTex }));
    checkPlaque.position.set(0, 0.65, 0.32);
    checkPost.add(checkPlaque);

    scene.add(checkPost);
    addCollider(-1.3, 19.6, 1.1, 0.75);

    // Tembok kiri Lobby + detail lis emas & pilaster
    addWall(0.4, 5.5, 13.5, -14.0, 2.75, 14.5, lobbyWallMat, true);
    const leftTrim = new THREE.Mesh(new THREE.BoxGeometry(0.08, 0.14, 13.2), goldMat);
    leftTrim.position.set(-13.78, 1.0, 14.5);
    scene.add(leftTrim);

    // Dinding Kaca di sisi kanan Lobby (x = +14.0, dekat 3 area tempat duduk)
    addWall(0.4, 0.55, 13.5, 14.0, 0.275, 14.5, lobbyWallMat, true);
    addWall(0.4, 0.9, 13.5, 14.0, 5.05, 14.5, lobbyWallMat, true);
    addWall(0.4, 5.5, 1.5, 14.0, 2.75, 20.4, lobbyWallMat, true);
    addWall(0.4, 5.5, 1.5, 14.0, 2.75, 8.6, lobbyWallMat, true);

    const rightGlassWall = new THREE.Mesh(new THREE.BoxGeometry(0.08, 4.05, 10.6), glassMat);
    rightGlassWall.position.set(14.0, 2.575, 14.5);
    scene.add(rightGlassWall);
    addCollider(14.0, 14.5, 0.4, 13.5);

    [9.4, 11.9, 14.5, 17.1, 19.6].forEach((gz) => {
        const mullion = new THREE.Mesh(new THREE.BoxGeometry(0.16, 4.1, 0.16), goldMat);
        mullion.position.set(13.94, 2.58, gz);
        scene.add(mullion);
    });

    // =========================================================
    // LOKET TIKET & F&B SEBELAHAN (Di sisi kiri Lobby, x = -11.6)
    // =========================================================
    const loketGroup = new THREE.Group();
    loketGroup.position.set(-11.6, 0, 11.4);
    loketGroup.rotation.y = Math.PI / 2;

    const loketBase = new THREE.Mesh(new THREE.BoxGeometry(4.6, 1.15, 1.35), darkWoodMat);
    loketBase.position.set(0, 0.575, 0);
    loketGroup.add(loketBase);

    const loketTop = new THREE.Mesh(new THREE.BoxGeometry(4.8, 0.1, 1.55), goldMat);
    loketTop.position.set(0, 1.2, 0);
    loketGroup.add(loketTop);

    [-1.25, 1.25].forEach((gx) => {
        const lg = new THREE.Mesh(new THREE.BoxGeometry(1.7, 1.1, 0.05), glassMat);
        lg.position.set(gx, 1.88, 0);
        loketGroup.add(lg);
    });
    const lgTop = new THREE.Mesh(new THREE.BoxGeometry(4.5, 0.28, 0.05), glassMat);
    lgTop.position.set(0, 2.32, 0);
    loketGroup.add(lgTop);

    [-2.2, -0.35, 0.35, 2.2].forEach((px) => {
        const post = new THREE.Mesh(new THREE.CylinderGeometry(0.035, 0.035, 1.28, 10), goldMat);
        post.position.set(px, 1.88, 0);
        loketGroup.add(post);
    });

    const loketSignTex = createTextTexture(['LOKET TIKET', 'COMS LUXURY CINEMA'], {
        bg: '#14110B', border: '#D4AF65', titleColor: '#D4AF65', subColor: '#F5F3EF',
    });
    const loketSign = new THREE.Mesh(new THREE.BoxGeometry(4.2, 0.95, 0.18), new THREE.MeshBasicMaterial({ map: loketSignTex }));
    loketSign.position.set(0, 3.4, 0);
    loketGroup.add(loketSign);

    const monitor = new THREE.Mesh(
        new THREE.BoxGeometry(0.65, 0.42, 0.08),
        new THREE.MeshStandardMaterial({ color: 0x0b0b0d, emissive: 0x254b7a })
    );
    monitor.position.set(0, 1.48, -0.2);
    loketGroup.add(monitor);

    scene.add(loketGroup);
    addCollider(-11.6, 11.4, 1.6, 4.8);

    // =========================================================
    // LOKET MAKANAN & MINUMAN / F&B (Sebelahan dengan Loket Tiket)
    // =========================================================
    const cafeGroup = new THREE.Group();
    cafeGroup.position.set(-11.6, 0, 16.9);
    cafeGroup.rotation.y = Math.PI / 2;

    const cafeBase = new THREE.Mesh(new THREE.BoxGeometry(4.6, 1.12, 1.35), new THREE.MeshStandardMaterial({ color: 0x2d181e, roughness: 0.55 }));
    cafeBase.position.set(0, 0.56, 0);
    cafeGroup.add(cafeBase);

    const cafeTop = new THREE.Mesh(new THREE.BoxGeometry(4.8, 0.1, 1.55), goldMat);
    cafeTop.position.set(0, 1.17, 0);
    cafeGroup.add(cafeTop);

    // 3D Popcorn Machine on Concession Counter
    const popBox = new THREE.Mesh(new THREE.BoxGeometry(0.75, 0.95, 0.65), glassMat);
    popBox.position.set(-1.2, 1.7, 0);
    cafeGroup.add(popBox);
    const popFrame = new THREE.Mesh(new THREE.BoxGeometry(0.8, 0.14, 0.7), new THREE.MeshStandardMaterial({ color: 0x991b1b, roughness: 0.4 }));
    popFrame.position.set(-1.2, 2.22, 0);
    cafeGroup.add(popFrame);
    const popcornPile = new THREE.Mesh(new THREE.BoxGeometry(0.62, 0.25, 0.52), new THREE.MeshStandardMaterial({ color: 0xfde68a, emissive: 0x785510, roughness: 0.9 }));
    popcornPile.position.set(-1.2, 1.35, 0);
    cafeGroup.add(popcornPile);

    // 3D Drink Dispenser & Cups
    const dispenser = new THREE.Mesh(new THREE.BoxGeometry(0.85, 0.85, 0.55), new THREE.MeshStandardMaterial({ color: 0x1e293b, metalness: 0.5, roughness: 0.3 }));
    dispenser.position.set(1.1, 1.65, -0.1);
    cafeGroup.add(dispenser);
    [0.15, 0.38].forEach((cx) => {
        const cup = new THREE.Mesh(new THREE.CylinderGeometry(0.08, 0.06, 0.24, 12), new THREE.MeshStandardMaterial({ color: 0xd4af65 }));
        cup.position.set(cx, 1.34, 0.18);
        cafeGroup.add(cup);
    });

    const cafeSignTex = createTextTexture(['CAFE & CONCESSION', 'POPCORN • DRINKS • SNACKS'], {
        bg: '#231015', border: '#D4AF65', titleColor: '#FFD770', subColor: '#F5F3EF', fontSizeTitle: 32, fontSizeSub: 20,
    });
    const cafeSign = new THREE.Mesh(new THREE.BoxGeometry(4.2, 0.95, 0.18), new THREE.MeshBasicMaterial({ map: cafeSignTex }));
    cafeSign.position.set(0, 3.4, 0);
    cafeGroup.add(cafeSign);

    scene.add(cafeGroup);
    addCollider(-11.6, 16.9, 1.6, 4.8);

    // =========================================================
    // KHUSUS AREA TEMPAT DUDUK (3 Set Sofa + Meja dekat Dinding Kaca)
    // =========================================================
    addLoungeArea(11.0, 10.6, -Math.PI / 2);
    addLoungeArea(11.0, 14.6, -Math.PI / 2);
    addLoungeArea(11.0, 18.6, -Math.PI / 2);

    // Now Showing Movie Poster Lightboxes on Lobby Front Wall (beside corridor gate)
    const posterPool = nowShowingMovies.length
        ? nowShowingMovies
        : [{ title: movieTitle, genre: 'Now Showing', age_rating: '13+' }];

    posterPool.slice(0, 2).forEach((mv, pIdx) => {
        const px = 5.4 + pIdx * 2.6;
        const pTex = createTextTexture([mv.title.toUpperCase(), `${mv.genre || 'Cinema'} • ${mv.age_rating || 'SU'}`], {
            width: 360, height: 520, bg: '#13131c', border: '#D4AF65', titleColor: '#FFD770', subColor: '#F5F3EF', fontSizeTitle: 26, fontSizeSub: 18,
        });
        const pFrame = new THREE.Mesh(new THREE.BoxGeometry(1.45, 2.2, 0.14), goldMat);
        pFrame.position.set(px, 2.75, 8.32);
        scene.add(pFrame);

        const pBoard = new THREE.Mesh(new THREE.BoxGeometry(1.32, 2.05, 0.18), new THREE.MeshBasicMaterial({ map: pTex }));
        pBoard.position.set(px, 2.75, 8.35);
        scene.add(pBoard);

        const pGlass = new THREE.Mesh(new THREE.BoxGeometry(1.4, 2.15, 0.04), glassMat);
        pGlass.position.set(px, 2.75, 8.48);
        scene.add(pGlass);
    });

    // Gold Walkway Runner (Hanya di Koridor: z = 8.0 sampai z = -15.5, tidak sampai Loket)
    const runnerMat = new THREE.MeshStandardMaterial({ color: 0x4d1a26, roughness: 0.85 });
    const runner = new THREE.Mesh(new THREE.PlaneGeometry(2.6, 23.5), runnerMat);
    runner.rotation.x = -Math.PI / 2;
    runner.position.set(0, 0.015, -3.75);
    scene.add(runner);

    const runnerTrimL = new THREE.Mesh(new THREE.PlaneGeometry(0.08, 23.5), goldMat);
    runnerTrimL.rotation.x = -Math.PI / 2;
    runnerTrimL.position.set(-1.32, 0.02, -3.75);
    scene.add(runnerTrimL);

    const runnerTrimR = runnerTrimL.clone();
    runnerTrimR.position.x = 1.32;
    scene.add(runnerTrimR);

    // Entrance Gate Arch at z = 8 — PINTU KORIDOR TETAP DI TENGAH (x = -2.2..+2.2)
    addWall(11.8, 5.5, 0.5, -8.1, 2.75, 8, lobbyWallMat, true); // -14.0..-2.2
    addWall(11.8, 5.5, 0.5, 8.1, 2.75, 8, lobbyWallMat, true);  // +2.2..+14.0

    const gateSignTex = createTextTexture(['KORIDOR STUDIO', 'SELAMAT MENONTON'], {
        bg: '#14110B', border: '#D4AF65', fontSizeTitle: 32, fontSizeSub: 20,
    });
    const gateHeader = new THREE.Mesh(
        new THREE.BoxGeometry(5.0, 1.0, 0.35),
        new THREE.MeshBasicMaterial({ map: gateSignTex })
    );
    gateHeader.position.set(0, 4.35, 8);
    scene.add(gateHeader);

    // =========================================================
    // 2. KORIDOR STUDIO (x: -6.5..+6.5, z: -16.2..+8)
    // =========================================================
    const corridorFloor = new THREE.Mesh(new THREE.PlaneGeometry(13, 24.5), corridorCarpetMat);
    corridorFloor.rotation.x = -Math.PI / 2;
    corridorFloor.position.set(0, 0.005, -4);
    scene.add(corridorFloor);

    const corridorCeiling = new THREE.Mesh(new THREE.PlaneGeometry(13, 24.5), lobbyCeilingMat);
    corridorCeiling.rotation.x = Math.PI / 2;
    corridorCeiling.position.set(0, 5.0, -4);
    scene.add(corridorCeiling);

    // Posisi semua pintu studio di tembok KIRI & KANAN koridor (berselang-seling)
    const studioList = studios.length ? studios : [{ id: targetStudioId, name: targetStudioName, studio_type: 'Regular' }];
    const doorW = 2.2;
    const doorH = 3.0;
    const doorHalfW = doorW / 2;

    const studioDoors = studioList.map((st, idx) => {
        const isLeft = idx % 2 === 0;
        const pairIdx = Math.floor(idx / 2);
        const zPos = 4.0 - pairIdx * 7.0; // Pair 0 (Studio 1 & 2): z = 4.0, Pair 1 (Studio 3 VIP & 4 IMAX): z = -3.0
        const isVip = (st.studio_type || '').toUpperCase().includes('VIP') || (st.name || '').toUpperCase().includes('VIP');
        return {
            studio: st,
            isLeft,
            side: isLeft ? -1 : 1,
            zPos,
            isVip,
            isTarget: String(st.id) === String(targetStudioId),
        };
    });

    const targetDoor = studioDoors.find(d => d.isTarget) || studioDoors[0];
    const targetDoorZ = targetDoor.zPos;
    const targetSide = targetDoor.side; // -1 = Kiri (-6.5), +1 = Kanan (+6.5)
    const isTargetVip = targetDoor.isVip;
    const vipHallLen = isTargetVip ? 4.5 : 0; // Khusus VIP masuk lorong lagi sepanjang 4.5m!

    // Tembok koridor di sisi yang TIDAK dituju tetap tertutup penuh; sisi yang dituju berlubang PERSIS seukuran pintu
    [-1, 1].forEach((s) => {
        const wx = s * 6.5;
        if (s !== targetSide) {
            addWall(0.4, 5.0, 24.5, wx, 2.5, -4, lobbyWallMat, true);
        } else {
            const segFrontLen = Math.max(0.2, 8.0 - (targetDoorZ + doorHalfW));
            addWall(0.4, 5.0, segFrontLen, wx, 2.5, (8.0 + (targetDoorZ + doorHalfW)) / 2, lobbyWallMat, true);

            const segBackLen = Math.max(0.2, (targetDoorZ - doorHalfW) - (-16.2));
            addWall(0.4, 5.0, segBackLen, wx, 2.5, ((targetDoorZ - doorHalfW) + (-16.2)) / 2, lobbyWallMat, true);

            // Tembok di atas bukaan pintu (y: 3.0..5.0)
            addWall(0.4, 5.0 - doorH, doorW, wx, doorH + (5.0 - doorH) / 2, targetDoorZ, lobbyWallMat, false);
        }
    });

    // Helper: Pintu 3D Detail (panel molding, handle bar, push plate, kickplate, & engsel)
    function createDetailedDoorLeaf(w, h, colorHex, hingeSide = 1) {
        const grp = new THREE.Group();
        const doorMat = new THREE.MeshStandardMaterial({ color: colorHex, roughness: 0.45, metalness: 0.08 });
        const trimMat = new THREE.MeshStandardMaterial({ color: 0x1a1412, roughness: 0.55 });

        const body = new THREE.Mesh(new THREE.BoxGeometry(0.12, h, w), doorMat);
        grp.add(body);

        // Panel molding atas & bawah
        [-h * 0.22, h * 0.2].forEach((py) => {
            const inset = new THREE.Mesh(new THREE.BoxGeometry(0.145, h * 0.32, w * 0.7), trimMat);
            inset.position.set(0, py, 0);
            grp.add(inset);
        });

        // Kickplate logam emas di bagian bawah
        const kick = new THREE.Mesh(new THREE.BoxGeometry(0.14, 0.22, w * 0.92), goldMat);
        kick.position.set(0, -h / 2 + 0.14, 0);
        grp.add(kick);

        // Handle bar & push plate di sisi bukaan
        const handleZ = -hingeSide * (w * 0.36);
        const handleBar = new THREE.Mesh(new THREE.CylinderGeometry(0.022, 0.022, 0.48, 10), goldMat);
        handleBar.position.set(0.09, -0.05, handleZ);
        grp.add(handleBar);

        const handleBarBack = handleBar.clone();
        handleBarBack.position.x = -0.09;
        grp.add(handleBarBack);

        // 3 Engsel kuningan
        [-h * 0.35, 0, h * 0.35].forEach((hy) => {
            const hinge = new THREE.Mesh(new THREE.CylinderGeometry(0.02, 0.02, 0.12, 8), goldMat);
            hinge.position.set(0, hy, hingeSide * (w / 2 - 0.02));
            grp.add(hinge);
        });

        return grp;
    }

    // Tembok ujung koridor (berlubang di tengah x=-1.4..+1.4 untuk masuk lorong Toilet!)
    addWall(5.3, 5.0, 0.4, -4.05, 2.5, -16.2, lobbyWallMat, true);
    addWall(5.3, 5.0, 0.4, 4.05, 2.5, -16.2, lobbyWallMat, true);
    addWall(2.8, 1.8, 0.4, 0, 4.1, -16.2, lobbyWallMat, false);

    // Helper: Tanaman Hias Pot di Koridor
    function addPottedPlant(px, pz) {
        const plant = new THREE.Group();
        plant.position.set(px, 0, pz);

        const pot = new THREE.Mesh(
            new THREE.CylinderGeometry(0.26, 0.19, 0.48, 14),
            new THREE.MeshStandardMaterial({ color: 0x26211c, roughness: 0.45, metalness: 0.25 })
        );
        pot.position.set(0, 0.24, 0);
        plant.add(pot);

        const rim = new THREE.Mesh(new THREE.TorusGeometry(0.26, 0.025, 8, 20), goldMat);
        rim.rotation.x = Math.PI / 2;
        rim.position.set(0, 0.48, 0);
        plant.add(rim);

        const leafMat = new THREE.MeshStandardMaterial({ color: 0x1e5631, roughness: 0.7 });
        const leafMatLight = new THREE.MeshStandardMaterial({ color: 0x2d7a47, roughness: 0.65 });

        for (let i = 0; i < 6; i++) {
            const angle = (i / 6) * Math.PI * 2;
            const leaf = new THREE.Mesh(new THREE.ConeGeometry(0.14, 0.62, 6), i % 2 === 0 ? leafMat : leafMatLight);
            leaf.position.set(Math.cos(angle) * 0.14, 0.72, Math.sin(angle) * 0.14);
            leaf.rotation.z = -Math.cos(angle) * 0.45;
            leaf.rotation.x = Math.sin(angle) * 0.45;
            plant.add(leaf);
        }

        const centerLeaf = new THREE.Mesh(new THREE.ConeGeometry(0.13, 0.75, 6), leafMatLight);
        centerLeaf.position.set(0, 0.85, 0);
        plant.add(centerLeaf);

        scene.add(plant);
        addCollider(px, pz, 0.6, 0.6);
    }

    // Bangku koridor kanan & kiri (termasuk kursi tambahan di dekat area Toilet!)
    [-5.4, 5.4].forEach((bx) => {
        const rot = bx < 0 ? Math.PI / 2 : -Math.PI / 2;
        addCorridorBench(bx, 0.5, rot);
        addCorridorBench(bx, -6.5, rot);
        addCorridorBench(bx, -13.2, rot); // Kursi dekat area toilet agar tidak kosong
    });

    // Kursi tunggu tambahan di dinding belakang koridor mengapit pintu masuk toilet
    addCorridorBench(-4.1, -15.3, 0);
    addCorridorBench(4.1, -15.3, 0);

    // Tanaman hias di sepanjang koridor (dekat gerbang, sela bangku, & dekat toilet)
    addPottedPlant(-2.6, 7.1);
    addPottedPlant(2.6, 7.1);
    addPottedPlant(-5.6, -10.2);
    addPottedPlant(5.6, -10.2);
    addPottedPlant(-2.1, -15.3);
    addPottedPlant(2.1, -15.3);

    // Poster Film di Tembok Koridor (di antara pintu studio, kiri & kanan)
    posterPool.slice(0, 4).forEach((mv, idx) => {
        const isLeft = idx % 2 === 0;
        const cz = idx < 2 ? 0.5 : -6.5;
        const cx = isLeft ? -6.26 : 6.26;
        const pTex = createTextTexture([mv.title.toUpperCase(), `${mv.genre || 'Now Showing'} • ${mv.age_rating || 'SU'}`], {
            width: 340, height: 480, bg: '#13131c', border: '#D4AF65', titleColor: '#FFD770', subColor: '#F5F3EF', fontSizeTitle: 24, fontSizeSub: 17,
        });
        const pFrame = new THREE.Mesh(new THREE.BoxGeometry(0.08, 1.85, 1.25), goldMat);
        pFrame.position.set(cx, 2.35, cz);
        scene.add(pFrame);

        const pBoard = new THREE.Mesh(new THREE.BoxGeometry(0.11, 1.72, 1.14), new THREE.MeshBasicMaterial({ map: pTex }));
        pBoard.position.set(cx + (isLeft ? 0.02 : -0.02), 2.35, cz);
        scene.add(pBoard);
    });

    // =========================================================
    // TOILET / RESTROOM: MASUK LORONG LALU PECAH KANAN (WANITA) & KIRI (PRIA)
    // =========================================================
    const toiletSignTex = createTextTexture(['TOILET / RESTROOM', '← PRIA   |   WANITA →'], {
        width: 512, height: 140, bg: '#0c2329', border: '#38bdf8', titleColor: '#7dd3fc', subColor: '#F5F3EF', fontSizeTitle: 30, fontSizeSub: 20,
    });
    const toiletSign = new THREE.Mesh(new THREE.BoxGeometry(3.2, 0.8, 0.2), new THREE.MeshBasicMaterial({ map: toiletSignTex }));
    toiletSign.position.set(0, 3.85, -16.0);
    scene.add(toiletSign);

    const toiletHallFloor = new THREE.Mesh(new THREE.PlaneGeometry(3.0, 4.8), lobbyFloorMat);
    toiletHallFloor.rotation.x = -Math.PI / 2;
    toiletHallFloor.position.set(0, 0.008, -18.5);
    scene.add(toiletHallFloor);

    const toiletHallCeil = new THREE.Mesh(new THREE.PlaneGeometry(3.0, 4.8), lobbyCeilingMat);
    toiletHallCeil.rotation.x = Math.PI / 2;
    toiletHallCeil.position.set(0, 3.6, -18.5);
    scene.add(toiletHallCeil);

    addWall(0.3, 3.6, 4.8, -1.55, 1.8, -18.5, lobbyWallMat, true); // Dinding Kiri (Pintu Pria)
    addWall(0.3, 3.6, 4.8, 1.55, 1.8, -18.5, lobbyWallMat, true);  // Dinding Kanan (Pintu Wanita)
    addWall(3.4, 3.6, 0.3, 0, 1.8, -20.9, lobbyWallMat, true);     // Dinding Ujung (Wastafel)

    const toiletLight = new THREE.PointLight(0xbae6fd, 2.4, 12, 1.3);
    toiletLight.position.set(0, 3.2, -18.3);
    scene.add(toiletLight);

    // Pintu PRIA (Kiri lorong toilet) & Pintu WANITA (Kanan lorong toilet)
    [-1, 1].forEach((tSide) => {
        const isMen = tSide < 0;
        const dx = tSide * 1.36;
        const dz = -18.4;

        const dFrame = new THREE.Mesh(new THREE.BoxGeometry(0.14, 2.85, 1.45), goldMat);
        dFrame.position.set(dx, 1.425, dz);
        scene.add(dFrame);

        const dLeaf = createDetailedDoorLeaf(1.3, 2.75, isMen ? 0x1e293b : 0x3b1e2e, 1);
        dLeaf.position.set(dx - tSide * 0.04, 1.375, dz);
        scene.add(dLeaf);

        const lblTex = createTextTexture([isMen ? '← PRIA / MEN' : 'WANITA / WOMEN →'], {
            width: 280, height: 85, bg: '#0f172a', border: isMen ? '#38bdf8' : '#f472b6', titleColor: isMen ? '#7dd3fc' : '#f9a8d4', fontSizeTitle: 26,
        });
        const lbl = new THREE.Mesh(new THREE.BoxGeometry(0.08, 0.34, 1.25), new THREE.MeshBasicMaterial({ map: lblTex }));
        lbl.position.set(dx - tSide * 0.08, 3.1, dz);
        if (tSide > 0) lbl.rotation.y = Math.PI;
        scene.add(lbl);
    });

    // Render Semua Pintu Studio di KIRI & KANAN Koridor (khusus VIP ada lorong tambahan sebelum pintu!)
    studioDoors.forEach(({ studio: st, isLeft, side, zPos, isVip, isTarget }) => {
        const wallX = side * 6.32;
        const frameMat = isTarget
            ? new THREE.MeshStandardMaterial({ color: 0xd4af65, emissive: 0x6b531b, roughness: 0.3, metalness: 0.8 })
            : goldMat;

        // Kusen di dinding koridor utama (doorW = 2.2, doorH = 3.0)
        const postL = new THREE.Mesh(new THREE.BoxGeometry(0.26, doorH, 0.14), frameMat);
        postL.position.set(wallX + side * 0.12, doorH / 2, zPos + doorHalfW);
        scene.add(postL);

        const postR = postL.clone();
        postR.position.z = zPos - doorHalfW;
        scene.add(postR);

        const lintel = new THREE.Mesh(new THREE.BoxGeometry(0.26, 0.14, doorW + 0.28), frameMat);
        lintel.position.set(wallX + side * 0.12, doorH + 0.05, zPos);
        scene.add(lintel);

        if (isTarget) {
            if (isVip) {
                // Bangun Lorong Khusus VIP (4.5m) sebelum pintu masuk Studio VIP!
                const vipCenterX = side * (6.5 + vipHallLen / 2);
                const vipEndX = side * (6.5 + vipHallLen);

                const vipFloor = new THREE.Mesh(
                    new THREE.PlaneGeometry(vipHallLen + 0.4, doorW + 0.4),
                    new THREE.MeshStandardMaterial({ color: 0x3b1320, roughness: 0.8 })
                );
                vipFloor.rotation.x = -Math.PI / 2;
                vipFloor.position.set(vipCenterX, 0.012, zPos);
                scene.add(vipFloor);

                const vipCeil = new THREE.Mesh(new THREE.PlaneGeometry(vipHallLen + 0.4, doorW + 0.4), lobbyCeilingMat);
                vipCeil.rotation.x = Math.PI / 2;
                vipCeil.position.set(vipCenterX, 3.6, zPos);
                scene.add(vipCeil);

                // Dinding kiri & kanan lorong VIP
                addWall(vipHallLen, 3.6, 0.3, vipCenterX, 1.8, zPos + doorHalfW + 0.15, lobbyWallMat, true);
                addWall(vipHallLen, 3.6, 0.3, vipCenterX, 1.8, zPos - doorHalfW - 0.15, lobbyWallMat, true);

                // Lampu hangat di dalam lorong VIP
                const vipLight = new THREE.PointLight(0xffdf96, 2.2, 10, 1.4);
                vipLight.position.set(vipCenterX, 3.2, zPos);
                scene.add(vipLight);

                // Kusen & Pintu VIP yang TERBUKA di ujung lorong VIP
                const vPostL = postL.clone();
                vPostL.position.x = vipEndX;
                scene.add(vPostL);
                const vPostR = postR.clone();
                vPostR.position.x = vipEndX;
                scene.add(vPostR);
                const vLintel = lintel.clone();
                vLintel.position.x = vipEndX;
                scene.add(vLintel);

                const openDoorPivot = new THREE.Group();
                openDoorPivot.position.set(vipEndX, 0, zPos + doorHalfW - 0.06);
                openDoorPivot.rotation.y = side > 0 ? -Math.PI * 0.44 : Math.PI * 0.44;

                const openLeaf = createDetailedDoorLeaf(doorW - 0.12, doorH - 0.05, 0x4a2515, 1);
                openLeaf.position.set(0, (doorH - 0.05) / 2, -(doorW - 0.12) / 2);
                openDoorPivot.add(openLeaf);
                scene.add(openDoorPivot);
            } else {
                // Studio Regular / IMAX: Daun pintu langsung terbuka di koridor
                const openDoorPivot = new THREE.Group();
                openDoorPivot.position.set(side * 6.55, 0, zPos + doorHalfW - 0.06);
                openDoorPivot.rotation.y = side > 0 ? -Math.PI * 0.44 : Math.PI * 0.44;

                const openLeaf = createDetailedDoorLeaf(doorW - 0.12, doorH - 0.05, 0x3b2317, 1);
                openLeaf.position.set(0, (doorH - 0.05) / 2, -(doorW - 0.12) / 2);
                openDoorPivot.add(openLeaf);
                scene.add(openDoorPivot);
            }
        } else {
            // Pintu tertutup untuk studio lain (dengan detail handle, kickplate & molding)
            const closedDoor = createDetailedDoorLeaf(doorW - 0.12, doorH - 0.05, isVip ? 0x3a2016 : 0x261d22, 1);
            closedDoor.position.set(wallX, (doorH - 0.05) / 2, zPos);
            scene.add(closedDoor);
        }

        const sconce = new THREE.Mesh(
            new THREE.BoxGeometry(0.14, 0.45, 0.14),
            new THREE.MeshBasicMaterial({ color: isTarget ? 0xffdf80 : 0xd4af65 })
        );
        sconce.position.set(side * 6.22, 2.5, zPos + 1.35);
        scene.add(sconce);

        const labelLines = isTarget
            ? [`${st.name.toUpperCase()} (${st.studio_type})`, `★ ${st.studio_type.toUpperCase()} • ${st.capacity || ''} Kursi ★`]
            : [`${st.name.toUpperCase()}`, `${st.studio_type} • ${st.capacity || ''} Kursi`];

        const plaqueTex = createTextTexture(labelLines, {
            bg: isTarget ? '#221A08' : '#1A1715',
            border: isTarget ? '#FFD770' : '#B8944F',
            titleColor: isTarget ? '#FFD770' : '#E8CC8A',
            subColor: isTarget ? '#3FAF83' : '#D5D0C8',
            fontSizeTitle: 26,
            fontSizeSub: 18,
        });

        const plaque = new THREE.Mesh(
            new THREE.BoxGeometry(0.12, 0.9, 2.5),
            new THREE.MeshBasicMaterial({ map: plaqueTex })
        );
        plaque.position.set(side * 6.22, 3.75, zPos);
        if (!isLeft) plaque.rotation.y = Math.PI;
        scene.add(plaque);
    });

    // =========================================================
    // 3. STUDIO AUDITORIUM (Terhubung ke targetDoorZ di sisi targetSide!)
    // =========================================================
    const rowKeys = Object.keys(seatGroups);
    const totalRows = Math.max(rowKeys.length, 1);
    const maxSeatsInRow = Math.max(1, ...rowKeys.map(r => seatGroups[r].length));

    const centerAisleGap = 2.1; // Jalan HANYA di tengah!
    const seatSpacingX = 0.96;
    const halfMax = Math.ceil(maxSeatsInRow / 2);
    // Lebar auditorium pas dengan kursi terluar menempel ke dinding kiri & kanan (tanpa celah jalan samping)
    const audWidth = Math.max(11, centerAisleGap + (halfMax * 2 - 1) * seatSpacingX + 1.15);
    const audDepth = Math.max(26, totalRows * 1.7 + 15);

    const audEntryX = targetSide * (6.5 + (vipHallLen > 0 ? vipHallLen : 0.42));
    const audStartX = targetSide > 0 ? audEntryX : audEntryX - audWidth;
    const audFarWallX = targetSide > 0 ? audStartX + audWidth : audStartX;
    const audCenterX = audStartX + audWidth / 2;
    const audFrontZ = targetDoorZ + 3.2; // Pintu masuk selalu sejajar di bawah layar!
    const audBackZ = audFrontZ - audDepth;
    const audCenterZ = (audFrontZ + audBackZ) / 2;

    const audFloor = new THREE.Mesh(new THREE.PlaneGeometry(audWidth, audDepth), audCarpetMat);
    audFloor.rotation.x = -Math.PI / 2;
    audFloor.position.set(audCenterX, 0, audCenterZ);
    scene.add(audFloor);

    const audCeiling = new THREE.Mesh(new THREE.PlaneGeometry(audWidth, audDepth), new THREE.MeshStandardMaterial({ color: 0x070709, roughness: 0.95 }));
    audCeiling.rotation.x = Math.PI / 2;
    audCeiling.position.set(audCenterX, 9.5, audCenterZ);
    scene.add(audCeiling);

    addWall(audWidth, 9.5, 0.4, audCenterX, 4.75, audFrontZ, acousticWallMat, true);
    addWall(audWidth, 9.5, 0.4, audCenterX, 4.75, audBackZ, acousticWallMat, true);
    addWall(0.4, 9.5, audDepth, audFarWallX, 4.75, audCenterZ, acousticWallMat, true);

    // Tembok sisi pintu masuk auditorium: berlubang PERSIS seukuran pintu (doorW = 2.2m, doorH = 3.0m)
    const audSegFrontLen = Math.max(0.2, audFrontZ - (targetDoorZ + doorHalfW));
    addWall(0.4, 9.5, audSegFrontLen, audEntryX, 4.75, (audFrontZ + (targetDoorZ + doorHalfW)) / 2, acousticWallMat, true);

    const audSegBackLen = Math.max(0.2, (targetDoorZ - doorHalfW) - audBackZ);
    addWall(0.4, 9.5, audSegBackLen, audEntryX, 4.75, ((targetDoorZ - doorHalfW) + audBackZ) / 2, acousticWallMat, true);

    addWall(0.4, 9.5 - doorH, doorW, audEntryX, doorH + (9.5 - doorH) / 2, targetDoorZ, acousticWallMat, false);

    // Auditorium lighting so speakers, risers, and seats are clearly visible while keeping cinema mood
    const auditoriumLight = new THREE.PointLight(0xffdfb0, 2.6, 48, 1.2);
    auditoriumLight.position.set(audCenterX, 8.8, audCenterZ);
    scene.add(auditoriumLight);

    const screenGlow = new THREE.PointLight(0x9bc5ff, 2.8, 32, 1.2);
    screenGlow.position.set(audCenterX, 5.2, audFrontZ - 4.0);
    scene.add(screenGlow);

    // Giant Cinema Screen + Main Front Speakers flanking screen
    const screenW = Math.min(audWidth - 3.2, 15.5);
    const screenH = 6.2;
    const screenTex = createTextTexture([movieTitle.toUpperCase(), `${targetStudioName} • ${showtimeText}`], {
        width: 1024, height: 420, bg: '#0E1726', border: '#D4AF65', titleColor: '#F5F3EF', subColor: '#D4AF65', fontSizeTitle: 54, fontSizeSub: 28,
    });
    const cinemaScreen = new THREE.Mesh(
        new THREE.PlaneGeometry(screenW, screenH),
        new THREE.MeshBasicMaterial({ map: screenTex })
    );
    cinemaScreen.position.set(audCenterX, 5.3, audFrontZ - 0.35);
    cinemaScreen.rotation.y = Math.PI;
    scene.add(cinemaScreen);

    const screenFrame = new THREE.Mesh(
        new THREE.BoxGeometry(screenW + 0.5, screenH + 0.5, 0.15),
        new THREE.MeshStandardMaterial({ color: 0x1a1510, roughness: 0.5 })
    );
    screenFrame.position.set(audCenterX, 5.3, audFrontZ - 0.24);
    scene.add(screenFrame);

    // Main Front Cinema Speakers (Left & Right of Screen)
    addCinemaSpeaker(audCenterX - screenW / 2 - 0.7, 3.8, audFrontZ - 0.5, Math.PI, 1.45);
    addCinemaSpeaker(audCenterX + screenW / 2 + 0.7, 3.8, audFrontZ - 0.5, Math.PI, 1.45);

    // Projection Booth Window (Kaca Ruang Proyektor)
    const boothGlass = new THREE.Mesh(new THREE.BoxGeometry(2.8, 1.1, 0.08), glassMat);
    boothGlass.position.set(audCenterX, 7.6, audBackZ + 0.28);
    scene.add(boothGlass);

    const boothFrame = new THREE.Mesh(new THREE.BoxGeometry(3.0, 1.3, 0.12), darkWoodMat);
    boothFrame.position.set(audCenterX, 7.6, audBackZ + 0.22);
    scene.add(boothFrame);

    const projLens = new THREE.Mesh(
        new THREE.CylinderGeometry(0.18, 0.18, 0.25, 16),
        new THREE.MeshBasicMaterial({ color: 0xdbeafe })
    );
    projLens.rotation.x = Math.PI / 2;
    projLens.position.set(audCenterX, 7.6, audBackZ + 0.32);
    scene.add(projLens);

    // Pintu Keluar Studio (EXIT) di bawah layar di dinding seberang pintu masuk
    const exitTex = createTextTexture(['EXIT / KELUAR'], {
        width: 256, height: 80, bg: '#064e3b', border: '#22c55e', titleColor: '#4ade80', fontSizeTitle: 26,
    });
    const exitX = audFarWallX - targetSide * 0.28;
    const exitZ = audFrontZ - 3.3;

    const exitDoor = new THREE.Mesh(
        new THREE.BoxGeometry(0.16, 2.7, 1.5),
        new THREE.MeshStandardMaterial({ color: 0x1b2420, roughness: 0.45, metalness: 0.3 })
    );
    exitDoor.position.set(exitX, 1.35, exitZ);
    scene.add(exitDoor);

    const crashBar = new THREE.Mesh(new THREE.BoxGeometry(0.08, 0.1, 1.15), goldMat);
    crashBar.position.set(exitX - targetSide * 0.12, 1.15, exitZ);
    scene.add(crashBar);

    const exitSign = new THREE.Mesh(
        new THREE.BoxGeometry(0.14, 0.42, 1.2),
        new THREE.MeshBasicMaterial({ map: exitTex })
    );
    exitSign.position.set(exitX - targetSide * 0.08, 3.05, exitZ);
    scene.add(exitSign);

    const exitLight = new THREE.PointLight(0x22c55e, 1.2, 9, 1.5);
    exitLight.position.set(exitX - targetSide * 0.6, 3.0, exitZ);
    scene.add(exitLight);

    // Surround Speakers & Wall Sconces along Auditorium Side Walls
    for (let wz = audFrontZ - 7; wz > audBackZ + 3; wz -= 5.5) {
        [audStartX + 0.28, audStartX + audWidth - 0.28].forEach((sx, idx) => {
            const side = idx === 0 ? -1 : 1;
            const rot = idx === 0 ? Math.PI / 2 : -Math.PI / 2;

            // Surround Speaker mounted high on side wall
            addCinemaSpeaker(sx - side * 0.1, 5.2, wz, rot, 0.95);

            // Warm dim wall sconce
            const sconceBody = new THREE.Mesh(new THREE.BoxGeometry(0.16, 0.75, 0.24), goldMat);
            sconceBody.position.set(sx, 3.4, wz);
            scene.add(sconceBody);

            const sconceGlow = new THREE.Mesh(
                new THREE.BoxGeometry(0.18, 0.45, 0.16),
                new THREE.MeshBasicMaterial({ color: 0xffd78a })
            );
            sconceGlow.position.set(sx - side * 0.04, 3.4, wz);
            scene.add(sconceGlow);

            const wallLight = new THREE.PointLight(0xffd380, 1.25, 12, 1.5);
            wallLight.position.set(sx - side * 0.7, 3.8, wz);
            scene.add(wallLight);
        });
    }

    // =========================================================
    // 4. TIERED SEATS (HANYA JALAN DI TENGAH, RAPAT KE DINDING)
    // =========================================================
    const seatGeoBase = new THREE.BoxGeometry(0.62, 0.26, 0.56);
    const seatGeoBack = new THREE.BoxGeometry(0.62, 0.74, 0.14);
    const seatGeoArm = new THREE.BoxGeometry(0.1, 0.38, 0.54);

    const matMine = new THREE.MeshStandardMaterial({ color: 0xe8c36a, emissive: 0x6b4f12, roughness: 0.22, metalness: 0.45 });
    const matSold = new THREE.MeshStandardMaterial({ color: 0xd64545, emissive: 0x3f0d0d, roughness: 0.45 });
    const matAvail = new THREE.MeshStandardMaterial({ color: 0x1b3b5a, emissive: 0x071320, roughness: 0.6 });
    const matOff = new THREE.MeshStandardMaterial({ color: 0x2c2c34, roughness: 0.85 });

    const beacons = [];
    let mySeatFocus = null;

    const firstRowZ = audFrontZ - 8.0;
    const rowSpacingZ = 1.65;
    const stepHeightY = 0.28;

    rowKeys.forEach((rowLabel, rIdx) => {
        const seats = seatGroups[rowLabel];
        const rowZ = firstRowZ - rIdx * rowSpacingZ;
        const rowY = rIdx * stepHeightY;

        // Tiered riser platform full width (no side walkways)
        const riser = new THREE.Mesh(
            new THREE.BoxGeometry(audWidth - 0.5, Math.max(0.15, rowY + 0.15), rowSpacingZ),
            new THREE.MeshStandardMaterial({ color: 0x140f14, roughness: 0.88 })
        );
        riser.position.set(audCenterX, (rowY + 0.15) / 2 - 0.15, rowZ);
        scene.add(riser);

        // Glowing gold step strips flanking only the center aisle
        const wingWidth = (audWidth - 0.8 - centerAisleGap) / 2;
        [-1, 1].forEach((side) => {
            const strip = new THREE.Mesh(
                new THREE.BoxGeometry(wingWidth, 0.03, 0.04),
                new THREE.MeshBasicMaterial({ color: 0xd4af65 })
            );
            strip.position.set(audCenterX + side * (centerAisleGap / 2 + wingWidth / 2), rowY + 0.015, rowZ + rowSpacingZ / 2 - 0.05);
            scene.add(strip);
        });

        // Split seats into Left Wing & Right Wing, flush toward side walls, leaving ONLY center aisle open
        const halfIdx = Math.ceil(seats.length / 2);

        seats.forEach((st, sIdx) => {
            const isLeftWing = sIdx < halfIdx;
            const seatX = isLeftWing
                ? audCenterX - centerAisleGap / 2 - (halfIdx - sIdx - 0.5) * seatSpacingX
                : audCenterX + centerAisleGap / 2 + (sIdx - halfIdx + 0.5) * seatSpacingX;

            const seatCode = st.seat_code;
            const isMine = myCodes.includes(seatCode);
            const isSold = !isMine && soldCodes.includes(seatCode);
            const isOff = !st.is_active;

            const mat = isMine ? matMine : (isSold ? matSold : (isOff ? matOff : matAvail));

            const seatGroup = new THREE.Group();
            seatGroup.position.set(seatX, rowY, rowZ);
            seatGroup.rotation.y = Math.PI;

            const base = new THREE.Mesh(seatGeoBase, mat);
            base.position.set(0, 0.28, 0);
            seatGroup.add(base);

            const back = new THREE.Mesh(seatGeoBack, mat);
            back.position.set(0, 0.63, 0.24);
            back.rotation.x = 0.12;
            seatGroup.add(back);

            const armL = new THREE.Mesh(seatGeoArm, darkWoodMat);
            armL.position.set(-0.32, 0.38, 0);
            seatGroup.add(armL);

            const armR = armL.clone();
            armR.position.x = 0.32;
            seatGroup.add(armR);

            // Collider ramping hanya pada sandaran kursi agar lorong baris kursi (cell) bisa dimasuki & dilalui!
            addCollider(seatX, rowZ - 0.16, 0.52, 0.34);

            if (isMine) {
                const beacon = new THREE.Mesh(
                    new THREE.OctahedronGeometry(0.18, 0),
                    new THREE.MeshBasicMaterial({ color: 0xffdf80 })
                );
                beacon.position.set(0, 1.55, 0);
                seatGroup.add(beacon);
                beacons.push(beacon);

                const badgeTex = createTextTexture([seatCode, 'KURSI ANDA'], {
                    width: 256, height: 110, bg: '#1B1508', border: '#FFD770', titleColor: '#FFD770', subColor: '#FFFFFF', fontSizeTitle: 36, fontSizeSub: 20,
                });
                const badge = new THREE.Mesh(
                    new THREE.PlaneGeometry(0.78, 0.34),
                    new THREE.MeshBasicMaterial({ map: badgeTex, side: THREE.DoubleSide })
                );
                badge.position.set(0, 2.05, 0);
                seatGroup.add(badge);

                if (!mySeatFocus) {
                    // POV duduk tepat di atas bantalan kursi menghadap layar
                    mySeatFocus = { x: seatX, y: rowY + 1.15, z: rowZ + 0.05 };
                }
            }

            scene.add(seatGroup);
        });
    });

    // =========================================================
    // 5. FIRST-PERSON CAMERA, COLLISION-SAFE MOVEMENT & AUTO-TOUR
    // =========================================================
    let yaw = 0;
    let pitch = -0.04;
    const keys = {};
    let isDragging = false;
    let lastMouseX = 0;
    let lastMouseY = 0;

    let tweenTarget = null;
    let tourWaypoints = [];
    let tourActive = false;

    function setCameraImmediate(x, y, z, newYaw = 0, newPitch = -0.04) {
        camera.position.set(x, y, z);
        yaw = newYaw;
        pitch = newPitch;
    }

    setCameraImmediate(0, 1.7, 17.5, 0.14, -0.03);

    const presets = {
        lobby: { x: 0, y: 1.7, z: 17.5, yaw: 0.14, pitch: -0.03, label: 'Lobby & Loket Tiket' },
        corridor: { x: 0, y: 1.7, z: 5.5, yaw: 0, pitch: -0.02, label: 'Koridor Studio' },
        auditorium: {
            x: audCenterX,
            y: 1.75,
            z: targetDoorZ,
            yaw: 0,
            pitch: 0.08,
            label: `Pintu Bawah Layar (${targetStudioName})`,
        },
        mySeat: mySeatFocus
            ? { x: mySeatFocus.x, y: mySeatFocus.y, z: mySeatFocus.z, yaw: Math.PI, pitch: 0.04, isSeated: true, label: `POV Duduk — Kursi ${myCodes.join(', ')}` }
            : { x: audCenterX, y: 2.8, z: firstRowZ - 4, yaw: Math.PI, pitch: -0.08, label: targetStudioName },
    };

    let isSeated = false;

    function goTo(presetKey) {
        tourActive = false;
        tourWaypoints = [];
        const p = presets[presetKey];
        if (!p) return;
        isSeated = Boolean(p.isSeated);
        tweenTarget = { ...p, speed: 0.08 };
        onZoneChange(p.label);
    }

    function startAutoTour() {
        setCameraImmediate(0, 1.7, 17.5, 0.25, -0.03);
        tourActive = true;
        const turnYaw = targetSide > 0 ? -Math.PI / 2 : Math.PI / 2;
        tourWaypoints = [
            { x: -1.8, y: 1.7, z: 14.5, yaw: 0.45, pitch: -0.03, speed: 0.035, label: 'Lobby Terang • Loket & F&B' },
            { x: 0, y: 1.7, z: 7.5, yaw: 0, pitch: -0.02, speed: 0.04, label: 'Masuk Koridor Studio' },
            { x: 0, y: 1.7, z: targetDoorZ, yaw: turnYaw, pitch: -0.02, speed: 0.04, label: `Menuju Pintu ${targetStudioName}` },
            ...(isTargetVip ? [{ x: targetSide * (6.5 + vipHallLen / 2), y: 1.7, z: targetDoorZ, yaw: turnYaw, pitch: -0.02, speed: 0.04, label: 'Melewati Lorong Khusus VIP' }] : []),
            { x: audCenterX, y: 1.75, z: targetDoorZ, yaw: 0, pitch: 0.08, speed: 0.045, label: 'Lorong Tengah Bawah Layar' },
            { ...presets.mySeat, speed: 0.045 },
        ];
        tweenTarget = tourWaypoints.shift();
        onZoneChange(tweenTarget.label);
    }

    const canvasEl = renderer.domElement;
    canvasEl.addEventListener('mousedown', (e) => {
        if (document.pointerLockElement === canvasEl) return;
        isDragging = true;
        lastMouseX = e.clientX;
        lastMouseY = e.clientY;
    });

    window.addEventListener('mouseup', () => { isDragging = false; });

    window.addEventListener('mousemove', (e) => {
        if (document.pointerLockElement === canvasEl) {
            tourActive = false;
            tweenTarget = null;
            yaw -= e.movementX * 0.0024;
            pitch -= e.movementY * 0.0024;
            pitch = Math.max(-1.2, Math.min(1.2, pitch));
        } else if (isDragging) {
            tourActive = false;
            tweenTarget = null;
            const dx = e.clientX - lastMouseX;
            const dy = e.clientY - lastMouseY;
            lastMouseX = e.clientX;
            lastMouseY = e.clientY;
            yaw -= dx * 0.004;
            pitch -= dy * 0.004;
            pitch = Math.max(-1.2, Math.min(1.2, pitch));
        }
    });

    // Touch look support for mobile devices
    let touchLookId = null;
    let lastTouchX = 0;
    let lastTouchY = 0;

    canvasEl.addEventListener('touchstart', (e) => {
        if (e.touches.length === 1) {
            touchLookId = e.touches[0].identifier;
            lastTouchX = e.touches[0].clientX;
            lastTouchY = e.touches[0].clientY;
        }
    }, { passive: true });

    canvasEl.addEventListener('touchmove', (e) => {
        for (let i = 0; i < e.changedTouches.length; i++) {
            const touch = e.changedTouches[i];
            if (touch.identifier === touchLookId) {
                tourActive = false;
                tweenTarget = null;
                const dx = touch.clientX - lastTouchX;
                const dy = touch.clientY - lastTouchY;
                lastTouchX = touch.clientX;
                lastTouchY = touch.clientY;
                yaw -= dx * 0.005;
                pitch -= dy * 0.005;
                pitch = Math.max(-1.2, Math.min(1.2, pitch));
                break;
            }
        }
    }, { passive: true });

    canvasEl.addEventListener('touchend', () => {
        touchLookId = null;
    }, { passive: true });

    const onKeyDown = (e) => {
        if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) return;
        const code = e.code;
        if (['KeyW', 'KeyA', 'KeyS', 'KeyD', 'ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(code)) {
            tourActive = false;
            tweenTarget = null;
            isSeated = false;
            keys[code] = true;
        }
        if (code === 'ShiftLeft' || code === 'ShiftRight') keys.Shift = true;
    };
    const onKeyUp = (e) => {
        keys[e.code] = false;
        if (e.code === 'ShiftLeft' || e.code === 'ShiftRight') keys.Shift = false;
    };
    window.addEventListener('keydown', onKeyDown);
    window.addEventListener('keyup', onKeyUp);

    const onResize = () => {
        if (!container.clientWidth || !container.clientHeight) return;
        camera.aspect = container.clientWidth / container.clientHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(container.clientWidth, container.clientHeight);
    };
    window.addEventListener('resize', onResize);

    const clock = new THREE.Clock();
    let animId = null;

    function animate() {
        animId = requestAnimationFrame(animate);
        const dt = Math.min(clock.getDelta(), 0.05);
        const t = clock.elapsedTime;

        beacons.forEach((b, idx) => {
            b.rotation.y = t * 2.2 + idx;
            b.position.y = 1.55 + Math.sin(t * 3 + idx) * 0.1;
        });

        if (tweenTarget) {
            const s = tweenTarget.speed || 0.06;
            camera.position.x += (tweenTarget.x - camera.position.x) * s;
            camera.position.y += (tweenTarget.y - camera.position.y) * s;
            camera.position.z += (tweenTarget.z - camera.position.z) * s;
            yaw += (tweenTarget.yaw - yaw) * s;
            pitch += (tweenTarget.pitch - pitch) * s;

            const dist = Math.hypot(
                tweenTarget.x - camera.position.x,
                tweenTarget.y - camera.position.y,
                tweenTarget.z - camera.position.z
            );

            if (dist < 0.22) {
                if (tweenTarget.isSeated) isSeated = true;
                if (tourActive && tourWaypoints.length > 0) {
                    tweenTarget = tourWaypoints.shift();
                    onZoneChange(tweenTarget.label);
                } else {
                    tweenTarget = null;
                    tourActive = false;
                }
            }
        } else {
            const speed = (keys.Shift ? 9.0 : 5.0) * dt;
            const forwardX = -Math.sin(yaw);
            const forwardZ = -Math.cos(yaw);
            const rightX = Math.cos(yaw);
            const rightZ = -Math.sin(yaw);

            let moveX = 0;
            let moveZ = 0;

            if (keys.KeyW || keys.ArrowUp) { moveX += forwardX * speed; moveZ += forwardZ * speed; }
            if (keys.KeyS || keys.ArrowDown) { moveX -= forwardX * speed; moveZ -= forwardZ * speed; }
            if (keys.KeyA || keys.ArrowLeft) { moveX -= rightX * speed; moveZ -= rightZ * speed; }
            if (keys.KeyD || keys.ArrowRight) { moveX += rightX * speed; moveZ += rightZ * speed; }

            const inAuditorium = camera.position.x >= audStartX && camera.position.x <= audStartX + audWidth && camera.position.z <= audFrontZ;
            const playerRadius = inAuditorium ? 0.24 : 0.42;

            if (moveX !== 0 && !collidesAt(camera.position.x + moveX, camera.position.z, playerRadius)) {
                camera.position.x += moveX;
            }
            if (moveZ !== 0 && !collidesAt(camera.position.x, camera.position.z + moveZ, playerRadius)) {
                camera.position.z += moveZ;
            }

            if (!isSeated) {
                let targetEyeY = 1.7;
                if (camera.position.x >= audStartX && camera.position.x <= audStartX + audWidth && camera.position.z <= firstRowZ + 0.8) {
                    const approxRow = Math.max(0, Math.round((firstRowZ - camera.position.z) / rowSpacingZ));
                    const clampedRow = Math.min(totalRows - 1, approxRow);
                    targetEyeY = clampedRow * stepHeightY + 1.75;
                }
                camera.position.y += (targetEyeY - camera.position.y) * 0.12;
            }
        }

        camera.rotation.order = 'YXZ';
        camera.rotation.y = yaw;
        camera.rotation.x = pitch;

        renderer.render(scene, camera);
    }

    animate();

    return {
        goTo,
        startAutoTour,
        requestPointerLock: () => canvasEl.requestPointerLock?.(),
        setMove: (code, active) => {
            if (active) {
                tourActive = false;
                tweenTarget = null;
                isSeated = false;
            }
            keys[code] = active;
        },
        resize: onResize,
        destroy: () => {
            if (animId) cancelAnimationFrame(animId);
            window.removeEventListener('keydown', onKeyDown);
            window.removeEventListener('keyup', onKeyUp);
            window.removeEventListener('resize', onResize);
            renderer.dispose();
        },
    };
}

window.initCinema3D = initCinema3D;
