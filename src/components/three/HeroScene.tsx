"use client";

import { Canvas, useFrame } from "@react-three/fiber";
import { useMemo, useRef, type RefObject } from "react";
import * as THREE from "three";

/**
 * Cinematic hero scene: a particle globe with a fresnel atmosphere, live data
 * arcs between edge locations, orbit rings with satellites, and a starfield.
 * Scroll progress (0..1) is read from a ref every frame — no React re-renders.
 */

const RADIUS = 2;

// Rough lat/lng of edge locations (Lagos first — it's home).
const CITIES: [number, number][] = [
  [6.52, 3.38], // Lagos
  [51.5, -0.12], // London
  [40.71, -74.0], // New York
  [50.11, 8.68], // Frankfurt
  [1.35, 103.82], // Singapore
  [-26.2, 28.04], // Johannesburg
  [25.2, 55.27], // Dubai
  [37.77, -122.42], // San Francisco
  [-23.55, -46.63], // São Paulo
  [35.68, 139.69], // Tokyo
  [-1.29, 36.82], // Nairobi
  [48.85, 2.35], // Paris
];

const ROUTES: [number, number][] = [
  [0, 1], [0, 2], [0, 3], [0, 5], [0, 6], [0, 10], [1, 2], [3, 4], [4, 9], [2, 7], [2, 8], [6, 4], [11, 0], [1, 6],
];

function latLngToVec(lat: number, lng: number, r = RADIUS) {
  const phi = (90 - lat) * (Math.PI / 180);
  const theta = (lng + 180) * (Math.PI / 180);
  return new THREE.Vector3(-r * Math.sin(phi) * Math.cos(theta), r * Math.cos(phi), r * Math.sin(phi) * Math.sin(theta));
}

// Cheap deterministic value noise so the dot globe reads like continents.
function landMask(v: THREE.Vector3) {
  const n =
    Math.sin(v.x * 2.1 + 1.3) * Math.cos(v.y * 2.7 - 0.4) +
    Math.sin(v.z * 1.9 + v.y * 1.1) * 0.8 +
    Math.cos(v.x * 4.3 - v.z * 3.1) * 0.35;
  return n > 0.15;
}

function GlobePoints({ count }: { count: number }) {
  const geometry = useMemo(() => {
    const positions: number[] = [];
    const colors: number[] = [];
    const cyan = new THREE.Color("#5be7ff");
    const violet = new THREE.Color("#8f7cff");
    const offset = 2 / count;
    const increment = Math.PI * (3 - Math.sqrt(5));
    for (let i = 0; i < count; i++) {
      const y = i * offset - 1 + offset / 2;
      const r = Math.sqrt(1 - y * y);
      const phi = i * increment;
      const v = new THREE.Vector3(Math.cos(phi) * r, y, Math.sin(phi) * r).multiplyScalar(RADIUS);
      const land = landMask(v);
      if (!land && i % 7 !== 0) continue;
      positions.push(v.x, v.y, v.z);
      const c = cyan.clone().lerp(violet, (y + 1) / 2);
      if (!land) c.multiplyScalar(0.35);
      colors.push(c.r, c.g, c.b);
    }
    const g = new THREE.BufferGeometry();
    g.setAttribute("position", new THREE.Float32BufferAttribute(positions, 3));
    g.setAttribute("color", new THREE.Float32BufferAttribute(colors, 3));
    return g;
  }, [count]);

  return (
    <points geometry={geometry}>
      <pointsMaterial size={0.022} vertexColors transparent opacity={0.95} sizeAttenuation depthWrite={false} />
    </points>
  );
}

const atmosphereShader = {
  uniforms: { uColor: { value: new THREE.Color("#5be7ff") }, uIntensity: { value: 1 } },
  vertexShader: /* glsl */ `
    varying vec3 vNormal;
    varying vec3 vView;
    void main() {
      vec4 mv = modelViewMatrix * vec4(position, 1.0);
      vNormal = normalize(normalMatrix * normal);
      vView = normalize(-mv.xyz);
      gl_Position = projectionMatrix * mv;
    }`,
  fragmentShader: /* glsl */ `
    uniform vec3 uColor;
    uniform float uIntensity;
    varying vec3 vNormal;
    varying vec3 vView;
    void main() {
      float f = pow(1.0 - abs(dot(vNormal, vView)), 3.0);
      gl_FragColor = vec4(uColor, f * 0.9 * uIntensity);
    }`,
};

