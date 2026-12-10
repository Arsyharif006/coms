import * as THREE from 'three';
import { CSS3DRenderer, CSS3DObject } from 'three/examples/jsm/renderers/CSS3DRenderer.js';

const TMDB_API_KEY = '8b6e9b0f80c1340d69cab7c761dadf27';
const TMDB_BASE_URL = 'https://api.themoviedb.org/3';
const TMDB_BACKDROP_URL = 'https://image.tmdb.org/t/p/w1280';
const TMDB_POSTER_URL = 'https://image.tmdb.org/t/p/w500';

function loadCorsImage(url) {
    return new Promise((resolve) => {
        if (!url) {
            resolve(null);
            return;
        }
        const corsUrl = url.includes('image.tmdb.org') && !url.includes('cors=')
            ? `${url}${url.includes('?') ? '&' : '?'}cors=1`
            : url;
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => resolve(img);
        img.onerror = () => resolve(null);
        img.src = corsUrl;
    });
}

function drawCoverImage(ctx, img, w, h, zoom = 1, panX = 0, panY = 0, alpha = 1) {
    if (!img || !img.naturalWidth || !img.naturalHeight) return;
    const imgRatio = img.naturalWidth / img.naturalHeight;
    const canvasRatio = w / h;
    let drawW = w;
    let drawH = h;
    if (imgRatio > canvasRatio) {
        drawH = h * zoom;
        drawW = drawH * imgRatio;
    } else {
        drawW = w * zoom;
        drawH = drawW / imgRatio;
    }
    const dx = (w - drawW) * 0.5 + panX * (drawW - w) * 0.35;
    const dy = (h - drawH) * 0.5 + panY * (drawH - h) * 0.35;
    ctx.save();
    ctx.globalAlpha = alpha;
    ctx.drawImage(img, dx, dy, drawW, drawH);
    ctx.restore();
}

