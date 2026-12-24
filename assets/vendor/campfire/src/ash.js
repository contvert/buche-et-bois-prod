const flakeCount = 98;
const maxPuffs = 18;
const stride = 9;
const clamp = (value, low, high) => Math.min(high, Math.max(low, value));

export function createAsh({ reducedMotion = false } = {}) {
  const vertices = new Float32Array((flakeCount + maxPuffs) * stride);
  let state = 0x4b8df08;
  function random() {
    state = (Math.imul(1664525, state) + 1013904223) >>> 0;
    return state / 4294967296;
  }

  // Loose platelets on the floor and at the edge of the fuel bed. Their resting
  // positions are retained when the wood is put down or picked up again.
  const flakes = [];
  for (let i = 0; i < flakeCount; i++) {
    const angle = 2 * Math.PI * random();
    const r = i % 3 === 0 ? .88 * Math.sqrt(random()) : .69 + .37 * random();
    const diameter = .009 + .017 * random();
    flakes.push({
      x: 1.21 * r * Math.cos(angle), y: .15 * diameter, z: .045 + .72 * r * Math.sin(angle),
      vx: 0, vy: 0, vz: 0, angle, spin: 0, diameter,
      tone: random(), heat: 0, resting: true, lastHit: -1
    });
  }
  const puffs = [];
  let clock = 0;
  let puffBudget = 2;
  let count = 0;
  let dirty = true;

  function settle(flake) {
    flake.y = .15 * flake.diameter;
    flake.vx = 0;
    flake.vy = 0;
    flake.vz = 0;
    flake.spin = 0;
    flake.resting = true;
  }

  function disturb(point, velocity, strength) {
    const [x, y, z] = point;
    const [vx, vy, vz] = velocity;
    const horizontal = Math.hypot(vx, vz);
    const speed = Math.hypot(horizontal, vy);
    if (!(speed > .10 && strength > .035 && y < .44)) return;

    const power = clamp(strength, 0, 1) * clamp(.36 + speed * .39, .35, 1);
    const radius = .19 + .23 * power;
    const dragX = horizontal > .01 ? vx / horizontal : 0;
    const dragZ = horizontal > .01 ? vz / horizontal : 0;
    const nearFuel = clamp(1 - Math.hypot(x / 1.08, (z - .04) / .74), 0, 1);
    let lifted = 0;
    for (const flake of flakes) {
      const dx = flake.x - x;
      const dz = flake.z - z;
      const d = Math.hypot(dx, dz);
      if (d >= radius || Math.abs(flake.y - y) > .12 + radius * .52 || (!reducedMotion && clock - flake.lastHit < .16)) continue;
      const reach = 1 - d / radius;
      const kick = power * (.35 + .65 * reach);
      const nx = dx / Math.max(.014, d);
      const nz = dz / Math.max(.014, d);
      flake.lastHit = clock;
      if (reducedMotion) {
        // A direct drag still sweeps the platelets clear without a flying effect.
        const pushX = .53 * dragX + .84 * nx;
        const pushZ = .53 * dragZ + .84 * nz;
        const sweep = (radius - d) * (.72 + .28 * power) / Math.max(.25, Math.hypot(pushX,pushZ));
        flake.x += pushX * sweep;
        flake.z += pushZ * sweep;
        dirty = true;
        continue;
      }
      flake.resting = false;
      const sweep = Math.min(horizontal, 2.1) * (.25 + .24 * random());
      const scatter = (.15 + .38 * random()) * kick;
      flake.vx = clamp(flake.vx * .26 + dragX * sweep * kick + nx * scatter, -1.12, 1.12);
      flake.vz = clamp(flake.vz * .26 + dragZ * sweep * kick + nz * scatter, -1.12, 1.12);
      const launch = .14 + (.24 + .43 * random() + .19 * Math.min(1.8,Math.abs(vy))) * kick;
      flake.vy = Math.max(flake.vy, launch);
      flake.spin = (random() - .5) * (13 + 8 * kick);
      if (nearFuel > .23 && flake.tone > .62 && random() < .40 * nearFuel * power) {
        flake.heat = .71 + .29 * random();
        flake.vy += .48 * power;
      }
      lifted++;
      dirty = true;
    }
    // Eject dust only when a real moving contact sweeps some loose material.
    // A shared budget prevents a resting contact manifold from emitting a cloud.
    if (!reducedMotion && lifted && power > .13 && puffBudget >= 1 && puffs.length < maxPuffs) {
      puffBudget -= 1;
      puffs.push({
        x: x + (random() - .5) * .10, y: clamp(y + .024, .04, .25), z: z + (random() - .5) * .10,
        vx: dragX * power * .25, vy: .14 + .18 * random(), vz: dragZ * power * .25,
        diameter: .067 + .062 * power, tone: random(), angle: random() * 6.28,
        age: 0, life: .52 + .38 * random(), opacity: .52 + .42 * power
      });
      dirty = true;
    }
  }

  function advance(dt) {
    if (!(dt > 0 && Number.isFinite(dt))) return;
    dt = Math.min(.12, dt);
    clock += dt;
    puffBudget = Math.min(2, puffBudget + dt * 5);
    if (reducedMotion) return;
    const steps = Math.ceil(dt * 75);
    const h = dt / steps;
    for (const f of flakes) {
      if (f.heat > 0) {
        f.heat = Math.max(0, f.heat - dt * .94);
        dirty = true;
      }
      if (f.resting) continue;
      dirty = true;
      const floor = .15 * f.diameter;
      for (let i=0; i<steps && !f.resting; i++) {
        f.vy -= 4.8 * h;
        f.x += f.vx * h;
        f.y += f.vy * h;
        f.z += f.vz * h;
        f.angle += f.spin * h;
        if (f.y <= floor) {
          f.y = floor;
          f.vy = f.vy < -.36 ? -.17 * f.vy : 0;
          const friction = Math.exp(-14.8 * h);
          f.vx *= friction;
          f.vz *= friction;
          f.spin *= friction;
          if (Math.abs(f.vy) < .05 && Math.hypot(f.vx, f.vz) < .032) settle(f);
        } else {
          f.vx *= 1 - 1.35 * h;
          f.vz *= 1 - 1.35 * h;
        }
      }
    }
    for (let i=puffs.length-1; i>=0; i--) {
      const p = puffs[i];
      dirty = true;
      p.age += dt;
      if (p.age >= p.life) {
        puffs.splice(i,1);
        continue;
      }
      p.vy -= dt * .52;
      p.x += p.vx * dt;
      p.y = Math.max(.025, p.y + p.vy * dt);
      p.z += p.vz * dt;
      p.vx *= Math.exp(-2.1 * dt);
      p.vz *= Math.exp(-2.1 * dt);
    }
  }

  function setReducedMotion(value) {
    reducedMotion = Boolean(value);
    if (reducedMotion) {
      puffs.length = 0;
      for (const f of flakes) {
        settle(f);
        f.heat = 0;
      }
      dirty = true;
    }
  }

  function pack() {
    if (!dirty) return;
    count = 0;
    function append(p, diameter, heat, alpha, dust) {
      const k = count++ * stride;
      vertices[k] = p.x;
      vertices[k+1] = p.y;
      vertices[k+2] = p.z;
      vertices[k+3] = diameter;
      vertices[k+4] = p.angle;
      vertices[k+5] = p.tone;
      vertices[k+6] = heat;
      vertices[k+7] = alpha;
      vertices[k+8] = dust;
    }
    for (const f of flakes) append(f, f.diameter, f.heat, .48 + .37 * f.tone, 0);
    for (const p of puffs) {
      const u = p.age / p.life;
      const alpha = p.opacity * Math.min(1, p.age / .06) * (1-u) ** 1.7;
      append(p, p.diameter * (1 + 1.55 * u), 0, alpha, 1);
    }
    dirty = false;
  }
  return {
    disturb, advance, setReducedMotion,
    get vertices() { pack(); return vertices; },
    get count() { return flakes.length + puffs.length; }
  };
}