function Atmosphere() {
  return (
    <mesh scale={1.18}>
      <sphereGeometry args={[RADIUS, 64, 64]} />
      <shaderMaterial args={[atmosphereShader]} transparent blending={THREE.AdditiveBlending} side={THREE.BackSide} depthWrite={false} />
    </mesh>
  );
}

function Core() {
  return (
    <mesh>
      <sphereGeometry args={[RADIUS * 0.985, 64, 64]} />
      <meshBasicMaterial color="#05070f" />
    </mesh>
  );
}

/** One clock uniform shared by every arc, advanced once per frame by the Rig. */
const sharedTime = { value: 0 };

const arcShader = {
  vertexShader: /* glsl */ `
    attribute float aT;
    varying float vT;
    void main() {
      vT = aT;
      gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
    }`,
  fragmentShader: /* glsl */ `
    uniform float uTime;
    uniform float uDelay;
    varying float vT;
    void main() {
      float head = fract(uTime * 0.28 + uDelay);
      float d = head - vT;
      // A bright pulse with a fading tail travels along each route.
      float pulse = smoothstep(0.0, 0.02, d) * (1.0 - smoothstep(0.0, 0.28, d));
      float base = 0.12;
      vec3 color = mix(vec3(0.36, 0.9, 1.0), vec3(0.77, 1.0, 0.42), pulse * 0.4);
      gl_FragColor = vec4(color, base + pulse * 0.95);
    }`,
};

/** A great-circle-ish route drawn as a line with a light pulse travelling along it (no extra deps). */
function Arc({ from, to, delay }: { from: THREE.Vector3; to: THREE.Vector3; delay: number }) {
  const line = useMemo(() => {
    const mid = from.clone().add(to).multiplyScalar(0.5);
    const lift = 1 + from.distanceTo(to) * 0.28;
    mid.normalize().multiplyScalar(RADIUS * lift);
    const points = new THREE.QuadraticBezierCurve3(from, mid, to).getPoints(64);
    const geometry = new THREE.BufferGeometry().setFromPoints(points);
    geometry.setAttribute("aT", new THREE.Float32BufferAttribute(points.map((_, i) => i / (points.length - 1)), 1));
    const mat = new THREE.ShaderMaterial({
      ...arcShader,
      uniforms: { uTime: sharedTime, uDelay: { value: delay } },
      transparent: true,
      depthWrite: false,
      blending: THREE.AdditiveBlending,
    });
    return new THREE.Line(geometry, mat);
  }, [from, to, delay]);

  return <primitive object={line} />;
}

function CityNodes() {
  const group = useRef<THREE.Group>(null);
  const nodes = useMemo(() => CITIES.map(([lat, lng]) => latLngToVec(lat, lng, RADIUS * 1.005)), []);
  useFrame(({ clock }) => {
    group.current?.children.forEach((m, i) => {
      const s = 1 + Math.sin(clock.elapsedTime * 2.2 + i) * 0.35;
      m.scale.setScalar(i === 0 ? s * 1.6 : s);
    });
  });
  return (
    <group ref={group}>
      {nodes.map((v, i) => (
        <mesh key={i} position={v}>
          <sphereGeometry args={[0.028, 16, 16]} />
          <meshBasicMaterial color={i === 0 ? "#c4ff6b" : "#ffffff"} />
        </mesh>
      ))}
    </group>
  );
}

function Orbits() {
  const ring = useRef<THREE.Group>(null);
  useFrame((_, dt) => {
    if (ring.current) {
      ring.current.children[0]!.rotation.z += dt * 0.12;
      ring.current.children[1]!.rotation.z -= dt * 0.08;
    }
  });
  const satellite = (angle: number, r: number) => [Math.cos(angle) * r, Math.sin(angle) * r, 0] as const;
  return (
    <group ref={ring}>
      <group rotation={[Math.PI / 2.4, 0.3, 0]}>
        <mesh>
          <torusGeometry args={[3.05, 0.004, 8, 200]} />
          <meshBasicMaterial color="#5be7ff" transparent opacity={0.35} />
        </mesh>
        {[0, 2.1, 4.2].map((a) => (
          <mesh key={a} position={satellite(a, 3.05)}>
            <boxGeometry args={[0.09, 0.05, 0.05]} />
            <meshBasicMaterial color="#eef1f7" />
          </mesh>
        ))}
      </group>
      <group rotation={[Math.PI / 1.7, -0.5, 0.4]}>
        <mesh>
          <torusGeometry args={[3.6, 0.003, 8, 200]} />
          <meshBasicMaterial color="#8f7cff" transparent opacity={0.25} />
        </mesh>
        {[1, 3.6].map((a) => (
          <mesh key={a} position={satellite(a, 3.6)}>
            <boxGeometry args={[0.07, 0.04, 0.04]} />
            <meshBasicMaterial color="#8f7cff" />
          </mesh>
        ))}
      </group>
    </group>
  );
}