function applyPosterToBoard(board, img) {
    if (!board || !img) return;
    const pCanvas = document.createElement('canvas');
    pCanvas.width = 360;
    pCanvas.height = 520;
    const pCtx = pCanvas.getContext('2d');
    drawCoverImage(pCtx, img, 360, 520, 1);
    pCtx.strokeStyle = '#D4AF65';
    pCtx.lineWidth = 8;
    pCtx.strokeRect(4, 4, 352, 512);
    const tex = new THREE.CanvasTexture(pCanvas);
    tex.colorSpace = THREE.SRGBColorSpace;
    board.material.map = tex;
    board.material.needsUpdate = true;
}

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
        onDoorProximity = () => {},
        onTicketReceived = () => {},
    } = config;

    // Scene & Renderer
    const scene = new THREE.Scene();
    scene.background = new THREE.Color(0x0c0b0d);
    scene.fog = new THREE.FogExp2(0x0c0b0d, 0.008);

    const width = container.clientWidth || 800;
    const height = container.clientHeight || 520;

    const camera = new THREE.PerspectiveCamera(68, width / height, 0.1, 160);
    scene.add(camera);

    // First-person Popcorn Bucket di tangan pemain (muncul & animasi angkat saat diaktifkan)
    const handPopcornGroup = new THREE.Group();
    const bucketBody = new THREE.Mesh(
        new THREE.CylinderGeometry(0.115, 0.085, 0.24, 16),
        new THREE.MeshStandardMaterial({ color: 0xb91c1c, roughness: 0.45 })
    );
    handPopcornGroup.add(bucketBody);
    const bucketRim = new THREE.Mesh(
        new THREE.TorusGeometry(0.115, 0.012, 8, 20),
        new THREE.MeshStandardMaterial({ color: 0xd4af65, metalness: 0.6, roughness: 0.3 })
    );
    bucketRim.rotation.x = Math.PI / 2;
    bucketRim.position.y = 0.12;
    handPopcornGroup.add(bucketRim);
    const bucketBand = new THREE.Mesh(
        new THREE.CylinderGeometry(0.104, 0.096, 0.06, 16),
        new THREE.MeshStandardMaterial({ color: 0xfef3c7, roughness: 0.5 })
    );
    bucketBand.position.y = 0.01;
    handPopcornGroup.add(bucketBand);
    const popKernelMat = new THREE.MeshStandardMaterial({ color: 0xfde68a, emissive: 0x5c430d, roughness: 0.85 });
    [
        [0, 0.14, 0, 0.042],
        [-0.045, 0.135, 0.03, 0.036],
        [0.045, 0.135, 0.025, 0.038],
        [0.02, 0.145, -0.04, 0.035],
        [-0.035, 0.13, -0.035, 0.034],
        [0.055, 0.125, -0.02, 0.032],
    ].forEach(([px, py, pz, pr]) => {
        const puff = new THREE.Mesh(new THREE.SphereGeometry(pr, 8, 8), popKernelMat);
        puff.position.set(px, py, pz);
        handPopcornGroup.add(puff);
    });
    handPopcornGroup.position.set(-0.31, -0.78, -0.52);
    handPopcornGroup.rotation.set(0.14, 0.25, -0.12);
    handPopcornGroup.visible = false;
    camera.add(handPopcornGroup);

    const handDrinkGroup = new THREE.Group();
    const drinkCup = new THREE.Mesh(
        new THREE.CylinderGeometry(0.068, 0.05, 0.21, 16),
        new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.35, metalness: 0.2 })
    );
    handDrinkGroup.add(drinkCup);
    const drinkBand = new THREE.Mesh(
        new THREE.CylinderGeometry(0.064, 0.058, 0.045, 16),
        new THREE.MeshStandardMaterial({ color: 0xd4af65, metalness: 0.65, roughness: 0.25 })
    );
    drinkBand.position.y = 0.02;
    handDrinkGroup.add(drinkBand);
    const drinkLid = new THREE.Mesh(
        new THREE.CylinderGeometry(0.072, 0.072, 0.018, 16),
        new THREE.MeshStandardMaterial({ color: 0xf8fafc, roughness: 0.3 })
    );
    drinkLid.position.y = 0.11;
    handDrinkGroup.add(drinkLid);
    const drinkStraw = new THREE.Mesh(
        new THREE.CylinderGeometry(0.006, 0.006, 0.14, 8),
        new THREE.MeshStandardMaterial({ color: 0xef4444, roughness: 0.4 })
    );
    drinkStraw.position.set(0.015, 0.17, 0);
    drinkStraw.rotation.z = -0.15;
    handDrinkGroup.add(drinkStraw);
    handDrinkGroup.position.set(0.31, -0.78, -0.52);
    handDrinkGroup.rotation.set(0.14, -0.25, 0.12);
    handDrinkGroup.visible = false;
    camera.add(handDrinkGroup);

    const handPhoneChargeGroup = new THREE.Group();
    const phoneBody = new THREE.Mesh(
        new THREE.BoxGeometry(0.16, 0.27, 0.025),
        new THREE.MeshStandardMaterial({ color: 0x111827, metalness: 0.5, roughness: 0.25 })
    );
    handPhoneChargeGroup.add(phoneBody);
    const phoneScreen = new THREE.Mesh(
        new THREE.PlaneGeometry(0.135, 0.235),
        new THREE.MeshBasicMaterial({ color: 0x38bdf8 })
    );
    phoneScreen.position.z = 0.014;
    handPhoneChargeGroup.add(phoneScreen);
    handPhoneChargeGroup.position.set(0.31, -0.78, -0.52);
    handPhoneChargeGroup.rotation.set(-0.42, 0.08, 0);
    handPhoneChargeGroup.visible = false;
    camera.add(handPhoneChargeGroup);

    function buildMerch3DMesh(key) {
        const group = new THREE.Group();
        const gold = new THREE.MeshStandardMaterial({ color: 0xd4af65, metalness: 0.75, roughness: 0.25 });
        const dark = new THREE.MeshStandardMaterial({ color: 0x18181b, roughness: 0.65 });
        const crimson = new THREE.MeshStandardMaterial({ color: 0x7f1d1d, roughness: 0.6 });

        if (key === 'shirt') {
            const torso = new THREE.Mesh(new THREE.BoxGeometry(0.54, 0.66, 0.16), dark);
            group.add(torso);
            [-1, 1].forEach((side) => {
                const sleeve = new THREE.Mesh(new THREE.BoxGeometry(0.24, 0.2, 0.15), dark);
                sleeve.position.set(side * 0.34, 0.19, 0);
                sleeve.rotation.z = -side * 0.32;
                group.add(sleeve);
            });
            const collar = new THREE.Mesh(new THREE.TorusGeometry(0.11, 0.025, 8, 16), gold);
            collar.rotation.x = Math.PI / 2;
            collar.position.y = 0.33;
            group.add(collar);
            const emblem = new THREE.Mesh(new THREE.BoxGeometry(0.26, 0.14, 0.015), gold);
            emblem.position.set(0, 0.08, 0.085);
            group.add(emblem);
        } else if (key === 'bracelet') {
            const band = new THREE.Mesh(new THREE.TorusGeometry(0.22, 0.045, 14, 28), dark);
            band.rotation.x = Math.PI / 3;
            group.add(band);
            for (let index = 0; index < 6; index++) {
                const angle = (index / 6) * Math.PI * 2;
                const bead = new THREE.Mesh(new THREE.SphereGeometry(0.052, 10, 10), gold);
                bead.position.set(
                    Math.cos(angle) * 0.22,
                    Math.sin(angle) * 0.22 * Math.cos(Math.PI / 3),
                    Math.sin(angle) * 0.22 * Math.sin(Math.PI / 3)
                );
                group.add(bead);
            }
            const charm = new THREE.Mesh(new THREE.OctahedronGeometry(0.075, 0), gold);
            charm.position.set(0, -0.18, 0.2);
            group.add(charm);
        } else if (key === 'cap') {
            const dome = new THREE.Mesh(new THREE.SphereGeometry(0.24, 18, 14, 0, Math.PI * 2, 0, Math.PI * 0.52), crimson);
            dome.position.y = -0.02;
            group.add(dome);
            const visor = new THREE.Mesh(new THREE.CylinderGeometry(0.24, 0.26, 0.025, 18, 1, false, -Math.PI * 0.35, Math.PI * 0.7), dark);
            visor.position.set(0, -0.02, 0.12);
            group.add(visor);
            const badge = new THREE.Mesh(new THREE.BoxGeometry(0.11, 0.07, 0.02), gold);
            badge.position.set(0, 0.08, 0.22);
            group.add(badge);
        } else {
            const ring = new THREE.Mesh(new THREE.TorusGeometry(0.11, 0.02, 10, 22), gold);
            ring.position.y = 0.22;
            group.add(ring);
            const chain = new THREE.Mesh(new THREE.CylinderGeometry(0.015, 0.015, 0.12, 8), gold);
            chain.position.y = 0.08;
            group.add(chain);
            const charm = new THREE.Mesh(new THREE.BoxGeometry(0.28, 0.22, 0.045), dark);
            charm.position.y = -0.08;
            group.add(charm);
        }

        return group;
    }

    const renderer = new THREE.WebGLRenderer({ antialias: true, powerPreference: 'high-performance' });
    renderer.setSize(width, height);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.2;
    if (getComputedStyle(container).position === 'static') {
        container.style.position = 'relative';
    }
    container.appendChild(renderer.domElement);

    function captureStudioPhoto() {
        const sourceWidth = renderer.domElement.width;
        const sourceHeight = renderer.domElement.height;
        if (!sourceWidth || !sourceHeight) {
            throw new Error('Layar game belum siap untuk mengambil foto.');
        }

        const width = Math.min(sourceWidth, 1280);
        const height = Math.max(1, Math.round(sourceHeight * (width / sourceWidth)));
        const target = new THREE.WebGLRenderTarget(width, height, { depthBuffer: true });
        target.texture.colorSpace = THREE.SRGBColorSpace;
        const pixels = new Uint8Array(width * height * 4);
        const previousTarget = renderer.getRenderTarget();
        const phoneWasVisible = handPhoneChargeGroup.visible;

        try {
            handPhoneChargeGroup.visible = false;
            renderer.setRenderTarget(target);
            renderer.render(scene, camera);
            renderer.readRenderTargetPixels(target, 0, 0, width, height, pixels);
        } finally {
            renderer.setRenderTarget(previousTarget);
            target.dispose();
            handPhoneChargeGroup.visible = phoneWasVisible;
        }

        const photoCanvas = document.createElement('canvas');
        photoCanvas.width = width;
        photoCanvas.height = height;
        const photoContext = photoCanvas.getContext('2d');
        if (!photoContext) {
            throw new Error('Tidak dapat menyiapkan gambar hasil foto.');
        }

        const image = photoContext.createImageData(width, height);
        const rowSize = width * 4;
        for (let row = 0; row < height; row++) {
            const sourceStart = row * rowSize;
            const targetStart = (height - row - 1) * rowSize;
            image.data.set(pixels.subarray(sourceStart, sourceStart + rowSize), targetStart);
        }
        photoContext.putImageData(image, 0, 0);

        return photoCanvas.toDataURL('image/jpeg', 0.9);
    }

    // CSS3D Overlay Renderer untuk memutar trailer langsung di bidang layar bioskop 3D
    const cssScene = new THREE.Scene();
    const cssRenderer = new CSS3DRenderer();
    cssRenderer.setSize(width, height);
    cssRenderer.domElement.style.position = 'absolute';
    cssRenderer.domElement.style.top = '0';
    cssRenderer.domElement.style.left = '0';
    cssRenderer.domElement.style.width = '100%';
    cssRenderer.domElement.style.height = '100%';
    cssRenderer.domElement.style.pointerEvents = 'none';
    cssRenderer.domElement.style.visibility = 'hidden';
    cssRenderer.domElement.style.opacity = '0';
    container.appendChild(cssRenderer.domElement);

    // =========================================================
    // COLLISION SYSTEM (AABB 2D Wall & Obstacle Colliders)
    // =========================================================
    const colliders = [];
    function addCollider(cx, cz, w, d) {
        const box = {
            minX: cx - w / 2,
            maxX: cx + w / 2,
            minZ: cz - d / 2,
            maxZ: cz + d / 2,
            active: true,
        };
        colliders.push(box);
        return box;
    }

    let pendingSeatCollider = null;

    function overlapsCollider(px, pz, collider, radius = 0.45) {
        return (
            px + radius > collider.minX &&
            px - radius < collider.maxX &&
            pz + radius > collider.minZ &&
            pz - radius < collider.maxZ
        );
    }

    function collidesAt(px, pz, radius = 0.45) {
        for (let i = 0; i < colliders.length; i++) {
            const c = colliders[i];
            if (!c.active || c === pendingSeatCollider) {
                continue;
            }
            if (overlapsCollider(px, pz, c, radius)) {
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

    const sittableSpots = [];
    const npcSitPositions = [];

    function toWorldOffset(cx, cz, rotY, localX, localZ) {
        return {
            x: cx + localX * Math.cos(rotY) + localZ * Math.sin(rotY),
            z: cz - localX * Math.sin(rotY) + localZ * Math.cos(rotY),
        };
    }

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

        const slots = [-0.68, 0.68].map((localX) => {
            const world = toWorldOffset(cx, cz, rotY, localX, 0.08);
            return {
                x: world.x,
                z: world.z,
                y: 1.18,
                yaw: rotY + Math.PI,
            };
        });
        const spot = { x: cx, z: cz, label: 'Sofa Lobby', slots };
        spot.collider = addCollider(cx, cz, rotY === 0 || Math.abs(rotY) === Math.PI ? 2.9 : 2.1, rotY === 0 || Math.abs(rotY) === Math.PI ? 2.1 : 2.9);
        sittableSpots.push(spot);
        grp.traverse((child) => { child.userData.sittableSpot = spot; });

        scene.add(grp);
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
        outletGroup.traverse((child) => { child.userData.chargeOutlet = true; });

        const slots = [-0.55, 0.55].map((localX) => {
            const world = toWorldOffset(cx, cz, rotY, localX, 0.08);
            const outlet = toWorldOffset(cx, cz, rotY, 1.28, -0.3);
            return {
                x: world.x,
                z: world.z,
                y: 1.15,
                yaw: rotY + Math.PI,
                outletPos: new THREE.Vector3(outlet.x, 0.45, outlet.z),
            };
        });
        const spot = { x: cx, z: cz, label: 'Bangku Koridor', slots };
        spot.collider = addCollider(cx, cz, rotY === 0 || Math.abs(rotY) === Math.PI ? 2.3 : 0.85, rotY === 0 || Math.abs(rotY) === Math.PI ? 0.85 : 2.3);
        sittableSpots.push(spot);
        grp.traverse((child) => { child.userData.sittableSpot = spot; });

        scene.add(grp);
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

    // Ceiling Chandelier Multi-Tier & Recessed Cove Lighting di Plafon Lobby
    const chandelierGroup = new THREE.Group();
    chandelierGroup.position.set(0, 5.45, 14.5);
    const medDisc = new THREE.Mesh(new THREE.CylinderGeometry(2.6, 2.8, 0.12, 32), darkWoodMat);
    medDisc.position.y = -0.04;
    chandelierGroup.add(medDisc);

    const warmGlowMat = new THREE.MeshBasicMaterial({ color: 0xffe49e });
    [
        { r: 2.35, tube: 0.065, y: -0.22 },
        { r: 1.55, tube: 0.055, y: -0.52 },
        { r: 0.82, tube: 0.045, y: -0.82 },
    ].forEach((tier, tIdx) => {
        const ring = new THREE.Mesh(new THREE.TorusGeometry(tier.r, tier.tube, 12, 48), goldMat);
        ring.rotation.x = Math.PI / 2;
        ring.position.y = tier.y;
        chandelierGroup.add(ring);

        const glowRing = new THREE.Mesh(new THREE.TorusGeometry(tier.r - 0.06, 0.025, 8, 48), warmGlowMat);
        glowRing.rotation.x = Math.PI / 2;
        glowRing.position.y = tier.y - 0.03;
        chandelierGroup.add(glowRing);

        const dropCount = 12 - tIdx * 3;
        for (let i = 0; i < dropCount; i++) {
            const ang = (i / dropCount) * Math.PI * 2;
            const drop = new THREE.Mesh(new THREE.CylinderGeometry(0.018, 0.008, 0.22, 6), warmGlowMat);
            drop.position.set(Math.cos(ang) * tier.r, tier.y - 0.13, Math.sin(ang) * tier.r);
            chandelierGroup.add(drop);
        }
    });
    const centerOrb = new THREE.Mesh(new THREE.SphereGeometry(0.22, 16, 16), warmGlowMat);
    centerOrb.position.y = -0.92;
    chandelierGroup.add(centerOrb);
    scene.add(chandelierGroup);

    // Cove Lighting Perimeter & Decorative Ceiling Beams di Plafon Lobby
    const coveLongGeo = new THREE.BoxGeometry(25.6, 0.06, 0.12);
    [8.8, 20.2].forEach((cz) => {
        const cove = new THREE.Mesh(coveLongGeo, warmGlowMat);
        cove.position.set(0, 5.44, cz);
        scene.add(cove);
    });
    const coveSideGeo = new THREE.BoxGeometry(0.12, 0.06, 11.4);
    [-12.8, 12.8].forEach((cx) => {
        const cove = new THREE.Mesh(coveSideGeo, warmGlowMat);
        cove.position.set(cx, 5.44, 14.5);
        scene.add(cove);
    });
    [11.3, 17.7].forEach((bz) => {
        const beam = new THREE.Mesh(new THREE.BoxGeometry(27.8, 0.22, 0.35), darkWoodMat);
        beam.position.set(0, 5.39, bz);
        scene.add(beam);
    });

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

    // Menu Board F&B (Popcorn & Minuman) di belakang konter
    const menuTex = createTextTexture(['MENU COMBO', 'POPCORN CARAMEL • COLA • NACHOS'], {
        width: 480, height: 180, bg: '#160d10', border: '#D4AF65', titleColor: '#FFD770', subColor: '#F5F3EF', fontSizeTitle: 28, fontSizeSub: 18,
    });
    const menuBoard = new THREE.Mesh(new THREE.BoxGeometry(3.6, 0.85, 0.1), new THREE.MeshBasicMaterial({ map: menuTex }));
    menuBoard.position.set(0, 2.45, -1.9);
    cafeGroup.add(menuBoard);

    scene.add(cafeGroup);
    addCollider(-11.6, 16.9, 1.6, 4.8);

    const merchGroup = new THREE.Group();
    merchGroup.position.set(2.3, 0, 20.2);
    const merchCounter = new THREE.Mesh(new THREE.BoxGeometry(2.2, 1.05, 1.05), darkWoodMat);
    merchCounter.position.y = 0.525;
    merchGroup.add(merchCounter);
    const merchTop = new THREE.Mesh(new THREE.BoxGeometry(2.32, 0.08, 1.16), goldMat);
    merchTop.position.y = 1.09;
    merchGroup.add(merchTop);
    const merchGlass = new THREE.Mesh(new THREE.BoxGeometry(2.12, 0.62, 0.92), glassMat);
    merchGlass.position.y = 1.44;
    merchGroup.add(merchGlass);
    const merchSignTexture = createTextTexture(['MOVIE MERCH', 'BAJU • GELANG • TOPI • GANCI'], {
        width: 440, height: 150, bg: '#160d10', border: '#D4AF65', titleColor: '#FFD770', subColor: '#F5F3EF', fontSizeTitle: 30, fontSizeSub: 18,
    });
    const merchSign = new THREE.Mesh(new THREE.BoxGeometry(2.1, 0.72, 0.14), new THREE.MeshBasicMaterial({ map: merchSignTexture }));
    merchSign.position.set(0, 2.55, 0);
    merchGroup.add(merchSign);
    [[-0.75, 'shirt'], [-0.25, 'bracelet'], [0.25, 'cap'], [0.75, 'keychain']].forEach(([x, key]) => {
        const pedestal = new THREE.Mesh(new THREE.CylinderGeometry(0.18, 0.2, 0.08, 12), goldMat);
        pedestal.position.set(x, 1.17, 0);
        merchGroup.add(pedestal);
        const item = buildMerch3DMesh(key);
        item.scale.setScalar(0.55);
        item.position.set(x, 1.42, 0);
        merchGroup.add(item);
    });
    scene.add(merchGroup);
    addCollider(2.3, 20.2, 2.4, 1.3);

    // =========================================================
    // KHUSUS AREA TEMPAT DUDUK (3 Set Sofa + Meja dekat Dinding Kaca)
    // =========================================================
    addLoungeArea(11.0, 10.6, -Math.PI / 2);
    addLoungeArea(11.0, 14.6, -Math.PI / 2);
    addLoungeArea(11.0, 18.6, -Math.PI / 2);

    // Layar LED Animasi Lebar di Dinding Kanan Lobby (x = 13.76, menghadap ke dalam Lobby)
    const ledCanvas = document.createElement('canvas');
    ledCanvas.width = 640;
    ledCanvas.height = 256;
    const ledCtx = ledCanvas.getContext('2d');
    const ledTexture = new THREE.CanvasTexture(ledCanvas);
    ledTexture.colorSpace = THREE.SRGBColorSpace;

    const ledTickerText = `★ SELAMAT DATANG DI COMS LUXURY CINEMA  •  NOW SHOWING: ${movieTitle.toUpperCase()} (${showtimeText})  •  DOLBY ATMOS SOUND  •  NIKMATI POPCORN & KOPI HANGAT DI F&B COUNTER  ★   `;
    let ledLastDraw = -1;
    function drawAnimatedLedScreen(timeSec) {
        const grad = ledCtx.createLinearGradient(0, 0, 640, 256);
        grad.addColorStop(0, '#0a0b14');
        grad.addColorStop(0.5, '#171226');
        grad.addColorStop(1, '#0c111d');
        ledCtx.fillStyle = grad;
        ledCtx.fillRect(0, 0, 640, 256);

        // Sweeping spotlight glow
        const sweepX = 320 + Math.sin(timeSec * 0.9) * 210;
        const spot = ledCtx.createRadialGradient(sweepX, 110, 10, sweepX, 110, 230);
        spot.addColorStop(0, 'rgba(212, 175, 101, 0.28)');
        spot.addColorStop(1, 'rgba(212, 175, 101, 0)');
        ledCtx.fillStyle = spot;
        ledCtx.fillRect(0, 0, 640, 256);

        // Moving filmstrip perforations (top & bottom)
        const sprocketOffset = Math.floor(timeSec * 40) % 32;
        ledCtx.fillStyle = '#D4AF65';
        for (let sx = -sprocketOffset; sx < 640; sx += 32) {
            ledCtx.fillRect(sx, 10, 16, 8);
            ledCtx.fillRect(sx, 238, 16, 8);
        }

        // Live badge
        const pulse = 0.65 + 0.35 * Math.sin(timeSec * 4);
        ledCtx.fillStyle = `rgba(220, 38, 38, ${pulse.toFixed(2)})`;
        ledCtx.fillRect(36, 36, 138, 30);
        ledCtx.fillStyle = '#FFFFFF';
        ledCtx.font = 'bold 16px sans-serif';
        ledCtx.textAlign = 'center';
        ledCtx.fillText('● NOW PLAYING', 105, 56);

        // Main Movie Title & Showtime
        ledCtx.fillStyle = '#FFD770';
        ledCtx.font = 'bold 34px sans-serif';
        ledCtx.fillText(movieTitle.toUpperCase().slice(0, 26), 320, 118);

        ledCtx.fillStyle = '#E5E7EB';
        ledCtx.font = '600 20px sans-serif';
        ledCtx.fillText(`COMS PREMIERE  •  ${showtimeText}`, 320, 152);

        // Scrolling ticker bar
        ledCtx.fillStyle = 'rgba(20, 17, 11, 0.88)';
        ledCtx.fillRect(0, 184, 640, 42);
        ledCtx.fillStyle = '#D4AF65';
        ledCtx.fillRect(0, 184, 640, 2);

        ledCtx.font = 'bold 18px sans-serif';
        ledCtx.textAlign = 'left';
        const textWidth = ledCtx.measureText(ledTickerText).width || 900;
        const scrollX = -((timeSec * 75) % textWidth);
        ledCtx.fillStyle = '#FDE68A';
        ledCtx.fillText(ledTickerText, scrollX, 211);
        ledCtx.fillText(ledTickerText, scrollX + textWidth, 211);

        ledTexture.needsUpdate = true;
    }
    drawAnimatedLedScreen(0);

    const ledWallGroup = new THREE.Group();
    ledWallGroup.position.set(13.76, 3.25, 14.5);
    ledWallGroup.rotation.y = -Math.PI / 2;
    const ledBezel = new THREE.Mesh(
        new THREE.BoxGeometry(6.4, 2.45, 0.12),
        new THREE.MeshStandardMaterial({ color: 0x111318, metalness: 0.7, roughness: 0.3 })
    );
    ledWallGroup.add(ledBezel);
    const ledTrim = new THREE.Mesh(new THREE.BoxGeometry(6.24, 2.3, 0.14), goldMat);
    ledWallGroup.add(ledTrim);
    const ledPanel = new THREE.Mesh(new THREE.PlaneGeometry(6.08, 2.16), new THREE.MeshBasicMaterial({ map: ledTexture }));
    ledPanel.position.z = 0.08;
    ledWallGroup.add(ledPanel);
    scene.add(ledWallGroup);

    // Now Showing Movie Poster Lightboxes on Lobby Front Wall (beside corridor gate)
    const posterPool = nowShowingMovies.length
        ? nowShowingMovies
        : [{ title: movieTitle, genre: 'Now Showing', age_rating: '13+' }];
    const lobbyPosterBoards = [];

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
        const lobbyEntry = { board: pBoard, movie: mv, hasPoster: false };
        lobbyPosterBoards.push(lobbyEntry);

        if (mv.poster_url) {
            loadCorsImage(mv.poster_url).then((img) => {
                if (img) {
                    applyPosterToBoard(pBoard, img);
                    lobbyEntry.hasPoster = true;
                }
            });
        }

        const pGlass = new THREE.Mesh(new THREE.BoxGeometry(1.4, 2.15, 0.04), glassMat);
        pGlass.position.set(px, 2.75, 8.48);
        scene.add(pGlass);
    });

    // =========================================================
    // FURNITUR TAMBAHAN LOBBY (Kiosk Mandiri, Antrean Beludru, Standee, Tempat Sampah, TV Jadwal)
    // =========================================================
    // 1. Self-Service Ticket Kiosk (M-Tix) di depan kiri dekat Loket
    [-12.5, -10.8].forEach((kx) => {
        const kiosk = new THREE.Group();
        kiosk.position.set(kx, 0, 8.9);

        const kBody = new THREE.Mesh(new THREE.BoxGeometry(0.65, 1.55, 0.45), new THREE.MeshStandardMaterial({ color: 0x18181f, roughness: 0.35, metalness: 0.4 }));
        kBody.position.set(0, 0.775, 0);
        kiosk.add(kBody);

        const kTrim = new THREE.Mesh(new THREE.BoxGeometry(0.7, 0.08, 0.48), goldMat);
        kTrim.position.set(0, 1.56, 0);
        kiosk.add(kTrim);

        const kScreenTex = createTextTexture(['CETAK TIKET', 'SELF-SERVICE'], {
            width: 240, height: 180, bg: '#0b1220', border: '#D4AF65', titleColor: '#FFD770', subColor: '#3FAF83', fontSizeTitle: 28, fontSizeSub: 20,
        });
        const kScreen = new THREE.Mesh(new THREE.PlaneGeometry(0.5, 0.4), new THREE.MeshBasicMaterial({ map: kScreenTex }));
        kScreen.position.set(0, 1.2, 0.235);
        kiosk.add(kScreen);

        scene.add(kiosk);
        addCollider(kx, 8.9, 0.75, 0.6);
    });

    // 2. Tiang Antrean Beludru (Velvet Stanchions) di depan Loket Tiket
    const stanchionZ = [9.5, 11.4, 13.3];
    stanchionZ.forEach((sz, idx) => {
        const poleBase = new THREE.Mesh(new THREE.CylinderGeometry(0.16, 0.18, 0.06, 16), goldMat);
        poleBase.position.set(-9.5, 0.03, sz);
        scene.add(poleBase);

        const pole = new THREE.Mesh(new THREE.CylinderGeometry(0.03, 0.03, 0.92, 12), goldMat);
        pole.position.set(-9.5, 0.48, sz);
        scene.add(pole);

        const knob = new THREE.Mesh(new THREE.SphereGeometry(0.055, 12, 12), goldMat);
        knob.position.set(-9.5, 0.96, sz);
        scene.add(knob);

        if (idx < stanchionZ.length - 1) {
            const rope = new THREE.Mesh(
                new THREE.CylinderGeometry(0.025, 0.025, 1.9, 8),
                loungeVelvetMat
            );
            rope.rotation.x = Math.PI / 2;
            rope.position.set(-9.5, 0.78, (sz + stanchionZ[idx + 1]) / 2);
            scene.add(rope);
        }
    });
    addCollider(-9.5, 11.4, 0.35, 4.0);

    // 3. Digital TV Jadwal Tayang dipindah ke sisi kanan bagian Loket Tiket (z = 8.35, x = -7.2)
    const tvTex = createTextTexture(['JADWAL TAYANG', `${movieTitle.toUpperCase()} • ${showtimeText}`], {
        width: 512, height: 220, bg: '#0b101b', border: '#D4AF65', titleColor: '#FFD770', subColor: '#F5F3EF', fontSizeTitle: 32, fontSizeSub: 20,
    });
    const tvFrame = new THREE.Mesh(new THREE.BoxGeometry(2.3, 1.2, 0.12), new THREE.MeshStandardMaterial({ color: 0x111116, metalness: 0.6 }));
    tvFrame.position.set(-7.2, 2.85, 8.32);
    scene.add(tvFrame);
    const tvScreen = new THREE.Mesh(new THREE.PlaneGeometry(2.15, 1.05), new THREE.MeshBasicMaterial({ map: tvTex }));
    tvScreen.position.set(-7.2, 2.85, 8.39);
    scene.add(tvScreen);

    // 3b. Karpet Mewah di bawah Area Tempat Duduk Lounge (kanan Lobby)
    const loungeRug = new THREE.Mesh(
        new THREE.PlaneGeometry(5.2, 11.5),
        new THREE.MeshStandardMaterial({ color: 0x2b141c, roughness: 0.92 })
    );
    loungeRug.rotation.x = -Math.PI / 2;
    loungeRug.position.set(10.6, 0.012, 14.6);
    scene.add(loungeRug);

    // 3c. Galeri Trailer & Poster "Coming Soon" + Bangku Ottoman (menggantikan area belakang-kanan Lobby)
    const galleryTex = createTextTexture(['COMING SOON TRAILERS', 'PREMIERE AT COMS LUXURY CINEMA'], {
        width: 640, height: 220, bg: '#121018', border: '#D4AF65', titleColor: '#FFD770', subColor: '#F5F3EF', fontSizeTitle: 32, fontSizeSub: 20,
    });
    const galleryFrame = new THREE.Mesh(new THREE.BoxGeometry(4.4, 1.8, 0.14), goldMat);
    galleryFrame.position.set(5.6, 2.65, 20.68);
    scene.add(galleryFrame);
    const galleryScreen = new THREE.Mesh(new THREE.PlaneGeometry(4.15, 1.58), new THREE.MeshBasicMaterial({ map: galleryTex }));
    galleryScreen.rotation.y = Math.PI;
    galleryScreen.position.set(5.6, 2.65, 20.6);
    scene.add(galleryScreen);

    // Bangku Ottoman beludru di depan galeri trailer
    const ottomanBase = new THREE.Mesh(new THREE.BoxGeometry(2.6, 0.34, 0.85), darkWoodMat);
    ottomanBase.position.set(5.6, 0.17, 19.4);
    scene.add(ottomanBase);
    const ottomanPad = new THREE.Mesh(new THREE.BoxGeometry(2.54, 0.16, 0.8), loungeVelvetMat);
    ottomanPad.position.set(5.6, 0.42, 19.4);
    scene.add(ottomanPad);

    const ottomanSpot = {
        x: 5.6,
        z: 19.4,
        label: 'Sofa dekat Movie Merch',
        slots: [5.05, 6.15].map((x) => ({
            x,
            y: 1.12,
            z: 19.4,
            yaw: Math.PI,
        })),
    };
    ottomanSpot.collider = addCollider(5.6, 19.4, 2.7, 0.95);
    sittableSpots.push(ottomanSpot);
    ottomanBase.userData.sittableSpot = ottomanSpot;
    ottomanPad.userData.sittableSpot = ottomanSpot;

    // 3e. XXI Cafe / Coffee & Pastry Showcase di sebelah Konter F&B
    const pastryCase = new THREE.Group();
    pastryCase.position.set(-11.6, 0, 20.0);
    pastryCase.rotation.y = Math.PI / 2;
    const pBase = new THREE.Mesh(new THREE.BoxGeometry(1.3, 0.9, 0.85), darkWoodMat);
    pBase.position.set(0, 0.45, 0);
    pastryCase.add(pBase);
    const pCaseGlass = new THREE.Mesh(new THREE.BoxGeometry(1.24, 0.72, 0.78), glassMat);
    pCaseGlass.position.set(0, 1.26, 0);
    pastryCase.add(pCaseGlass);
    [-0.3, 0, 0.3].forEach((px) => {
        const pastry = new THREE.Mesh(new THREE.SphereGeometry(0.09, 10, 10), new THREE.MeshStandardMaterial({ color: 0xd97706, roughness: 0.7 }));
        pastry.scale.set(1.2, 0.7, 1.0);
        pastry.position.set(px, 1.05, 0);
        pastryCase.add(pastry);
    });
    const espresso = new THREE.Mesh(new THREE.BoxGeometry(0.45, 0.42, 0.38), new THREE.MeshStandardMaterial({ color: 0x374151, metalness: 0.8, roughness: 0.25 }));
    espresso.position.set(0.35, 1.82, -0.1);
    pastryCase.add(espresso);
    scene.add(pastryCase);
    addCollider(-11.6, 20.0, 0.95, 1.4);

    // 4. Standee Promo Film di area tengah-kanan Lobby
    const standeeTex = createTextTexture(['COMS XXI', movieTitle.toUpperCase()], {
        width: 320, height: 520, bg: '#18120c', border: '#D4AF65', titleColor: '#FFD770', subColor: '#FFFFFF', fontSizeTitle: 30, fontSizeSub: 24,
    });
    const standee = new THREE.Group();
    standee.position.set(4.5, 0, 14.6);
    standee.rotation.y = -Math.PI * 0.2;
    const stBase = new THREE.Mesh(new THREE.BoxGeometry(0.95, 0.08, 0.45), goldMat);
    stBase.position.set(0, 0.04, 0);
    standee.add(stBase);
    const stBoard = new THREE.Mesh(new THREE.BoxGeometry(0.85, 1.95, 0.08), new THREE.MeshBasicMaterial({ map: standeeTex }));
    stBoard.position.set(0, 1.05, 0);
    standee.add(stBoard);
    scene.add(standee);
    addCollider(4.5, 14.6, 1.0, 0.6);

    // 5. Tempat Sampah Stainless-Gold di Lobby
    [[-11.4, 19.8], [2.9, 8.65]].forEach(([bx, bz]) => {
        const bin = new THREE.Mesh(
            new THREE.CylinderGeometry(0.22, 0.2, 0.68, 16),
            new THREE.MeshStandardMaterial({ color: 0x2a2a30, metalness: 0.7, roughness: 0.3 })
        );
        bin.position.set(bx, 0.34, bz);
        scene.add(bin);
        const binRim = new THREE.Mesh(new THREE.TorusGeometry(0.21, 0.025, 8, 20), goldMat);
        binRim.rotation.x = Math.PI / 2;
        binRim.position.set(bx, 0.68, bz);
        scene.add(binRim);
        addCollider(bx, bz, 0.5, 0.5);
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
    const studioHallLen = isTargetVip ? 4.8 : 3.8; // Semua studio punya lorong masuk setelah pintu!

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

    // Kursi tunggu tambahan di ujung koridor mengapit pintu masuk toilet
    addCorridorBench(-4.1, -15.3, 0);
    addCorridorBench(4.1, -15.3, 0);

    // Tanaman hias di Lobby & sepanjang koridor
    addPottedPlant(-6.6, 19.9);
    addPottedPlant(0.8, 19.9);
    addPottedPlant(12.6, 8.9);
    addPottedPlant(-2.6, 7.1);
    addPottedPlant(2.6, 7.1);
    addPottedPlant(-5.6, -10.2);
    addPottedPlant(5.6, -10.2);
    addPottedPlant(-2.1, -15.3);
    addPottedPlant(2.1, -15.3);

    // Poster Film Lightbox Bercahaya di Tembok Koridor (kiri & kanan sepanjang lorong)
    const corridorPosterZs = [0.5, -6.5, -13.2];
    const lightboxGlowMat = new THREE.MeshBasicMaterial({ color: 0xffdf8e });
    const corridorPosterBoards = [];
    corridorPosterZs.forEach((cz, rowIdx) => {
        [-1, 1].forEach((side, sideIdx) => {
            const mv = posterPool[(rowIdx * 2 + sideIdx) % posterPool.length];
            const isLeft = side < 0;
            const cx = isLeft ? -6.26 : 6.26;
            const faceOffset = isLeft ? 0.02 : -0.02;

            const pTex = createTextTexture([mv.title.toUpperCase(), `${mv.genre || 'Now Showing'} • ${mv.age_rating || 'SU'}`], {
                width: 340, height: 480, bg: '#13131c', border: '#D4AF65', titleColor: '#FFD770', subColor: '#F5F3EF', fontSizeTitle: 24, fontSizeSub: 17,
            });
            const pFrame = new THREE.Mesh(new THREE.BoxGeometry(0.08, 1.92, 1.32), goldMat);
            pFrame.position.set(cx, 2.45, cz);
            scene.add(pFrame);

            const pBoard = new THREE.Mesh(new THREE.BoxGeometry(0.11, 1.76, 1.16), new THREE.MeshBasicMaterial({ map: pTex }));
            pBoard.position.set(cx + faceOffset, 2.45, cz);
            scene.add(pBoard);

            const entry = { board: pBoard, movie: mv, hasPoster: false };
            corridorPosterBoards.push(entry);

            if (mv.poster_url) {
                loadCorsImage(mv.poster_url).then((img) => {
                    if (img) {
                        applyPosterToBoard(pBoard, img);
                        entry.hasPoster = true;
                    }
                });
            }

            // Lampu LED strip atas & bawah pada bingkai lightbox
            [3.38, 1.52].forEach((ly) => {
                const strip = new THREE.Mesh(new THREE.BoxGeometry(0.12, 0.04, 1.2), lightboxGlowMat);
                strip.position.set(cx + faceOffset * 1.4, ly, cz);
                scene.add(strip);
            });

            const pGlass = new THREE.Mesh(new THREE.BoxGeometry(0.02, 1.8, 1.2), glassMat);
            pGlass.position.set(cx + faceOffset * 3.2, 2.45, cz);
            scene.add(pGlass);
        });
    });

    // =========================================================
    // TOILET / RESTROOM: MASUK LORONG LALU PECAH KANAN (WANITA) & KIRI (PRIA)
    // Pintu bisa dibuka (Klik pintu / Tekan E) & ada ruangan toilet lengkap di dalamnya!
    // =========================================================
    const interactiveDoors = [];
    const handDryers = [];

    const toiletSignTex = createTextTexture(['TOILET / RESTROOM', '← PRIA   |   WANITA → (KLIK / TEKAN E)'], {
        width: 560, height: 140, bg: '#0c2329', border: '#38bdf8', titleColor: '#7dd3fc', subColor: '#F5F3EF', fontSizeTitle: 28, fontSizeSub: 17,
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

    // Dinding kiri & kanan lorong toilet berlubang di z = -18.4 (lebar 1.45m)
    [-1, 1].forEach((tSide) => {
        const wx = tSide * 1.55;
        addWall(0.3, 3.6, 1.55, wx, 1.8, -16.9, lobbyWallMat, true);  // z: -16.12..-17.68
        addWall(0.3, 3.6, 1.85, wx, 1.8, -20.05, lobbyWallMat, true); // z: -19.12..-20.97
        addWall(0.3, 0.75, 1.45, wx, 3.225, -18.4, lobbyWallMat, false); // Lintel atas pintu

        // Dinding penyambung belakang: menutup celah z=-20.97..-22.45 antara ujung lorong
        // dan dinding belakang ruangan, agar toilet PRIA & WANITA tidak nyambung di bagian belakang
        addWall(0.3, 3.6, 1.48, wx, 1.8, -21.71, lobbyWallMat, true);
    });
    addWall(3.4, 3.6, 0.3, 0, 1.8, -20.9, lobbyWallMat, true); // Dinding ujung lorong (Wastafel)

    // Meja Wastafel & Cermin di dinding ujung lorong toilet
    const vanity = new THREE.Mesh(new THREE.BoxGeometry(2.2, 0.85, 0.55), darkWoodMat);
    vanity.position.set(0, 0.425, -20.45);
    scene.add(vanity);
    const vanityTop = new THREE.Mesh(new THREE.BoxGeometry(2.26, 0.06, 0.6), new THREE.MeshStandardMaterial({ color: 0xe5e0d8, roughness: 0.2 }));
    vanityTop.position.set(0, 0.88, -20.45);
    scene.add(vanityTop);
    const mirror = new THREE.Mesh(new THREE.BoxGeometry(1.9, 1.15, 0.04), new THREE.MeshStandardMaterial({ color: 0xdbeafe, metalness: 0.9, roughness: 0.08 }));
    mirror.position.set(0, 1.75, -20.72);
    scene.add(mirror);
    addCollider(0, -20.45, 2.3, 0.65);

    const toiletLight = new THREE.PointLight(0xbae6fd, 2.4, 12, 1.3);
    toiletLight.position.set(0, 3.2, -18.3);
    scene.add(toiletLight);

    // Material untuk interior kamar mandi / toilet
    const tileFloorMat = new THREE.MeshStandardMaterial({ color: 0x2a2f38, roughness: 0.35, metalness: 0.1 });
    const tileWallMat = new THREE.MeshStandardMaterial({ color: 0x323844, roughness: 0.55 });
    const porcelainMat = new THREE.MeshStandardMaterial({ color: 0xf1f5f9, roughness: 0.2, metalness: 0.05 });
    const cubicleMat = new THREE.MeshStandardMaterial({ color: 0x1e242d, roughness: 0.6 });

    function addToiletBowl(tx, tz, rotY) {
        const bowl = new THREE.Group();
        bowl.position.set(tx, 0, tz);
        bowl.rotation.y = rotY;

        const ped = new THREE.Mesh(new THREE.CylinderGeometry(0.16, 0.13, 0.38, 12), porcelainMat);
        ped.position.set(0, 0.19, 0);
        bowl.add(ped);

        const seat = new THREE.Mesh(new THREE.CylinderGeometry(0.21, 0.18, 0.08, 14), porcelainMat);
        seat.position.set(0, 0.4, 0.03);
        bowl.add(seat);

        const tank = new THREE.Mesh(new THREE.BoxGeometry(0.38, 0.42, 0.18), porcelainMat);
        tank.position.set(0, 0.58, -0.18);
        bowl.add(tank);

        const flush = new THREE.Mesh(new THREE.CylinderGeometry(0.025, 0.025, 0.03, 8), goldMat);
        flush.position.set(0, 0.8, -0.18);
        bowl.add(flush);

        scene.add(bowl);
        addCollider(tx, tz, 0.55, 0.65);
    }

    function addHandDryer(x, y, z, rotY = 0) {
        const dryer = new THREE.Group();
        dryer.position.set(x, y, z);
        dryer.rotation.y = rotY;
        const body = new THREE.Mesh(
            new THREE.BoxGeometry(0.32, 0.42, 0.18),
            new THREE.MeshStandardMaterial({ color: 0xe2e8f0, metalness: 0.5, roughness: 0.25 })
        );
        dryer.add(body);
        const nozzle = new THREE.Mesh(
            new THREE.CylinderGeometry(0.04, 0.055, 0.07, 10),
            new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.4 })
        );
        nozzle.position.set(0, -0.23, 0.02);
        dryer.add(nozzle);
        const indicator = new THREE.Mesh(
            new THREE.SphereGeometry(0.015, 8, 8),
            new THREE.MeshBasicMaterial({ color: 0x38bdf8 })
        );
        indicator.position.set(0, 0.1, 0.095);
        dryer.add(indicator);
        dryer.traverse((child) => { child.userData.isHandDryer = true; });
        handDryers.push({ x, z, mesh: dryer });
        scene.add(dryer);
    }

    function addToiletPaper(x, y, z) {
        const holder = new THREE.Group();
        holder.position.set(x, y, z);
        holder.add(new THREE.Mesh(new THREE.BoxGeometry(0.16, 0.16, 0.06), goldMat));
        const roll = new THREE.Mesh(
            new THREE.CylinderGeometry(0.06, 0.06, 0.11, 14),
            new THREE.MeshStandardMaterial({ color: 0xf8fafc, roughness: 0.9 })
        );
        roll.rotation.z = Math.PI / 2;
        roll.position.set(0, -0.02, 0.055);
        holder.add(roll);
        scene.add(holder);
    }

    // Pintu + Ruangan Toilet PRIA (Kiri) & WANITA (Kanan)
    [-1, 1].forEach((tSide) => {
        const isMen = tSide < 0;
        const dx = tSide * 1.55;
        const dz = -18.4;

    // Kusen pintu berlubang (tiang kiri, tiang kanan, palang atas — tidak menutupi bukaan)
        const jambL = new THREE.Mesh(new THREE.BoxGeometry(0.34, 2.8, 0.1), goldMat);
        jambL.position.set(dx, 1.4, dz + 0.72);
        scene.add(jambL);

        const jambR = jambL.clone();
        jambR.position.z = dz - 0.72;
        scene.add(jambR);

        const jambTop = new THREE.Mesh(new THREE.BoxGeometry(0.34, 0.12, 1.54), goldMat);
        jambTop.position.set(dx, 2.8, dz);
        scene.add(jambTop);

        // Pivot pintu bisa dibuka 82 derajat ke dalam ruangan toilet
        const doorPivot = new THREE.Group();
        doorPivot.position.set(dx, 0, dz + 0.68);

        const dLeaf = createDetailedDoorLeaf(1.36, 2.75, isMen ? 0x1e293b : 0x3b1e2e, 1);
        dLeaf.position.set(0, 1.375, -0.68);
        dLeaf.userData.isToiletDoor = true;
        doorPivot.add(dLeaf);
        scene.add(doorPivot);

        const doorCollider = addCollider(dx, dz, 0.35, 1.45);
        const doorObj = {
            pivot: doorPivot,
            mesh: dLeaf,
            collider: doorCollider,
            isOpen: false,
            openAngle: tSide > 0 ? -Math.PI * 0.45 : Math.PI * 0.45,
            x: dx,
            z: dz,
            label: isMen ? 'Toilet Pria' : 'Toilet Wanita',
        };
        dLeaf.traverse((child) => { child.userData.toiletDoorObj = doorObj; });
        interactiveDoors.push(doorObj);

        const lblTex = createTextTexture([isMen ? '← PRIA / MEN' : 'WANITA / WOMEN →'], {
            width: 280, height: 85, bg: '#0f172a', border: isMen ? '#38bdf8' : '#f472b6', titleColor: isMen ? '#7dd3fc' : '#f9a8d4', fontSizeTitle: 26,
        });
        const lbl = new THREE.Mesh(new THREE.BoxGeometry(0.08, 0.34, 1.25), new THREE.MeshBasicMaterial({ map: lblTex }));
        lbl.position.set(dx - tSide * 0.16, 3.1, dz);
        if (tSide > 0) lbl.rotation.y = Math.PI;
        scene.add(lbl);

        // Bangun Ruangan Dalam Toilet yang diperbesar
        const roomW = 6.2;
        const roomD = 6.2;
        const roomCenterX = tSide * (1.55 + roomW / 2);
        const roomFarX = tSide * (1.55 + roomW);
        const roomCenterZ = -19.35;

        const rFloor = new THREE.Mesh(new THREE.PlaneGeometry(roomW, roomD), tileFloorMat);
        rFloor.rotation.x = -Math.PI / 2;
        rFloor.position.set(roomCenterX, 0.008, roomCenterZ);
        scene.add(rFloor);

        const rCeil = new THREE.Mesh(new THREE.PlaneGeometry(roomW, roomD), lobbyCeilingMat);
        rCeil.rotation.x = Math.PI / 2;
        rCeil.position.set(roomCenterX, 3.6, roomCenterZ);
        scene.add(rCeil);

        addWall(roomW, 3.6, 0.25, roomCenterX, 1.8, -16.25, tileWallMat, true); // Front wall
        addWall(roomW, 3.6, 0.25, roomCenterX, 1.8, -22.45, tileWallMat, true); // Back wall
        addWall(0.25, 3.6, roomD, roomFarX, 1.8, roomCenterZ, tileWallMat, true); // Outer wall

        const rLight = new THREE.PointLight(0xe0f2fe, 3.2, 16, 1.15);
        rLight.position.set(roomCenterX, 3.2, roomCenterZ);
        scene.add(rLight);

        // Dua bilik kloset dilengkapi tisu toilet.
        [-20.6, -18.2].forEach((cz) => {
            const bowlX = roomFarX - tSide * 0.85;
            addToiletBowl(bowlX, cz, tSide > 0 ? -Math.PI / 2 : Math.PI / 2);
            addToiletPaper(bowlX - tSide * 0.22, 0.72, cz + 0.78);

            // Sekat partisi bilik
            const part = new THREE.Mesh(new THREE.BoxGeometry(1.75, 2.2, 0.08), cubicleMat);
            part.position.set(roomFarX - tSide * 0.95, 1.1, cz + 1.05);
            scene.add(part);

            const cubDoor = new THREE.Mesh(new THREE.BoxGeometry(0.08, 2.1, 0.95), cubicleMat);
            cubDoor.position.set(roomFarX - tSide * 1.82, 1.05, cz - 0.15);
            scene.add(cubDoor);
            addCollider(roomFarX - tSide * 1.82, cz, 0.2, 1.3);
        });

        // Toilet pria memiliki urinoir berdiri; toilet wanita memiliki meja rias.
        if (isMen) {
            [-2.45, -3.55, -4.65].forEach((ux) => {
                const urinal = new THREE.Group();
                urinal.position.set(ux, 0.95, -16.52);
                const bowl = new THREE.Mesh(new THREE.BoxGeometry(0.38, 0.65, 0.28), porcelainMat);
                urinal.add(bowl);
                const innerBowl = new THREE.Mesh(new THREE.BoxGeometry(0.22, 0.25, 0.08), cubicleMat);
                innerBowl.position.set(0, -0.04, -0.12);
                urinal.add(innerBowl);
                const pipe = new THREE.Mesh(new THREE.CylinderGeometry(0.025, 0.025, 0.28, 8), goldMat);
                pipe.position.set(0, 0.48, 0.06);
                urinal.add(pipe);
                scene.add(urinal);
                addCollider(ux, -16.52, 0.48, 0.38);
            });
        } else {
            const mBench = new THREE.Mesh(new THREE.BoxGeometry(1.8, 0.75, 0.45), darkWoodMat);
            mBench.position.set(3.8, 0.375, -16.62);
            scene.add(mBench);
            const mMirror = new THREE.Mesh(new THREE.BoxGeometry(1.6, 1.1, 0.04), new THREE.MeshStandardMaterial({ color: 0xfce7f3, metalness: 0.9, roughness: 0.08 }));
            mMirror.position.set(3.8, 1.6, -16.38);
            scene.add(mMirror);
            addCollider(3.8, -16.62, 1.9, 0.55);
        }

        // Wastafel, cermin, dan mesin pengering tangan di dinding belakang.
        const sinkX = roomCenterX - tSide * 0.4;
        const inSink = new THREE.Mesh(new THREE.BoxGeometry(1.5, 0.8, 0.5), porcelainMat);
        inSink.position.set(sinkX, 0.4, -22.02);
        scene.add(inSink);
        const sinkMirror = new THREE.Mesh(
            new THREE.BoxGeometry(1.45, 1.1, 0.04),
            new THREE.MeshStandardMaterial({ color: 0xdbeafe, metalness: 0.9, roughness: 0.08 })
        );
        sinkMirror.position.set(sinkX, 1.65, -22.25);
        scene.add(sinkMirror);
        addCollider(sinkX, -22.02, 1.6, 0.6);
        addHandDryer(roomCenterX + tSide * 1.3, 1.3, -21.85, tSide > 0 ? -Math.PI / 2 : Math.PI / 2);
    });

    // Render Semua Pintu Studio di KIRI & KANAN Koridor (semua studio punya lorong masuk setelah pintu)
    let targetStudioDoorObj = null;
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

        let studioEntryDoorObj = null;

        if (isTarget) {
            // Bangun Lorong Masuk Studio (pintu -> lorong -> auditorium) untuk semua jenis studio
            const hallCenterX = side * (6.5 + studioHallLen / 2);
            const hallEndX = side * (6.5 + studioHallLen);

            const hallFloor = new THREE.Mesh(
                new THREE.PlaneGeometry(studioHallLen + 0.4, doorW + 0.4),
                new THREE.MeshStandardMaterial({ color: isVip ? 0x3b1320 : 0x2b151c, roughness: 0.82 })
            );
            hallFloor.rotation.x = -Math.PI / 2;
            hallFloor.position.set(hallCenterX, 0.012, zPos);
            scene.add(hallFloor);

            const hallCeil = new THREE.Mesh(new THREE.PlaneGeometry(studioHallLen + 0.4, doorW + 0.4), lobbyCeilingMat);
            hallCeil.rotation.x = Math.PI / 2;
            hallCeil.position.set(hallCenterX, 3.6, zPos);
            scene.add(hallCeil);

            // Dinding kiri & kanan lorong masuk studio
            addWall(studioHallLen, 3.6, 0.3, hallCenterX, 1.8, zPos + doorHalfW + 0.15, lobbyWallMat, true);
            addWall(studioHallLen, 3.6, 0.3, hallCenterX, 1.8, zPos - doorHalfW - 0.15, lobbyWallMat, true);

            // Lampu hangat di dalam lorong masuk studio
            const hallLight = new THREE.PointLight(isVip ? 0xffdf96 : 0xffd28a, 2.2, 10, 1.4);
            hallLight.position.set(hallCenterX, 3.2, zPos);
            scene.add(hallLight);

            // Pintu masuk interaktif di mulut koridor (masuk pintu dulu, lalu lorong, lalu auditorium)
            const studioDoorPivot = new THREE.Group();
            studioDoorPivot.position.set(side * 6.52, 0, zPos + doorHalfW - 0.06);
            const studioDoorLeaf = createDetailedDoorLeaf(doorW - 0.12, doorH - 0.05, isVip ? 0x4a2515 : 0x3b2317, 1);
            studioDoorLeaf.position.set(0, (doorH - 0.05) / 2, -(doorW - 0.12) / 2);
            studioDoorPivot.add(studioDoorLeaf);
            scene.add(studioDoorPivot);

            const studioDoorCollider = addCollider(side * 6.52, zPos, 0.35, doorW);
            studioEntryDoorObj = {
                pivot: studioDoorPivot,
                collider: studioDoorCollider,
                isOpen: false,
                openAngle: side > 0 ? -Math.PI * 0.44 : Math.PI * 0.44,
                x: side * 6.52,
                z: zPos,
                label: `Pintu ${st.name}`,
            };
            studioDoorPivot.traverse((ch) => { ch.userData.toiletDoorObj = studioEntryDoorObj; });
            interactiveDoors.push(studioEntryDoorObj);
            targetStudioDoorObj = studioEntryDoorObj;

            // Kusen pembatas di ujung lorong sebelum masuk ruang studio auditorium
            const ePostL = postL.clone();
            ePostL.position.x = hallEndX;
            scene.add(ePostL);
            const ePostR = postR.clone();
            ePostR.position.x = hallEndX;
            scene.add(ePostR);
            const eLintel = lintel.clone();
            eLintel.position.x = hallEndX;
            scene.add(eLintel);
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

    const audEntryX = targetSide * (6.5 + studioHallLen);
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

    // Giant Cinema Screen + TMDB Live Fetch & Animated Trailer Slideshow
    const screenW = Math.min(audWidth - 3.2, 15.5);
    const screenH = 6.2;
    const screenCanvas = document.createElement('canvas');
    screenCanvas.width = 1280;
    screenCanvas.height = 540;
    const screenCtx = screenCanvas.getContext('2d');
    const screenTex = new THREE.CanvasTexture(screenCanvas);
    screenTex.colorSpace = THREE.SRGBColorSpace;

    const cinemaScreen = new THREE.Mesh(
        new THREE.PlaneGeometry(screenW, screenH),
        new THREE.MeshBasicMaterial({ map: screenTex })
    );
    cinemaScreen.position.set(audCenterX, 5.3, audFrontZ - 0.35);
    cinemaScreen.rotation.y = Math.PI;
    scene.add(cinemaScreen);

    const tmdbScreenState = {
        status: 'loading', // 'loading' | 'ready' | 'fallback'
        slides: [], // { image, title, year, rating, overview, trailerKey }
        primaryTrailerKey: null,
        primaryTitle: movieTitle,
        lastDraw: -1,
        isTrailerPlaying: false,
        cssObj: null,
        iframeEl: null,
        lastCamKey: '',
    };

    function stopScreenTrailer() {
        tmdbScreenState.isTrailerPlaying = false;
        tmdbScreenState.lastCamKey = '';
        if (tmdbScreenState.iframeEl) {
            tmdbScreenState.iframeEl.src = 'about:blank';
        }
        if (tmdbScreenState.cssObj) {
            cssScene.remove(tmdbScreenState.cssObj);
            tmdbScreenState.cssObj = null;
            tmdbScreenState.iframeEl = null;
        }
        cssRenderer.domElement.style.visibility = 'hidden';
        cssRenderer.domElement.style.opacity = '0';
        auditoriumLight.intensity = 2.6;
        window.dispatchEvent(new CustomEvent('coms-3d-trailer-focus', { detail: { playing: false } }));
    }

    function startScreenTrailer(trailerKey) {
        const key = trailerKey || tmdbScreenState.primaryTrailerKey;
        if (!key) return;
        stopScreenTrailer();
        standUpFromSeat();

        // Fokuskan kamera 3D ke layar bioskop & kunci kontrol gerak selama menonton
        tourActive = false;
        tourWaypoints = [];
        Object.keys(keys).forEach((k) => { keys[k] = false; });
        analogX = 0;
        analogY = 0;

        if (mySeatFocus) {
            isSeated = true;
            tweenTarget = {
                x: mySeatFocus.x,
                y: mySeatFocus.y,
                z: mySeatFocus.z,
                yaw: Math.PI,
                pitch: 0.04,
                isSeated: true,
                speed: 0.14,
                label: `Menonton di Layar — ${movieTitle}`,
            };
        } else {
            isSeated = false;
            tweenTarget = {
                x: audCenterX,
                y: 2.2,
                z: audFrontZ - 11.5,
                yaw: Math.PI,
                pitch: 0.04,
                speed: 0.14,
                label: `Menonton di Layar — ${movieTitle}`,
            };
        }
        syncChargeStateUi();
        onZoneChange(tweenTarget.label);

        const wrapper = document.createElement('div');
        wrapper.style.width = '640px';
        wrapper.style.height = '270px';
        wrapper.style.backgroundColor = '#000';
        wrapper.style.overflow = 'hidden';
        wrapper.style.pointerEvents = 'none';

        const iframe = document.createElement('iframe');
        iframe.style.width = '100%';
        iframe.style.height = '100%';
        iframe.style.border = '0';
        iframe.style.pointerEvents = 'none';
        iframe.referrerPolicy = 'strict-origin-when-cross-origin';
        iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen';
        iframe.allowFullscreen = true;
        const originParam = encodeURIComponent(window.location.origin);
        iframe.src = `https://www.youtube.com/embed/${encodeURIComponent(key)}?autoplay=1&rel=0&playsinline=1&modestbranding=1&enablejsapi=1&origin=${originParam}`;
        wrapper.appendChild(iframe);

        const cssObj = new CSS3DObject(wrapper);
        cssObj.position.set(audCenterX, 5.3, audFrontZ - 0.34);
        cssObj.rotation.y = Math.PI;
        cssObj.scale.set(screenW / 640, screenH / 270, 1);
        cssScene.add(cssObj);

        tmdbScreenState.cssObj = cssObj;
        tmdbScreenState.iframeEl = iframe;
        tmdbScreenState.isTrailerPlaying = true;
        tmdbScreenState.lastCamKey = '';
        auditoriumLight.intensity = 0.9;
        window.dispatchEvent(new CustomEvent('coms-3d-trailer-start'));
        window.dispatchEvent(new CustomEvent('coms-3d-trailer-focus', { detail: { playing: true } }));
    }

    function toggleScreenTrailer(moveToStudio = false) {
        if (tmdbScreenState.isTrailerPlaying) {
            stopScreenTrailer();
            return false;
        }
        if (!tmdbScreenState.primaryTrailerKey) return false;
        if (moveToStudio) {
            const inAud = camera.position.x >= audStartX && camera.position.x <= audStartX + audWidth && camera.position.z <= audFrontZ + 1;
            if (!inAud) goTo('auditorium');
        }
        startScreenTrailer(tmdbScreenState.primaryTrailerKey);
        return true;
    }

    function drawCinemaScreen(timeSec) {
        const W = screenCanvas.width;
        const H = screenCanvas.height;
        screenCtx.fillStyle = '#070b14';
        screenCtx.fillRect(0, 0, W, H);

        const readySlides = tmdbScreenState.slides.filter((s) => s.image);
        let activeSlide = null;

        if (readySlides.length > 0) {
            const slideDuration = 6.5;
            const fadeDuration = 0.85;
            const totalIdx = Math.floor(timeSec / slideDuration);
            const curIdx = totalIdx % readySlides.length;
            const nextIdx = (curIdx + 1) % readySlides.length;
            const localT = timeSec % slideDuration;
            const progress = localT / slideDuration;

            activeSlide = readySlides[curIdx];
            const zoom = 1.0 + progress * 0.07;
            const panX = Math.sin(curIdx * 1.7 + progress * Math.PI) * 0.6;
            const panY = Math.cos(curIdx * 1.3 + progress * Math.PI) * 0.35;

            drawCoverImage(screenCtx, activeSlide.image, W, H, zoom, panX, panY, 1);

            if (readySlides.length > 1 && localT > slideDuration - fadeDuration) {
                const fadeAlpha = (localT - (slideDuration - fadeDuration)) / fadeDuration;
                drawCoverImage(screenCtx, readySlides[nextIdx].image, W, H, 1.0, 0, 0, Math.min(1, Math.max(0, fadeAlpha)));
            }
        } else {
            // Sleek Cinema Fallback / Loading Frame
            const bgGrad = screenCtx.createLinearGradient(0, 0, W, H);
            bgGrad.addColorStop(0, '#0a1222');
            bgGrad.addColorStop(0.5, '#131d33');
            bgGrad.addColorStop(1, '#080c16');
            screenCtx.fillStyle = bgGrad;
            screenCtx.fillRect(0, 0, W, H);

            const sweepX = W * 0.5 + Math.sin(timeSec * 0.8) * 340;
            const glow = screenCtx.createRadialGradient(sweepX, H * 0.45, 20, sweepX, H * 0.45, 420);
            glow.addColorStop(0, 'rgba(212, 175, 101, 0.22)');
            glow.addColorStop(1, 'rgba(212, 175, 101, 0)');
            screenCtx.fillStyle = glow;
            screenCtx.fillRect(0, 0, W, H);

            screenCtx.textAlign = 'center';
            screenCtx.fillStyle = '#F5F3EF';
            screenCtx.font = 'bold 56px Inter, system-ui, sans-serif';
            screenCtx.fillText(movieTitle.toUpperCase().slice(0, 32), W / 2, H * 0.46);

            screenCtx.fillStyle = '#D4AF65';
            screenCtx.font = '600 26px Inter, system-ui, sans-serif';
            const subLabel = tmdbScreenState.status === 'loading'
                ? `${targetStudioName} • ${showtimeText} • Memuat Visual TMDB...`
                : `${targetStudioName} • ${showtimeText}`;
            screenCtx.fillText(subLabel, W / 2, H * 0.58);
        }

        // Cinematic top & bottom gradient scrims
        const topScrim = screenCtx.createLinearGradient(0, 0, 0, 120);
        topScrim.addColorStop(0, 'rgba(5, 7, 12, 0.82)');
        topScrim.addColorStop(1, 'rgba(5, 7, 12, 0)');
        screenCtx.fillStyle = topScrim;
        screenCtx.fillRect(0, 0, W, 120);

        const botScrim = screenCtx.createLinearGradient(0, H - 190, 0, H);
        botScrim.addColorStop(0, 'rgba(5, 7, 12, 0)');
        botScrim.addColorStop(0.55, 'rgba(5, 7, 12, 0.72)');
        botScrim.addColorStop(1, 'rgba(5, 7, 12, 0.94)');
        screenCtx.fillStyle = botScrim;
        screenCtx.fillRect(0, H - 190, W, 190);

        // Top-left live badge & TMDB rating
        const pulse = 0.65 + 0.35 * Math.sin(timeSec * 4.0);
        screenCtx.fillStyle = `rgba(220, 38, 38, ${pulse.toFixed(2)})`;
        screenCtx.fillRect(36, 28, 178, 34);
        screenCtx.textAlign = 'center';
        screenCtx.fillStyle = '#FFFFFF';
        screenCtx.font = 'bold 17px Inter, system-ui, sans-serif';
        screenCtx.fillText('● NOW SHOWING', 125, 51);

        if (activeSlide) {
            screenCtx.textAlign = 'left';
            screenCtx.fillStyle = 'rgba(15, 17, 24, 0.78)';
            screenCtx.fillRect(226, 28, 220, 34);
            screenCtx.fillStyle = '#FFD770';
            screenCtx.font = 'bold 17px Inter, system-ui, sans-serif';
            const metaBadge = `★ ${activeSlide.rating}  •  ${activeSlide.year || 'LIVE'}  •  TMDB`;
            screenCtx.fillText(metaBadge, 240, 51);

            // Bottom-left title, studio/showtime, & overview
            screenCtx.fillStyle = '#FFFFFF';
            screenCtx.font = 'bold 38px Inter, system-ui, sans-serif';
            screenCtx.fillText((activeSlide.title || movieTitle).toUpperCase().slice(0, 38), 38, H - 96);

            screenCtx.fillStyle = '#D4AF65';
            screenCtx.font = '600 20px Inter, system-ui, sans-serif';
            screenCtx.fillText(`${targetStudioName}  •  ${showtimeText}`, 38, H - 62);

            if (activeSlide.overview) {
                screenCtx.fillStyle = '#D1D5DB';
                screenCtx.font = '400 17px Inter, system-ui, sans-serif';
                const clipped = activeSlide.overview.length > 96
                    ? `${activeSlide.overview.slice(0, 93)}...`
                    : activeSlide.overview;
                screenCtx.fillText(clipped, 38, H - 30);
            }

            // Bottom-right trailer hint & slide dots
            const trailerKey = activeSlide.trailerKey || tmdbScreenState.primaryTrailerKey;
            if (trailerKey) {
                screenCtx.fillStyle = 'rgba(212, 175, 101, 0.92)';
                screenCtx.fillRect(W - 284, H - 68, 246, 38);
                screenCtx.textAlign = 'center';
                screenCtx.fillStyle = '#0A0A0D';
                screenCtx.font = 'bold 16px Inter, system-ui, sans-serif';
                screenCtx.fillText('▶ KLIK LAYAR: TONTON TRAILER', W - 161, H - 43);
            }

            if (readySlides.length > 1) {
                const curIdx = Math.floor(timeSec / 6.5) % readySlides.length;
                const startDotX = W - 38 - (readySlides.length - 1) * 18;
                readySlides.forEach((_, idx) => {
                    screenCtx.beginPath();
                    screenCtx.arc(startDotX + idx * 18, 45, idx === curIdx ? 5.5 : 3.5, 0, Math.PI * 2);
                    screenCtx.fillStyle = idx === curIdx ? '#FFD770' : 'rgba(255,255,255,0.4)';
                    screenCtx.fill();
                });
            }
        }

        // Subtle gold border frame
        screenCtx.strokeStyle = 'rgba(212, 175, 101, 0.55)';
        screenCtx.lineWidth = 4;
        screenCtx.strokeRect(4, 4, W - 8, H - 8);

        screenTex.needsUpdate = true;
    }

    drawCinemaScreen(0);

    async function fetchTmdbCinemaScreen() {
        try {
            const cleanTitle = (movieTitle || '')
                .replace(/\s*\([^)]*\)\s*/g, ' ')
                .replace(/\s+/g, ' ')
                .trim();

            const [searchRawRes, searchCleanRes, nowPlayingRes] = await Promise.all([
                movieTitle && movieTitle !== 'Now Showing'
                    ? fetch(`${TMDB_BASE_URL}/search/movie?api_key=${TMDB_API_KEY}&query=${encodeURIComponent(movieTitle)}`).then((r) => r.json()).catch(() => null)
                    : Promise.resolve(null),
                cleanTitle && cleanTitle !== movieTitle && cleanTitle !== 'Now Showing'
                    ? fetch(`${TMDB_BASE_URL}/search/movie?api_key=${TMDB_API_KEY}&query=${encodeURIComponent(cleanTitle)}`).then((r) => r.json()).catch(() => null)
                    : Promise.resolve(null),
                fetch(`${TMDB_BASE_URL}/movie/now_playing?api_key=${TMDB_API_KEY}`).then((r) => r.json()).catch(() => null),
            ]);

            const nowPlaying = (nowPlayingRes?.results || []).filter((m) => m.backdrop_path);
            const searchCandidates = [
                ...(searchRawRes?.results || []),
                ...(searchCleanRes?.results || []),
            ].filter((m, idx, arr) => m && m.id && arr.findIndex((x) => x.id === m.id) === idx);

            const searchMatch = searchCandidates.find((m) => m.backdrop_path) || searchCandidates[0] || null;
            const primaryMovie = searchMatch || nowPlaying[0] || null;

            if (!primaryMovie) {
                tmdbScreenState.status = 'fallback';
                return;
            }

            tmdbScreenState.primaryTitle = primaryMovie.title || movieTitle;

            const pickYoutubeTrailer = async (tmdbId) => {
                if (!tmdbId) return null;
                const vRes = await fetch(`${TMDB_BASE_URL}/movie/${tmdbId}/videos?api_key=${TMDB_API_KEY}`).then((r) => r.json()).catch(() => null);
                const list = vRes?.results || [];
                const found = list.find((v) => v.site === 'YouTube' && v.type === 'Trailer')
                    || list.find((v) => v.site === 'YouTube' && v.type === 'Teaser')
                    || list.find((v) => v.site === 'YouTube');
                return found?.key || null;
            };

            const [primaryKey, imagesRes] = await Promise.all([
                pickYoutubeTrailer(primaryMovie.id),
                fetch(`${TMDB_BASE_URL}/movie/${primaryMovie.id}/images?api_key=${TMDB_API_KEY}`).then((r) => r.json()).catch(() => null),
            ]);

            let resolvedTrailerKey = primaryKey;
            if (!resolvedTrailerKey && searchCandidates.length > 1) {
                for (const alt of searchCandidates.slice(1, 3)) {
                    resolvedTrailerKey = await pickYoutubeTrailer(alt.id);
                    if (resolvedTrailerKey) break;
                }
            }
            if (!resolvedTrailerKey && nowPlaying[0]) {
                resolvedTrailerKey = await pickYoutubeTrailer(nowPlaying[0].id);
            }
            tmdbScreenState.primaryTrailerKey = resolvedTrailerKey;

            const slideSpecs = [];
            if (primaryMovie.backdrop_path) {
                slideSpecs.push({
                    url: `${TMDB_BACKDROP_URL}${primaryMovie.backdrop_path}`,
                    title: primaryMovie.title,
                    year: (primaryMovie.release_date || '').slice(0, 4),
                    rating: Number(primaryMovie.vote_average || 0).toFixed(1),
                    overview: primaryMovie.overview || '',
                    trailerKey: tmdbScreenState.primaryTrailerKey,
                });
            }

            const extraBackdrops = (imagesRes?.backdrops || [])
                .filter((b) => b.file_path && b.file_path !== primaryMovie.backdrop_path)
                .slice(0, 2);
            extraBackdrops.forEach((b) => {
                slideSpecs.push({
                    url: `${TMDB_BACKDROP_URL}${b.file_path}`,
                    title: primaryMovie.title,
                    year: (primaryMovie.release_date || '').slice(0, 4),
                    rating: Number(primaryMovie.vote_average || 0).toFixed(1),
                    overview: primaryMovie.overview || '',
                    trailerKey: tmdbScreenState.primaryTrailerKey,
                });
            });

            // Also include up to 4 live Now Playing movies from TMDB
            nowPlaying
                .filter((m) => m.id !== primaryMovie.id)
                .slice(0, 4)
                .forEach((m) => {
                    slideSpecs.push({
                        url: `${TMDB_BACKDROP_URL}${m.backdrop_path}`,
                        title: m.title,
                        year: (m.release_date || '').slice(0, 4),
                        rating: Number(m.vote_average || 0).toFixed(1),
                        overview: m.overview || '',
                        trailerKey: null,
                    });
                });

            // Pastikan seluruh poster di lobby & koridor menggunakan film now_showing dari DB (search TMDB per judul jika perlu)
            [...lobbyPosterBoards, ...corridorPosterBoards].forEach(async (entry) => {
                if (entry.hasPoster || !entry.movie?.title) return;
                try {
                    const q = encodeURIComponent(entry.movie.title);
                    const sr = await fetch(`${TMDB_BASE_URL}/search/movie?api_key=${TMDB_API_KEY}&query=${q}`).then((r) => r.json()).catch(() => null);
                    const match = (sr?.results || []).find((m) => m.poster_path);
                    if (!match || entry.hasPoster) return;
                    const posterImg = await loadCorsImage(`${TMDB_POSTER_URL}${match.poster_path}`);
                    if (posterImg && !entry.hasPoster) {
                        applyPosterToBoard(entry.board, posterImg);
                        entry.hasPoster = true;
                    }
                } catch (_) {}
            });

            // Load slide backdrop images progressively
            await Promise.all(slideSpecs.map(async (spec) => {
                const img = await loadCorsImage(spec.url);
                if (img) {
                    tmdbScreenState.slides.push({ ...spec, image: img });
                    tmdbScreenState.status = 'ready';
                }
            }));

            if (tmdbScreenState.slides.length === 0) {
                tmdbScreenState.status = 'fallback';
            }
        } catch (_) {
            tmdbScreenState.status = 'fallback';
        }
    }

    fetchTmdbCinemaScreen();

    const screenFrame = new THREE.Mesh(
        new THREE.BoxGeometry(screenW + 0.5, screenH + 0.5, 0.15),
        new THREE.MeshStandardMaterial({ color: 0x1a1510, roughness: 0.5 })
    );
    screenFrame.position.set(audCenterX, 5.3, audFrontZ - 0.24);
    scene.add(screenFrame);

    // Tirai Beludru Panggung di sisi kiri & kanan Layar Bioskop
    [-1, 1].forEach((cSide) => {
        const curtain = new THREE.Mesh(
            new THREE.BoxGeometry(0.9, screenH + 0.8, 0.45),
            new THREE.MeshStandardMaterial({ color: 0x3f0d16, roughness: 0.9 })
        );
        curtain.position.set(audCenterX + cSide * (screenW / 2 + 0.5), 5.3, audFrontZ - 0.35);
        scene.add(curtain);
    });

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

    // Berkas Cahaya Proyektor (Projector Light Beam) menuju layar bioskop
    const beamLen = Math.abs(audFrontZ - audBackZ) - 1.2;
    const beamGeo = new THREE.ConeGeometry(screenW * 0.42, beamLen, 24, 1, true);
    const beamMat = new THREE.MeshBasicMaterial({
        color: 0xa5d8ff,
        transparent: true,
        opacity: 0.055,
        side: THREE.DoubleSide,
        depthWrite: false,
        blending: THREE.AdditiveBlending,
    });
    const projBeam = new THREE.Mesh(beamGeo, beamMat);
    projBeam.position.set(audCenterX, 6.45, (audFrontZ + audBackZ) / 2);
    projBeam.rotation.x = -Math.PI / 2 + 0.08;
    scene.add(projBeam);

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
    const mySeatMeshes = [];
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

        // Penanda huruf baris (A, B, C...) di tepi tangga lorong tengah
        const rowBadgeTex = createTextTexture([rowLabel], {
            width: 96, height: 96, bg: '#161109', border: '#D4AF65', titleColor: '#FFD770', fontSizeTitle: 54,
        });
        [-1, 1].forEach((side) => {
            const rBadge = new THREE.Mesh(
                new THREE.PlaneGeometry(0.3, 0.3),
                new THREE.MeshBasicMaterial({ map: rowBadgeTex })
            );
            rBadge.rotation.x = -Math.PI / 2;
            rBadge.position.set(audCenterX + side * (centerAisleGap / 2 - 0.2), rowY + 0.02, rowZ);
            scene.add(rBadge);
        });

        // Split seats into Left Wing & Right Wing, flush toward side walls, leaving ONLY center aisle open
        const halfIdx = Math.ceil(seats.length / 2);

        seats.forEach((st, sIdx) => {
            const isLeftWing = sIdx < halfIdx;
            // Menghadap layar (+Z): sisi KIRI adalah +X, sisi KANAN adalah -X (selaras dengan peta 2D: A1 di kiri!)
            const seatX = isLeftWing
                ? audCenterX + centerAisleGap / 2 + (halfIdx - sIdx - 0.5) * seatSpacingX
                : audCenterX - centerAisleGap / 2 - (sIdx - halfIdx + 0.5) * seatSpacingX;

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

            if (isSold) {
                // Penonton duduk di kursi yang sudah terjual (vibes bioskop ramai!)
                const viewer = new THREE.Group();
                const vShirt = new THREE.Mesh(
                    new THREE.BoxGeometry(0.36, 0.48, 0.22),
                    new THREE.MeshStandardMaterial({ color: 0x262632, roughness: 0.8 })
                );
                vShirt.position.set(0, 0.65, 0.04);
                viewer.add(vShirt);

                const vHead = new THREE.Mesh(
                    new THREE.SphereGeometry(0.13, 10, 10),
                    new THREE.MeshStandardMaterial({ color: 0x3b302a, roughness: 0.8 })
                );
                vHead.position.set(0, 1.02, 0.04);
                viewer.add(vHead);
                seatGroup.add(viewer);
            }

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

                seatGroup.traverse((ch) => {
                    ch.userData.mySeatPos = { x: seatX, y: rowY + 1.15, z: rowZ + 0.05, seatCode };
                });
                mySeatMeshes.push(seatGroup);
            }

            scene.add(seatGroup);
        });
    });

    // =========================================================
    // 5. PETUGAS & PENGUNJUNG BIOSKOP (Agar Bioskop Terlihat Ramai & Hidup)
    // =========================================================
    const walkers = [];
    const interactableNpcs = [];
    const activeBubbles = [];
    const skinMat = new THREE.MeshStandardMaterial({ color: 0xe2b494, roughness: 0.7 });

    function showNpcBubble(npc, text, duration = 4.5) {
        if (!npc?.group) {
            return;
        }
        if (npc.bubbleSprite) {
            npc.group.remove(npc.bubbleSprite);
            npc.bubbleSprite.material.map?.dispose();
            npc.bubbleSprite.material.dispose();
        }

        const canvas = document.createElement('canvas');
        canvas.width = 512;
        canvas.height = 160;
        const context = canvas.getContext('2d');
        context.fillStyle = 'rgba(255, 250, 239, 0.96)';
        context.beginPath();
        context.roundRect(8, 8, 496, 130, 24);
        context.fill();
        context.fillStyle = '#211a12';
        context.font = '600 30px Inter, system-ui, sans-serif';
        context.textAlign = 'center';
        const words = text.split(/\s+/);
        const lines = [];
        let line = '';
        words.forEach((word) => {
            const candidate = line ? `${line} ${word}` : word;
            if (context.measureText(candidate).width > 452 && line) {
                lines.push(line);
                line = word;
            } else {
                line = candidate;
            }
        });
        if (line) {
            lines.push(line);
        }
        lines.slice(0, 2).forEach((bubbleLine, index) => {
            context.fillText(bubbleLine, 256, lines.length > 1 ? 64 + index * 36 : 86);
        });
        const texture = new THREE.CanvasTexture(canvas);
        texture.colorSpace = THREE.SRGBColorSpace;
        const sprite = new THREE.Sprite(new THREE.SpriteMaterial({ map: texture, transparent: true, depthTest: false }));
        sprite.scale.set(2.3, 0.76, 1);
        sprite.position.set(0, 2.15, 0);
        sprite.renderOrder = 20;
        npc.group.add(sprite);
        npc.bubbleSprite = sprite;
        npc.bubbleTimer = duration;
        if (!activeBubbles.includes(npc)) {
            activeBubbles.push(npc);
        }
    }

    function addCinemaPerson({
        x,
        z,
        rotY = 0,
        shirt = 0x1e293b,
        pants = 0x111827,
        sitting = false,
        walkTo = null,
        role = 'visitor',
        isGuard = false,
        holdArm = null,
        label = null,
    }) {
        const person = new THREE.Group();
        person.position.set(x, sitting ? -0.25 : 0, z);
        person.rotation.y = rotY;

        const shirtMat = new THREE.MeshStandardMaterial({ color: shirt, roughness: 0.7 });
        const pantsMat = new THREE.MeshStandardMaterial({ color: pants, roughness: 0.8 });

        const legGeo = new THREE.BoxGeometry(0.14, sitting ? 0.45 : 0.78, 0.16);
        const legL = new THREE.Mesh(legGeo, pantsMat);
        legL.position.set(-0.1, sitting ? 0.42 : 0.39, sitting ? 0.14 : 0);
        if (sitting) legL.rotation.x = -Math.PI / 2.2;
        person.add(legL);

        const legR = legL.clone();
        legR.position.x = 0.1;
        person.add(legR);

        const torso = new THREE.Mesh(new THREE.BoxGeometry(0.38, 0.56, 0.22), shirtMat);
        torso.position.set(0, 1.04, 0);
        person.add(torso);

        if (isGuard) {
            const badge = new THREE.Mesh(new THREE.BoxGeometry(0.08, 0.08, 0.02), goldMat);
            badge.position.set(0.09, 1.15, 0.12);
            person.add(badge);
            const cap = new THREE.Mesh(new THREE.CylinderGeometry(0.14, 0.15, 0.11, 14), darkWoodMat);
            cap.position.set(0, 1.6, 0);
            person.add(cap);
            const visor = new THREE.Mesh(new THREE.BoxGeometry(0.22, 0.025, 0.12), darkWoodMat);
            visor.position.set(0, 1.56, 0.14);
            person.add(visor);
        }

        const armGeo = new THREE.BoxGeometry(0.11, 0.48, 0.12);
        const armL = new THREE.Mesh(armGeo, shirtMat);
        armL.position.set(-0.26, 1.02, 0);
        if (holdArm === 'left') {
            armL.rotation.z = -0.38;
            armL.position.set(-0.32, 0.98, 0.08);
        }
        person.add(armL);

        const armR = new THREE.Mesh(armGeo, shirtMat);
        armR.position.set(0.26, 1.02, 0);
        if (holdArm === 'right') {
            armR.rotation.z = 0.38;
            armR.position.set(0.32, 0.98, 0.08);
        }
        person.add(armR);

        const head = new THREE.Mesh(new THREE.SphereGeometry(0.14, 14, 14), skinMat);
        head.position.set(0, 1.48, 0);
        person.add(head);

        if (!isGuard) {
            const hair = new THREE.Mesh(
                new THREE.SphereGeometry(0.145, 14, 14, 0, Math.PI * 2, 0, Math.PI * 0.55),
                new THREE.MeshStandardMaterial({ color: 0x181412, roughness: 0.9 })
            );
            hair.position.set(0, 1.5, 0);
            person.add(hair);
        }

        scene.add(person);
        const npc = {
            group: person,
            role,
            sitting,
            label: label || (isGuard ? 'Satpam COMS XXI' : 'Pengunjung'),
            bubbleSprite: null,
            bubbleTimer: 0,
        };
        person.traverse((child) => { child.userData.npcObj = npc; });
        interactableNpcs.push(npc);

        if (sitting) {
            npcSitPositions.push({ x, z });
        }
        if (walkTo) {
            walkers.push({
                group: person,
                legL,
                legR,
                armL,
                armR,
                x1: x,
                z1: z,
                x2: walkTo.x,
                z2: walkTo.z,
                speed: walkTo.speed || 0.22,
                phase: walkTo.phase ?? Math.random() * Math.PI * 2,
                holdArm,
            });
        }
        return npc;
    }

    // Petugas di Loket Tiket, F&B, & Pos Scanner
    const cashierTicketNpc = addCinemaPerson({
        x: -12.6, z: 11.4, rotY: Math.PI / 2, shirt: 0xd4af65, pants: 0x111827, role: 'cashier_ticket', label: 'Kasir Loket',
    });
    const cashierCafeNpc = addCinemaPerson({
        x: -12.6, z: 16.9, rotY: Math.PI / 2, shirt: 0xd4af65, pants: 0x111827, role: 'cashier_cafe', label: 'Kasir Cafe F&B',
    });
    addCinemaPerson({ x: -1.3, z: 18.8, rotY: 0, shirt: 0xd4af65, pants: 0x111827, label: 'Petugas Scanner' });
    addCinemaPerson({
        x: -2.4, z: 19.6, rotY: 0.25, shirt: 0x0f172a, pants: 0x09090b, role: 'guard', isGuard: true, label: 'Satpam Pintu Utama',
    });
    addCinemaPerson({
        x: 3.3, z: 8.9, rotY: -0.3, shirt: 0x0f172a, pants: 0x09090b, role: 'guard', isGuard: true, label: 'Satpam Koridor',
    });

    // Pengunjung antre di Loket & F&B
    addCinemaPerson({ x: -10.2, z: 10.9, rotY: -Math.PI / 2, shirt: 0x3b82f6 });
    addCinemaPerson({ x: -10.2, z: 12.1, rotY: -Math.PI / 2, shirt: 0xec4899 });
    addCinemaPerson({ x: -10.2, z: 16.5, rotY: -Math.PI / 2, shirt: 0x10b981 });
    addCinemaPerson({ x: -10.2, z: 17.5, rotY: -Math.PI / 2, shirt: 0xf59e0b });

    // Pengunjung duduk santai di Sofa Lobby & Bangku Koridor
    addCinemaPerson({ x: 10.92, z: 9.92, rotY: Math.PI / 2, shirt: 0x8b5cf6, sitting: true });
    addCinemaPerson({ x: 10.92, z: 17.92, rotY: Math.PI / 2, shirt: 0x06b6d4, sitting: true });
    addCinemaPerson({ x: -5.32, z: 1.05, rotY: Math.PI / 2, shirt: 0xf43f5e, sitting: true });
    addCinemaPerson({ x: 5.32, z: -7.05, rotY: -Math.PI / 2, shirt: 0x22c55e, sitting: true });
    addCinemaPerson({
        x: 10.92, z: 13.92, rotY: Math.PI / 2 - 0.15, shirt: 0x06b6d4, sitting: true, role: 'couple_seat', holdArm: 'left', label: 'Pengunjung',
    });
    addCinemaPerson({
        x: 10.92, z: 15.28, rotY: Math.PI / 2 + 0.15, shirt: 0xf472b6, sitting: true, role: 'couple_seat', holdArm: 'right', label: 'Pengunjung',
    });

    // Pengunjung berjalan santai di Lobby & Koridor
    addCinemaPerson({ x: -3.5, z: 16.0, shirt: 0x6366f1, walkTo: { x: 4.5, z: 11.5, speed: 0.25 } });
    addCinemaPerson({ x: 2.2, z: 17.2, shirt: 0xeab308, walkTo: { x: -4.5, z: 11.0, speed: 0.2 } });
    addCinemaPerson({
        x: -1.35, z: 3.5, shirt: 0x14b8a6, role: 'couple_walk', holdArm: 'left',
        walkTo: { x: 1.35, z: -9.5, speed: 0.17, phase: 0.5 },
    });
    addCinemaPerson({
        x: -0.78, z: 3.5, shirt: 0xfb7185, role: 'couple_walk', holdArm: 'right',
        walkTo: { x: 1.92, z: -9.5, speed: 0.17, phase: 0.5 },
    });

    // =========================================================
    // 6. FIRST-PERSON CAMERA, COLLISION-SAFE MOVEMENT & AUTO-TOUR
    // =========================================================
    let yaw = 0;
    let pitch = -0.04;
    const keys = {};
    let analogX = 0;
    let analogY = 0;
    let lastDoorProximityKey = '';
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
    let seatedCollider = null;
    let seatedOutletPos = null;
    let isChargingPhone = false;
    let phoneLiftProgress = 0;
    let chargingCable = null;
    // Saat UI HP terbuka (main HP di tengah layar), popcorn/minuman yang dipegang
    // disembunyikan sementara agar tidak menutupi tampilan
    let phoneUiActive = false;

    function syncChargeStateUi() {
        window.dispatchEvent(new CustomEvent('coms-3d-charge-state', {
            detail: { canCharge: Boolean(isSeated && seatedOutletPos), charging: isChargingPhone },
        }));
        window.dispatchEvent(new CustomEvent('coms-3d-seat-state', {
            detail: { seated: Boolean(isSeated) },
        }));
    }

    function stopChargingPhone(notify = false) {
        if (!isChargingPhone && !chargingCable) {
            return;
        }
        isChargingPhone = false;
        if (chargingCable) {
            scene.remove(chargingCable);
            chargingCable.geometry.dispose();
            chargingCable = null;
        }
        if (notify) {
            onZoneChange('Kabel cas terlepas karena Anda berdiri');
        }
        syncChargeStateUi();
    }

    function standUpFromSeat() {
        if (isSeated || isChargingPhone) {
            stopChargingPhone(isChargingPhone);
            isSeated = false;
            pendingSeatCollider = seatedCollider || pendingSeatCollider;
            seatedCollider = null;
            seatedOutletPos = null;
            syncChargeStateUi();
        }
    }

    function toggleChargingPhone() {
        if (!isSeated || !seatedOutletPos) {
            onZoneChange('Duduk dulu di sofa atau bangku dekat colokan untuk cas HP.');
            return false;
        }
        if (isChargingPhone) {
            stopChargingPhone();
            onZoneChange('Cas HP dicabut.');
            return false;
        }
        isChargingPhone = true;
        chargingCable = new THREE.Line(
            new THREE.BufferGeometry().setFromPoints([seatedOutletPos.clone(), seatedOutletPos.clone(), seatedOutletPos.clone()]),
            new THREE.LineBasicMaterial({ color: 0x111827, linewidth: 2 })
        );
        scene.add(chargingCable);
        onZoneChange('HP sedang dicas. Berdiri untuk melepas kabel.');
        syncChargeStateUi();
        return true;
    }

    function sitOnSpot(spot) {
        if (!spot?.slots?.length) {
            return false;
        }
        const freeSlots = spot.slots.filter((slot) =>
            !npcSitPositions.some((position) => Math.hypot(position.x - slot.x, position.z - slot.z) < 0.58)
        );
        if (!freeSlots.length) {
            onZoneChange(`${spot.label} sudah penuh diduduki pengunjung.`);
            return false;
        }
        freeSlots.sort((a, b) =>
            Math.hypot(camera.position.x - a.x, camera.position.z - a.z) -
            Math.hypot(camera.position.x - b.x, camera.position.z - b.z)
        );
        const chosen = freeSlots[0];
        stopChargingPhone();
        tourActive = false;
        tourWaypoints = [];
        if (pendingSeatCollider === spot.collider) {
            pendingSeatCollider = null;
        }
        isSeated = true;
        seatedCollider = spot.collider || null;
        seatedOutletPos = chosen.outletPos || null;
        tweenTarget = {
            x: chosen.x,
            y: chosen.y,
            z: chosen.z,
            yaw: chosen.yaw,
            pitch: -0.04,
            isSeated: true,
            speed: 0.1,
            label: `Duduk santai di ${spot.label}`,
        };
        onZoneChange(tweenTarget.label);
        syncChargeStateUi();
        return true;
    }

    function getNearestNpc(maxDistance = 3.2) {
        let nearest = null;
        let nearestDistance = maxDistance;
        interactableNpcs.forEach((npc) => {
            const distance = Math.hypot(camera.position.x - npc.group.position.x, camera.position.z - npc.group.position.z);
            if (distance < nearestDistance) {
                nearest = npc;
                nearestDistance = distance;
            }
        });
        return nearest;
    }

    function getNearestSittable(maxDistance = 2.9) {
        let nearest = null;
        let nearestDistance = maxDistance;
        sittableSpots.forEach((spot) => {
            const distance = Math.hypot(camera.position.x - spot.x, camera.position.z - spot.z);
            if (distance < nearestDistance) {
                nearest = spot;
                nearestDistance = distance;
            }
        });
        return nearest;
    }

    function getNearestHandDryer(maxDistance = 2.4) {
        return handDryers.find((dryer) =>
            Math.hypot(camera.position.x - dryer.x, camera.position.z - dryer.z) < maxDistance
        ) || null;
    }

    function goTo(presetKey) {
        standUpFromSeat();
        tourActive = false;
        tourWaypoints = [];
        const p = presets[presetKey];
        if (!p) return;
        seatedCollider = null;
        isSeated = Boolean(p.isSeated);
        tweenTarget = { ...p, speed: 0.08 };
        syncChargeStateUi();
        onZoneChange(p.label);
    }

    function startAutoTour() {
        standUpFromSeat();
        setCameraImmediate(0, 1.7, 17.5, 0.25, -0.03);
        if (targetStudioDoorObj && !targetStudioDoorObj.isOpen) {
            targetStudioDoorObj.isOpen = true;
            targetStudioDoorObj.collider.active = false;
        }
        tourActive = true;
        const turnYaw = targetSide > 0 ? -Math.PI / 2 : Math.PI / 2;
        tourWaypoints = [
            { x: -1.8, y: 1.7, z: 14.5, yaw: 0.45, pitch: -0.03, speed: 0.035, label: 'Lobby Terang • Loket & F&B' },
            { x: 0, y: 1.7, z: 7.5, yaw: 0, pitch: -0.02, speed: 0.04, label: 'Masuk Koridor Studio' },
            { x: 0, y: 1.7, z: targetDoorZ, yaw: turnYaw, pitch: -0.02, speed: 0.04, label: `Masuk Pintu ${targetStudioName}` },
            { x: targetSide * (6.5 + studioHallLen / 2), y: 1.7, z: targetDoorZ, yaw: turnYaw, pitch: -0.02, speed: 0.04, label: `Lorong Masuk ${targetStudioName}` },
            { x: audCenterX, y: 1.75, z: targetDoorZ, yaw: 0, pitch: 0.08, speed: 0.045, label: 'Lorong Tengah Bawah Layar' },
            { ...presets.mySeat, speed: 0.045 },
        ];
        tweenTarget = tourWaypoints.shift();
        onZoneChange(tweenTarget.label);
    }

    const canvasEl = renderer.domElement;
    const raycaster = new THREE.Raycaster();
    const pointerNdc = new THREE.Vector2();
    let downPos = { x: 0, y: 0 };

    function toggleNearestOrClickedToiletDoor(targetDoorObj = null, notifyIfNone = false) {
        let door = targetDoorObj;
        if (!door) {
            let bestDist = 3.2;
            interactiveDoors.forEach((d) => {
                const dist = Math.hypot(camera.position.x - d.x, camera.position.z - d.z);
                if (dist < bestDist) {
                    bestDist = dist;
                    door = d;
                }
            });
        }
        if (!door) {
            if (notifyIfNone) onZoneChange('Dekati pintu untuk buka/tutup');
            return false;
        }
        door.isOpen = !door.isOpen;
        door.collider.active = !door.isOpen;
        onZoneChange(door.isOpen ? `${door.label} Dibuka` : `${door.label} Ditutup`);
        return true;
    }

    let hasTicketFromCashier = false;
    function talkToCashier() {
        const greeting = `Nih tiket ${movieTitle}-nya, selamat nonton ya!`;
        showNpcBubble(cashierTicketNpc, greeting);
        if (!hasTicketFromCashier) {
            hasTicketFromCashier = true;
            onZoneChange(`Kasir: "${greeting}"`);
            onTicketReceived();
            window.dispatchEvent(new CustomEvent('coms-3d-ticket-received'));
        } else {
            window.dispatchEvent(new CustomEvent('coms-3d-open-ticket'));
        }
        return true;
    }

    let hasPopcorn = false;
    let holdingPopcorn = false;
    let popcornLiftProgress = 0;
    let hasDrink = false;
    let holdingDrink = false;
    let drinkLiftProgress = 0;
    const ownedMerch = new Set();

    function buyPopcornFromCafe() {
        hasPopcorn = true;
        holdingPopcorn = true;
        const greeting = 'Popcorn karamelnya, nih. Masih anget!';
        showNpcBubble(cashierCafeNpc, greeting);
        onZoneChange(`Kasir F&B: "${greeting}"`);
        window.dispatchEvent(new CustomEvent('coms-3d-popcorn-received', { detail: { holding: holdingPopcorn } }));
        return true;
    }

    function buyDrinkFromCafe() {
        hasDrink = true;
        holdingDrink = true;
        const greeting = 'Minumannya dingin, nih. Selamat nonton ya!';
        showNpcBubble(cashierCafeNpc, greeting);
        onZoneChange(`Kasir F&B: "${greeting}"`);
        window.dispatchEvent(new CustomEvent('coms-3d-drink-received', { detail: { holding: holdingDrink } }));
        return true;
    }

    function togglePopcornHand() {
        if (!hasPopcorn) {
            return false;
        }
        holdingPopcorn = !holdingPopcorn;
        onZoneChange(holdingPopcorn ? 'Memegang Popcorn (Tangan Kiri)' : 'Menyimpan Popcorn');
        window.dispatchEvent(new CustomEvent('coms-3d-popcorn-toggled', { detail: { holding: holdingPopcorn } }));
        return holdingPopcorn;
    }

    function toggleDrinkHand() {
        if (!hasDrink) {
            return false;
        }
        holdingDrink = !holdingDrink;
        onZoneChange(holdingDrink ? 'Memegang Minuman (Tangan Kanan)' : 'Menyimpan Minuman');
        window.dispatchEvent(new CustomEvent('coms-3d-drink-toggled', { detail: { holding: holdingDrink } }));
        return holdingDrink;
    }

    function buyMerch(key) {
        const validKeys = ['shirt', 'bracelet', 'cap', 'keychain'];
        if (!validKeys.includes(key)) {
            return Array.from(ownedMerch);
        }
        const names = { shirt: 'Baju COMS XXI', bracelet: 'Gelang Luxury', cap: 'Topi Cinema', keychain: 'Ganci Klaper' };
        if (ownedMerch.has(key)) {
            onZoneChange(`${names[key]} sudah ada di koleksi kamu.`);
            return Array.from(ownedMerch);
        }
        ownedMerch.add(key);
        onZoneChange(`${names[key]} berhasil dibeli dan masuk koleksi!`);
        window.dispatchEvent(new CustomEvent('coms-3d-merch-purchased', {
            detail: { owned: Array.from(ownedMerch), key },
        }));
        return Array.from(ownedMerch);
    }

    const merchInspector = {
        renderer: null,
        scene: null,
        camera: null,
        mesh: null,
        animId: null,
        host: null,
        rotX: 0.25,
        rotY: 0.4,
        dragging: false,
        lastX: 0,
        lastY: 0,
    };

    function inspectMerch(key, host) {
        if (!host) {
            return;
        }
        if (!merchInspector.renderer || merchInspector.host !== host) {
            if (merchInspector.animId) {
                cancelAnimationFrame(merchInspector.animId);
            }
            host.replaceChildren();
            const width = host.clientWidth || 360;
            const height = host.clientHeight || 230;
            const inspectScene = new THREE.Scene();
            inspectScene.background = new THREE.Color(0x0c0c10);
            const inspectCamera = new THREE.PerspectiveCamera(42, width / height, 0.1, 20);
            inspectCamera.position.set(0, 0.05, 1.35);
            const inspectRenderer = new THREE.WebGLRenderer({ antialias: true });
            inspectRenderer.setSize(width, height);
            inspectRenderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
            host.appendChild(inspectRenderer.domElement);
            inspectScene.add(new THREE.AmbientLight(0xffffff, 1.1));
            const keyLight = new THREE.DirectionalLight(0xffe8b0, 1.8);
            keyLight.position.set(2, 3, 2);
            inspectScene.add(keyLight);
            const rimLight = new THREE.DirectionalLight(0x93c5fd, 0.8);
            rimLight.position.set(-2, -1, -2);
            inspectScene.add(rimLight);

            const dom = inspectRenderer.domElement;
            dom.addEventListener('pointerdown', (event) => {
                merchInspector.dragging = true;
                merchInspector.lastX = event.clientX;
                merchInspector.lastY = event.clientY;
                dom.setPointerCapture(event.pointerId);
            });
            dom.addEventListener('pointermove', (event) => {
                if (!merchInspector.dragging) {
                    return;
                }
                merchInspector.rotY += (event.clientX - merchInspector.lastX) * 0.012;
                merchInspector.rotX += (event.clientY - merchInspector.lastY) * 0.012;
                merchInspector.rotX = Math.max(-1.35, Math.min(1.35, merchInspector.rotX));
                merchInspector.lastX = event.clientX;
                merchInspector.lastY = event.clientY;
            });
            const stopDrag = () => { merchInspector.dragging = false; };
            dom.addEventListener('pointerup', stopDrag);
            dom.addEventListener('pointercancel', stopDrag);
            merchInspector.renderer = inspectRenderer;
            merchInspector.scene = inspectScene;
            merchInspector.camera = inspectCamera;
            merchInspector.host = host;

            const renderInspector = () => {
                if (!merchInspector.renderer) {
                    return;
                }
                merchInspector.animId = requestAnimationFrame(renderInspector);
                if (merchInspector.mesh) {
                    if (!merchInspector.dragging) {
                        merchInspector.rotY += 0.01;
                    }
                    merchInspector.mesh.rotation.set(merchInspector.rotX, merchInspector.rotY, 0);
                }
                if (host.clientWidth && host.clientHeight) {
                    const aspect = host.clientWidth / host.clientHeight;
                    if (inspectCamera.aspect !== aspect) {
                        inspectCamera.aspect = aspect;
                        inspectCamera.updateProjectionMatrix();
                        inspectRenderer.setSize(host.clientWidth, host.clientHeight);
                    }
                }
                inspectRenderer.render(inspectScene, inspectCamera);
            };
            renderInspector();
        }
        if (merchInspector.mesh) {
            merchInspector.scene.remove(merchInspector.mesh);
        }
        const item = buildMerch3DMesh(key);
        item.scale.setScalar(0.35);
        merchInspector.rotX = 0.25;
        merchInspector.rotY = 0.4;
        merchInspector.mesh = item;
        merchInspector.scene.add(item);
    }

  