export const ashMotion = `
layout(location=0) in vec3 position;
layout(location=1) in vec3 shape;
layout(location=2) in vec3 appearance;
uniform vec2 viewport;
uniform float pixelRatio;
out vec3 ashAppearance;
out float ashAngle, ashTone, ashDistance;
void main() {
  gl_Position = project(position);
  float diameter = shape.x * viewport.y / (2.0 * frustum.y * gl_Position.w);
  gl_PointSize = clamp(diameter,1.7*pixelRatio,52.0*pixelRatio);
  ashAppearance = appearance;
  ashAngle = shape.y;
  ashTone = shape.z;
  ashDistance = length(position-eye);
}
`;

export const ashColour = `
uniform sampler2D depthMap;
uniform vec2 viewport;
in vec3 ashAppearance;
in float ashAngle, ashTone, ashDistance;
out vec4 colour;
void main() {
  vec2 uv = gl_FragCoord.xy/viewport;
  float space = rayDistance(texture(depthMap,uv).r,viewRay(uv))-ashDistance;
  if (space <= .002) discard;
  vec2 q = gl_PointCoord*2.0-1.0;
  float c = cos(ashAngle), s = sin(ashAngle);
  q = mat2(c,-s,s,c)*q;
  float a = ashAppearance.y * smoothstep(.002,.022,space);
  vec3 rgb;
  if (ashAppearance.z > .5) {
    float dist = length(vec2(q.x+.17*q.y,1.16*q.y));
    dist += .078*sin(5.3*q.x+12.0*ashTone)*sin(4.0*q.y+3.8*ashTone);
    a *= .23*(1.0-smoothstep(.08,.95,dist));
    rgb = mix(vec3(.33,.29,.25),vec3(.58,.52,.46),ashTone);
  } else {
    float flake = abs(q.x+.19*q.y)/(.38+.21*ashTone)+abs(q.y-.06)/.86;
    float aa = clamp(fwidth(flake)*.55,.07,.75);
    a *= 1.0-smoothstep(1.0-aa,1.0+aa,flake);
    vec3 ash = mix(vec3(.24,.20,.17),vec3(.67,.63,.58),ashTone);
    vec3 ember = mix(vec3(.83,.18,.026),vec3(1.0,.72,.15),max(0.0,1.0-flake));
    rgb = mix(ash,ember,ashAppearance.x);
  }
  colour = vec4(rgb*a,a);
}
`;