// Seeded PRNG keeps the starfield identical between renders.
function mulberry32(seed: number) {
  return () => {
    seed |= 0;
    seed = (seed + 0x6d2b79f5) | 0;
    let t = Math.imul(seed ^ (seed >>> 15), 1 | seed);
    t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
  };
}

function Stars({ count }: { count: number }) {
  const geometry = useMemo(() => {
    const rand = mulberry32(7);
    const arr = new Float32Array(count * 3);
    for (let i = 0; i < count; i++) {
      const r = 12 + rand() * 30;
      const t = rand() * Math.PI * 2;
      const p = Math.acos(2 * rand() - 1);
      arr.set([r * Math.sin(p) * Math.cos(t), r * Math.sin(p) * Math.sin(t), r * Math.cos(p)], i * 3);
    }
    const g = new THREE.BufferGeometry();
    g.setAttribute("position", new THREE.BufferAttribute(arr, 3));
    return g;
  }, [count]);
  return (
    <points geometry={geometry}>
      <pointsMaterial size={0.05} color="#9fb3d9" transparent opacity={0.6} sizeAttenuation depthWrite={false} />
    </points>
  );
}

function Rig({ progress }: { progress: RefObject<number> }) {
  const globe = useRef<THREE.Group>(null);
  const arcs = useMemo(
    () => ROUTES.map(([a, b], i) => ({ from: latLngToVec(...CITIES[a]!), to: latLngToVec(...CITIES[b]!), delay: i * 0.37 })),
    [],
  );

  useFrame(({ camera, pointer, clock }, dt) => {
    sharedTime.value = clock.elapsedTime;
    const p = progress.current ?? 0;
    const g = globe.current;
    if (!g) return;
    // Idle spin + scroll-driven spin; pointer adds gentle parallax.
    g.rotation.y += dt * 0.06 + p * dt * 0.4;
    g.rotation.x = THREE.MathUtils.lerp(g.rotation.x, 0.35 + pointer.y * 0.08 - p * 0.3, 0.05);
    // Zoom: the camera dives toward the globe as the hero scrolls.
    const ease = p * p * (3 - 2 * p);
    const targetZ = THREE.MathUtils.lerp(7.2, 2.35, ease);
    camera.position.z = THREE.MathUtils.lerp(camera.position.z, targetZ, 0.12);
    camera.position.x = THREE.MathUtils.lerp(camera.position.x, pointer.x * 0.35 * (1 - p), 0.05);
    camera.position.y = THREE.MathUtils.lerp(camera.position.y, -0.15 + pointer.y * 0.2 * (1 - p), 0.05);
    camera.lookAt(0, 0, 0);
  });

  return (
    <group ref={globe} rotation={[0.35, -1.2, 0]}>
      <Core />
      <GlobePoints count={typeof window !== "undefined" && window.innerWidth < 768 ? 9000 : 16000} />
      <Atmosphere />
      <CityNodes />
      {arcs.map((a, i) => (
        <Arc key={i} {...a} />
      ))}
      <Orbits />
    </group>
  );
}

export default function HeroScene({ progress, active }: { progress: RefObject<number>; active: boolean }) {
  return (
    <Canvas
      camera={{ position: [0, -0.15, 7.2], fov: 42, near: 0.1, far: 100 }}
      dpr={[1, 1.75]}
      gl={{ antialias: true, alpha: true, powerPreference: "high-performance" }}
      frameloop={active ? "always" : "never"}
      aria-hidden
    >
      <Stars count={900} />
      <Rig progress={progress} />
    </Canvas>
  );
}