function getNpcReply(npc) {
    const movie = movieTitle || 'film favorit';

    const nearbyWalkingPair =
        npc.role === 'visitor' &&
        interactableNpcs.some((otherNpc) =>
            otherNpc.role === 'couple_walk' &&
            Math.hypot(
                npc.group.position.x - otherNpc.group.position.x,
                npc.group.position.z - otherNpc.group.position.z
            ) < 4.5
        );

    // Visitor yang melihat couple lewat
    if (nearbyWalkingPair && Math.random() < 0.75) {
        const pairReplies = [
            'When yah gue punya gandengan kayak gitu...',
            'Anjir, couple goals banget. Gue kapan?',
            'Gue cuma lewat, tapi ikut iri WKWK.',
            'Literally pengen punya date night juga.',
            'Ya Allah, kapan gue bisa jalan berdua gitu?',
            'Lucu banget, gue jadi third wheel secara visual.',
            'Manifesting punya pasangan yang ngajak nonton.',
            'Plot twist: gue yang iri, bukan mereka.',
            'Gandengan mulu, gue gandengan sama nasib aja.',
            'Bestie, kapan kita punya momen kayak gitu?',
        ];

        return pairReplies[
            Math.floor(Math.random() * pairReplies.length)
        ];
    }

    const replies = npc.role === 'guard'
        ? [
            'Mau ke studio? Lurus aja, bro. Jangan nyasar.',
            'Tiket aman? Jangan sampai udah jauh-jauh malah ketinggalan.',
            'Toilet di ujung koridor, sebelah sana ya.',
            'Santai, bro. Filmnya belum mulai kok.',
            'Waduh, rame banget malam ini. Hati-hati kepisah sama bestie.',
            'Cek nomor studio dulu, jangan asal masuk WKWK.',
            'Popcorn udah di tangan? Nah, itu baru persiapan.',
            'Gas masuk, jangan sampai opening-nya kelewat.',
            'Kalau bingung arah, tanya gue aja. Gue standby.',
            'Antre yang tertib ya, bestie. Jangan barbar.',
            'Malam ini vibes-nya rame banget, ya.',
            'Tiket udah discan? Kalau udah, silakan masuk.',
            'Tenang, bro. Semua aman terkendali.',
        ]

        : npc.role === 'couple_seat' || npc.role === 'couple_walk'
            ? [
                'Date night kita akhirnya terealisasi juga.',
                `Kita nonton ${movie}, katanya rating-nya bagus banget.`,
                'Dia yang pilih film, gue yang bayarin popcorn. Deal terbaik.',
                'Gandengan dulu, takut ilang di tengah keramaian WKWK.',
                'Couple goals? Ya semoga aja, amin.',
                'Habis ini cari makan nggak sih? Laper banget.',
                'Nonton sama dia tuh vibes-nya beda, no debat.',
                'Finally quality time setelah sekian lama sibuk.',
                'Dia ngajak nonton, gue langsung auto gas.',
                'Semoga filmnya bagus, jangan sampai zonk.',
                'Udah siap snack, tinggal cari tempat duduk.',
                'Lowkey seneng banget bisa jalan bareng hari ini.',
                'Gue udah siapin surprise kecil buat dia.',
                'Kalau filmnya sedih, jangan nangis duluan ya WKWK.',
                'Red flag kalau dia ngabisin popcorn gue.',
                'Relationship goals: nonton bareng, pulang bareng.',
                'Ini sih definisi healing tipis-tipis.',
                'Malam ini punya kita berdua. Eaaa.',
                'Dia happy, gue happy. Sesimpel itu.',
                'Bentar lagi mulai, jangan sampai telat ya sayang.',
            ]

            : [
                `Gue mau nonton ${movie}, lu sendiri mau nonton apa?`,
                `Gue sama bestie mau nonton ${movie}. Lu sama siapa?`,
                'Spill dong, lu lagi nunggu film apa?',
                'Tempatnya cozy juga ya, betah gue di sini.',
                'POV: tiket udah dibeli, nomor studio malah lupa.',
                `Katanya ${movie} plot twist-nya gila. Jangan spoiler ya!`,
                'Popcorn tuh wajib sih. Ini bukan opini, ini fakta.',
                'Nonton horor sendirian? Mental lu kuat juga.',
                'Gue lagi nunggu temen. Katanya OTW, dari tadi OTW.',
                'Habis nonton enaknya makan apa ya? Ada rekomendasi?',
                'Nonton sendiri tuh valid banget, yang penting happy.',
                'Sofa ini nyaman banget, literally pengen rebahan.',
                'Eh, merch-nya lucu banget. Racun belanja nih.',
                'Weekend gini rame parah, no debat.',
                'Lu udah siap nonton? Jangan sampai kelewatan opening.',
                'Sambil nunggu, scroll TikTok dulu lah.',
                'Trailer-nya aja udah keren, semoga filmnya nggak zonk.',
                'Lu tim kursi tengah atau belakang? Gue tim tengah sih.',
                'Snack aman, tiket aman, saldo tinggal kenangan.',
                'Datang buat nonton, pulang bawa cerita.',
                'Gue cuma mau healing, bukan ketemu plot twist kehidupan.',
                'When hidup lagi capek-capeknya, bioskop jadi pelarian.',
                'Literally butuh hiburan setelah minggu yang hectic.',
                'Bestie gue lama banget, kayak nunggu season baru.',
                'Ini bioskop apa tempat healing? Vibes-nya nyaman banget.',
                'Ada yang mau tukeran rekomendasi film nggak?',
                'Jujur gue lebih excited sama popcorn-nya.',
                'Film bagus, sound bagus, hidup terasa valid.',
                'Gue datang tepat waktu, sebuah pencapaian langka.',
                'No spoiler ya, gue belum nonton!',
            ];

    return replies[
        Math.floor(Math.random() * replies.length)
    ];
}


    function interactWithNpc(npc) {
        if (!npc) {
            return false;
        }
        const reply = npc.role === 'cashier_ticket'
            ? `Tiketnya udah siap. Langsung ke ${targetStudioName} aja, ya!`
            : npc.role === 'cashier_cafe'
                ? 'Mau popcorn atau minum? Pilih aja dulu, ya.'
                : getNpcReply(npc);
        showNpcBubble(npc, reply);
        onZoneChange(`${npc.label}: "${reply}"`);
        return true;
    }

    function interactNearest() {
        if (toggleNearestOrClickedToiletDoor(null, false)) {
            return true;
        }
        const nearLoket = Math.hypot(camera.position.x - (-10.6), camera.position.z - 11.4) < 3.6;
        if (nearLoket) {
            return talkToCashier();
        }
        if (isSeated) {
            if (seatedOutletPos) {
                return toggleChargingPhone();
            }
            onZoneChange('Lagi duduk santai. Gerakkan joystick untuk berdiri.');
            return false;
        }
        const nearbySpot = getNearestSittable(2.4);
        const nearMerch = Math.hypot(camera.position.x - 2.3, camera.position.z - 20.2) < 3.3;
        const merchDistance = Math.hypot(camera.position.x - 2.3, camera.position.z - 20.2);
        const spotDistance = nearbySpot
            ? Math.hypot(camera.position.x - nearbySpot.x, camera.position.z - nearbySpot.z)
            : Infinity;
        if (nearbySpot && (!nearMerch || spotDistance < merchDistance)) {
            return sitOnSpot(nearbySpot);
        }
        if (nearMerch) {
            window.dispatchEvent(new CustomEvent('coms-3d-open-merch'));
            onZoneChange('Movie Merch: pilih baju, gelang, topi, atau ganci.');
            return true;
        }
        const nearCafe = Math.hypot(camera.position.x - (-10.6), camera.position.z - 16.9) < 3.6;
        if (nearCafe) {
            window.dispatchEvent(new CustomEvent('coms-3d-open-cafe'));
            onZoneChange('Cafe & Concession: pilih popcorn atau minuman.');
            return true;
        }
        if (getNearestHandDryer()) {
            onZoneChange('Mesin pengering tangan menyala. Tangan Anda sudah kering!');
            return true;
        }
        if (nearbySpot) {
            return sitOnSpot(nearbySpot);
        }
        const nearbyNpc = getNearestNpc();
        if (nearbyNpc) {
            return interactWithNpc(nearbyNpc);
        }
        const nearbyDistantSpot = getNearestSittable();
        if (nearbyDistantSpot) {
            return sitOnSpot(nearbyDistantSpot);
        }
        const inAud =
            camera.position.x >= audStartX - 0.8 &&
            camera.position.x <= audStartX + audWidth + 0.8 &&
            camera.position.z <= audFrontZ - 0.1;
        if (inAud && tmdbScreenState.primaryTrailerKey) {
            toggleScreenTrailer(false);
            return true;
        }
        onZoneChange('Dekati kasir, Movie Merch, F&B, sofa, pengunjung, satpam, atau pintu untuk berinteraksi.');
        return false;
    }

    canvasEl.addEventListener('mousedown', (e) => {
        if (tmdbScreenState.isTrailerPlaying) return;
        downPos = { x: e.clientX, y: e.clientY };
        if (document.pointerLockElement === canvasEl) return;
        isDragging = true;
        lastMouseX = e.clientX;
        lastMouseY = e.clientY;
    });

    canvasEl.addEventListener('click', (e) => {
        if (tmdbScreenState.isTrailerPlaying) {
            const rect = canvasEl.getBoundingClientRect();
            pointerNdc.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
            pointerNdc.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;
            raycaster.setFromCamera(pointerNdc, camera);
            const screenHits = raycaster.intersectObject(cinemaScreen, false);
            if (screenHits.length > 0) {
                stopScreenTrailer();
            }
            return;
        }
        const moved = Math.hypot(e.clientX - downPos.x, e.clientY - downPos.y);
        if (moved > 6) return;
        const rect = canvasEl.getBoundingClientRect();
        pointerNdc.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
        pointerNdc.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;
        raycaster.setFromCamera(pointerNdc, camera);
        const hits = raycaster.intersectObjects(interactiveDoors.map(d => d.pivot), true);
        if (hits.length > 0 && hits[0].distance < 5.5) {
            const obj = hits[0].object.userData.toiletDoorObj;
            if (obj) {
                toggleNearestOrClickedToiletDoor(obj);
                return;
            }
        }
        const loketHits = raycaster.intersectObject(loketGroup, true);
        if (loketHits.length > 0 && loketHits[0].distance < 5.5) {
            talkToCashier();
            return;
        }
        const cafeHits = raycaster.intersectObject(cafeGroup, true);
        if (cafeHits.length > 0 && cafeHits[0].distance < 5.5) {
            window.dispatchEvent(new CustomEvent('coms-3d-open-cafe'));
            return;
        }
        const merchHits = raycaster.intersectObject(merchGroup, true);
        if (merchHits.length > 0 && merchHits[0].distance < 5.5) {
            window.dispatchEvent(new CustomEvent('coms-3d-open-merch'));
            return;
        }
        const seatHits = raycaster.intersectObjects(mySeatMeshes, true);
        if (seatHits.length > 0 && seatHits[0].distance < 10) {
            const seatPos = seatHits[0].object.userData.mySeatPos;
            if (seatPos) {
                standUpFromSeat();
                tourActive = false;
                tourWaypoints = [];
                isSeated = true;
                seatedCollider = null;
                seatedOutletPos = null;
                tweenTarget = {
                    x: seatPos.x,
                    y: seatPos.y,
                    z: seatPos.z,
                    yaw: Math.PI,
                    pitch: 0.04,
                    isSeated: true,
                    speed: 0.08,
                    label: `POV Duduk — Kursi ${seatPos.seatCode}`,
                };
                onZoneChange(tweenTarget.label);
                syncChargeStateUi();
                return;
            }
        }
        const objectHits = raycaster.intersectObjects(scene.children, true);
        const interactiveHit = objectHits.find((hit) => {
            const data = hit.object.userData || {};
            return data.npcObj || data.sittableSpot || data.chargeOutlet || data.isHandDryer;
        });
        if (interactiveHit && interactiveHit.distance < 5.2) {
            const data = interactiveHit.object.userData;
            if (data.npcObj) {
                interactWithNpc(data.npcObj);
                return;
            }
            if (data.chargeOutlet) {
                toggleChargingPhone();
                return;
            }
            if (data.sittableSpot) {
                sitOnSpot(data.sittableSpot);
                return;
            }
            if (data.isHandDryer) {
                onZoneChange('Mesin pengering tangan menyala. Tangan Anda sudah kering!');
                return;
            }
        }
        const screenHits = raycaster.intersectObject(cinemaScreen, false);
        if (screenHits.length > 0 && tmdbScreenState.primaryTrailerKey) {
            toggleScreenTrailer(false);
        }
    });

    window.addEventListener('mouseup', () => { isDragging = false; });

    window.addEventListener('mousemove', (e) => {
        if (tmdbScreenState.isTrailerPlaying) return;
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
        if (tmdbScreenState.isTrailerPlaying) return;
        if (touchLookId === null && e.changedTouches.length > 0) {
            touchLookId = e.changedTouches[0].identifier;
            lastTouchX = e.changedTouches[0].clientX;
            lastTouchY = e.changedTouches[0].clientY;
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

    const clearTouchLook = (e) => {
        for (let i = 0; i < e.changedTouches.length; i++) {
            if (e.changedTouches[i].identifier === touchLookId) {
                touchLookId = null;
                break;
            }
        }
    };
    canvasEl.addEventListener('touchend', clearTouchLook, { passive: true });
    canvasEl.addEventListener('touchcancel', clearTouchLook, { passive: true });

    const onKeyDown = (e) => {
        if (tmdbScreenState.isTrailerPlaying) return;
        if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) return;
        const code = e.code;
        if (['KeyW', 'KeyA', 'KeyS', 'KeyD', 'ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(code)) {
            tourActive = false;
            tweenTarget = null;
            standUpFromSeat();
            keys[code] = true;
        }
        if (code === 'KeyE') {
            interactNearest();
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
        cssRenderer.setSize(container.clientWidth, container.clientHeight);
        tmdbScreenState.lastCamKey = '';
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

        // Subtle projector beam shimmer
        beamMat.opacity = 0.048 + Math.sin(t * 6.5) * 0.012;

        // Update Layar LED Animasi Lobby (~20 fps)
        if (t - ledLastDraw >= 0.05) {
            ledLastDraw = t;
            drawAnimatedLedScreen(t);
        }

        // Update Layar Bioskop 3D TMDB (~24 fps)
        if (t - tmdbScreenState.lastDraw >= 0.042) {
            tmdbScreenState.lastDraw = t;
            drawCinemaScreen(t);
        }

        // Animasi pintu toilet buka/tutup & deteksi jarak pintu terdekat
        let nearestDoor = null;
        let nearestDoorDist = 3.2;
        interactiveDoors.forEach((d) => {
            const targetRot = d.isOpen ? d.openAngle : 0;
            d.pivot.rotation.y += (targetRot - d.pivot.rotation.y) * 0.12;
            const dist = Math.hypot(camera.position.x - d.x, camera.position.z - d.z);
            if (dist < nearestDoorDist) {
                nearestDoorDist = dist;
                nearestDoor = d;
            }
        });
        const nearLoketForProx = Math.hypot(camera.position.x - (-10.6), camera.position.z - 11.4) < 3.6;
        const nearMerchForProx = Math.hypot(camera.position.x - 2.3, camera.position.z - 20.2) < 3.3;
        const merchDistanceForProx = Math.hypot(camera.position.x - 2.3, camera.position.z - 20.2);
        const nearCafeForProx = Math.hypot(camera.position.x - (-10.6), camera.position.z - 16.9) < 3.6;
        const nearestNpcForProx = getNearestNpc();
        const nearestSpotForProx = isSeated ? null : getNearestSittable(2.4);
        const spotDistanceForProx = nearestSpotForProx
            ? Math.hypot(camera.position.x - nearestSpotForProx.x, camera.position.z - nearestSpotForProx.z)
            : Infinity;
        const preferSeatForProx = Boolean(nearestSpotForProx && spotDistanceForProx < merchDistanceForProx);
        const nearDryerForProx = getNearestHandDryer();
        const inAudForProx =
            camera.position.x >= audStartX - 0.8 &&
            camera.position.x <= audStartX + audWidth + 0.8 &&
            camera.position.z <= audFrontZ - 0.1;

        let proxKey = 'none';
        let proxPayload = { near: false, isOpen: false, label: '', type: 'none' };
        if (nearestDoor) {
            proxKey = `door:${nearestDoor.label}:${nearestDoor.isOpen}`;
            proxPayload = {
                near: true,
                isOpen: nearestDoor.isOpen,
                label: nearestDoor.isOpen ? `Tutup ${nearestDoor.label}` : `Buka ${nearestDoor.label}`,
                type: 'door',
            };
        } else if (nearLoketForProx) {
            proxKey = `cashier:${hasTicketFromCashier}`;
            proxPayload = {
                near: true,
                isOpen: hasTicketFromCashier,
                label: hasTicketFromCashier ? 'Lihat Tiket Saya' : 'Tanya Tiket ke Kasir',
                type: 'cashier',
            };
        } else if (isSeated && seatedOutletPos) {
            proxKey = `charger:${isChargingPhone}`;
            proxPayload = {
                near: true,
                isOpen: isChargingPhone,
                label: isChargingPhone ? 'Cabut Kabel Cas' : 'Colok Kabel Cas',
                type: 'charger',
            };
        } else if (preferSeatForProx) {
            proxKey = `seat:${nearestSpotForProx.label}:${nearestSpotForProx.x}:${nearestSpotForProx.z}`;
            proxPayload = { near: true, isOpen: false, label: `Duduk di ${nearestSpotForProx.label}`, type: 'seat' };
        } else if (nearMerchForProx) {
            proxKey = 'merch';
            proxPayload = { near: true, isOpen: false, label: 'Pilih Movie Merch', type: 'merch' };
        } else if (nearCafeForProx) {
            proxKey = 'cafe';
            proxPayload = {
                near: true,
                isOpen: false,
                label: 'Pilih Popcorn atau Minuman',
                type: 'cafe',
            };
        } else if (nearestSpotForProx) {
            proxKey = `seat:${nearestSpotForProx.label}:${nearestSpotForProx.x}:${nearestSpotForProx.z}`;
            proxPayload = { near: true, isOpen: false, label: `Duduk di ${nearestSpotForProx.label}`, type: 'seat' };
        } else if (nearestNpcForProx) {
            proxKey = `npc:${nearestNpcForProx.label}:${nearestNpcForProx.group.position.x.toFixed(1)}:${nearestNpcForProx.group.position.z.toFixed(1)}`;
            proxPayload = { near: true, isOpen: false, label: `Bicara dengan ${nearestNpcForProx.label}`, type: 'npc' };
        } else if (nearDryerForProx) {
            proxKey = 'dryer';
            proxPayload = { near: true, isOpen: false, label: 'Gunakan Pengering Tangan', type: 'dryer' };
        } else if (inAudForProx && tmdbScreenState.primaryTrailerKey) {
            proxKey = `screen:${tmdbScreenState.isTrailerPlaying}`;
            proxPayload = {
                near: true,
                isOpen: tmdbScreenState.isTrailerPlaying,
                label: tmdbScreenState.isTrailerPlaying ? 'Hentikan Trailer' : 'Putar Trailer di Layar',
                type: 'screen',
            };
        }
        if (proxKey !== lastDoorProximityKey) {
            lastDoorProximityKey = proxKey;
            onDoorProximity(proxPayload);
        }

        // Animasi pengunjung bioskop berjalan santai
        walkers.forEach((w) => {
            const pingpong = (Math.sin(t * w.speed + w.phase) + 1) * 0.5;
            const prevX = w.group.position.x;
            const prevZ = w.group.position.z;
            const nx = w.x1 + (w.x2 - w.x1) * pingpong;
            const nz = w.z1 + (w.z2 - w.z1) * pingpong;
            w.group.position.x = nx;
            w.group.position.z = nz;
            const dx = nx - prevX;
            const dz = nz - prevZ;
            if (Math.hypot(dx, dz) > 0.0001) {
                w.group.rotation.y = Math.atan2(dx, dz);
            }
            const swing = Math.sin(t * 5 + w.phase) * 0.35;
            w.legL.rotation.x = swing;
            w.legR.rotation.x = -swing;
            if (w.holdArm !== 'left') {
                w.armL.rotation.x = -swing * 0.7;
            }
            if (w.holdArm !== 'right') {
                w.armR.rotation.x = swing * 0.7;
            }
        });

        for (let index = activeBubbles.length - 1; index >= 0; index--) {
            const npc = activeBubbles[index];
            npc.bubbleTimer -= dt;
            if (npc.bubbleTimer <= 0) {
                npc.group.remove(npc.bubbleSprite);
                npc.bubbleSprite.material.map?.dispose();
                npc.bubbleSprite.material.dispose();
                npc.bubbleSprite = null;
                activeBubbles.splice(index, 1);
            }
        }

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

            let inputForward = (keys.KeyW || keys.ArrowUp ? 1 : 0) - (keys.KeyS || keys.ArrowDown ? 1 : 0) + analogY;
            let inputStrafe = (keys.KeyD || keys.ArrowRight ? 1 : 0) - (keys.KeyA || keys.ArrowLeft ? 1 : 0) + analogX;
            const inputMag = Math.hypot(inputForward, inputStrafe);
            if (inputMag > 1) {
                inputForward /= inputMag;
                inputStrafe /= inputMag;
            }
            if (inputMag > 0.04 && isSeated) {
                standUpFromSeat();
            }
            if (inputForward !== 0) {
                moveX += forwardX * speed * inputForward;
                moveZ += forwardZ * speed * inputForward;
            }
            if (inputStrafe !== 0) {
                moveX += rightX * speed * inputStrafe;
                moveZ += rightZ * speed * inputStrafe;
            }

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

        if (pendingSeatCollider && !overlapsCollider(camera.position.x, camera.position.z, pendingSeatCollider)) {
            pendingSeatCollider = null;
        }

        camera.rotation.order = 'YXZ';
        camera.rotation.y = yaw;
        camera.rotation.x = pitch;

        const targetPhoneLift = isChargingPhone || phoneUiActive ? 1 : 0;
        phoneLiftProgress += (targetPhoneLift - phoneLiftProgress) * 0.14;
        if (phoneLiftProgress > 0.01) {
            handPhoneChargeGroup.visible = true;
            handPhoneChargeGroup.position.y = -0.78 + phoneLiftProgress * 0.5 + Math.sin(t * 2.6) * 0.008 * phoneLiftProgress;
        } else {
            handPhoneChargeGroup.visible = false;
            handPhoneChargeGroup.position.y = -0.78;
        }

        if (isChargingPhone && chargingCable) {
            const endpoint = camera.localToWorld(new THREE.Vector3(
                handPhoneChargeGroup.position.x,
                handPhoneChargeGroup.position.y - 0.12,
                handPhoneChargeGroup.position.z
            ));
            const middle = seatedOutletPos.clone().lerp(endpoint, 0.5);
            middle.y += 0.22;
            const positions = chargingCable.geometry.attributes.position;
            positions.setXYZ(0, seatedOutletPos.x, seatedOutletPos.y, seatedOutletPos.z);
            positions.setXYZ(1, middle.x, middle.y, middle.z);
            positions.setXYZ(2, endpoint.x, endpoint.y, endpoint.z);
            positions.needsUpdate = true;
            chargingCable.geometry.computeBoundingSphere();
        }

        // Animasi memegang popcorn di tangan pemain
        // (disembunyikan sementara saat UI HP terbuka di tengah layar)
        const targetPopLift = holdingPopcorn ? 1 : 0;
        popcornLiftProgress += (targetPopLift - popcornLiftProgress) * 0.14;
        if (popcornLiftProgress > 0.01) {
            handPopcornGroup.visible = !phoneUiActive;
            handPopcornGroup.position.y = -0.78 + popcornLiftProgress * 0.46 + Math.sin(t * 2.8) * 0.008 * popcornLiftProgress;
            handPopcornGroup.rotation.z = -0.12 + Math.sin(t * 2.2) * 0.025 * popcornLiftProgress;
        } else {
            handPopcornGroup.visible = false;
        }

        const targetDrinkLift = holdingDrink ? 1 : 0;
        drinkLiftProgress += (targetDrinkLift - drinkLiftProgress) * 0.14;
        if (drinkLiftProgress > 0.01) {
            handDrinkGroup.visible = !isChargingPhone && !phoneUiActive;
            handDrinkGroup.position.y = -0.78 + drinkLiftProgress * 0.46 + Math.sin(t * 2.4) * 0.008 * drinkLiftProgress;
            handDrinkGroup.rotation.z = 0.12 + Math.sin(t * 2.1) * 0.02 * drinkLiftProgress;
        } else {
            handDrinkGroup.visible = false;
        }

        renderer.render(scene, camera);

        const inAudForScreen =
            camera.position.x >= audStartX - 0.8 &&
            camera.position.x <= audStartX + audWidth + 0.8 &&
            camera.position.z <= audFrontZ - 0.1;

        if (tmdbScreenState.isTrailerPlaying && inAudForScreen) {
            if (cssRenderer.domElement.style.visibility !== 'visible') {
                cssRenderer.domElement.style.visibility = 'visible';
                cssRenderer.domElement.style.opacity = '1';
            }
            const camKey = `${camera.position.x.toFixed(3)},${camera.position.y.toFixed(3)},${camera.position.z.toFixed(3)},${yaw.toFixed(4)},${pitch.toFixed(4)},${container.clientWidth}x${container.clientHeight}`;
            if (camKey !== tmdbScreenState.lastCamKey) {
                tmdbScreenState.lastCamKey = camKey;
                cssRenderer.render(cssScene, camera);
            }
        } else if (cssRenderer.domElement.style.visibility !== 'hidden') {
            cssRenderer.domElement.style.visibility = 'hidden';
            cssRenderer.domElement.style.opacity = '0';
        }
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
                standUpFromSeat();
            }
            keys[code] = active;
        },
        setAnalog: (x, y) => {
            if (Math.hypot(x, y) > 0.04) {
                tourActive = false;
                tweenTarget = null;
                standUpFromSeat();
            }
            analogX = Math.max(-1, Math.min(1, x));
            analogY = Math.max(-1, Math.min(1, y));
        },
        toggleDoor: () => toggleNearestOrClickedToiletDoor(null, true),
        interact: () => interactNearest(),
        togglePopcorn: () => togglePopcornHand(),
        toggleDrink: () => toggleDrinkHand(),
        toggleChargingPhone: () => toggleChargingPhone(),
        setPhoneActive: (active) => { phoneUiActive = Boolean(active); },
        captureStudioPhoto: () => captureStudioPhoto(),
        getPhoneYoutubeEmbedUrl: () => tmdbScreenState.primaryTrailerKey
            ? `https://www.youtube-nocookie.com/embed/${encodeURIComponent(tmdbScreenState.primaryTrailerKey)}?playsinline=1&rel=0&controls=1`
            : null,
        buyMerch: (key) => buyMerch(key),
        inspectMerch: (key, host) => inspectMerch(key, host),
        buyPopcorn: () => buyPopcornFromCafe(),
        buyDrink: () => buyDrinkFromCafe(),
        closeInspector: () => {
            if (merchInspector.animId) {
                cancelAnimationFrame(merchInspector.animId);
            }
            merchInspector.renderer?.dispose();
            merchInspector.renderer = null;
            merchInspector.scene = null;
            merchInspector.mesh = null;
            merchInspector.host = null;
        },
        playTrailer: () => toggleScreenTrailer(true),
        stopTrailer: () => stopScreenTrailer(),
        resize: onResize,
        destroy: () => {
            if (animId) cancelAnimationFrame(animId);
            stopScreenTrailer();
            cssRenderer.domElement.remove();
            window.removeEventListener('keydown', onKeyDown);
            window.removeEventListener('keyup', onKeyUp);
            window.removeEventListener('resize', onResize);
            renderer.dispose();
        },
    };
}

window.initCinema3D = initCinema3D;
