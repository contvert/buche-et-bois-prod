// Each section follows the pith, a split, a surviving arc of bark, and the
// neighbouring split. The endpoints describe the underside of the billet.
const billets = [
  { from: [-.50, .09, -.17], to: [.52, .13, -.27], radius: .176, opening: 155, roll: 55, nearSide: 1, seed: 8.61 },
  { from: [-.59, .014, .32], to: [.79, .034, -.12], radius: .15, opening: 143, roll: -30, nearSide: 1, seed: 2.31 },
  { from: [.21, .017, .55], to: [-.47, .07, -.61], radius: .126, opening: 127, roll: 102, nearSide: -1, seed: 6.24 },
  { from: [-1.42, .012, .50], to: [-.61, .22, -.74], radius: .29, opening: 128, roll: 132, nearSide: 1, seed: 1.73 },
  { from: [.98, .01, .22], to: [1.09, .011, -.80], radius: .28, opening: 138, roll: -116, nearSide: -1, seed: 9.57 },
  { from: [-1.25, .28, -.23], to: [1.15, .24, -.66], radius: .382, opening: 144, roll: 166, nearSide: 1, seed: 5.27 },
  { from: [1.24, .012, .74], to: [-.49, .65, -.85], radius: .369, opening: 148, roll: -20, nearSide: -1, seed: 3.41 },
  { from: [-.82, .016, .88], to: [.39, 1.22, -.76], radius: .424, opening: 161, roll: 9, nearSide: 1, seed: 7.89 }
];

const radians = Math.PI / 180;
const mix = (a, b, t) => a + (b - a) * t;
const sub = (a, b) => a.map((value, i) => value - b[i]);

function cross(a, b) {
  return [
    a[1] * b[2] - a[2] * b[1],
    a[2] * b[0] - a[0] * b[2],
    a[0] * b[1] - a[1] * b[0]
  ];
}

function unit(v) {
  const length = Math.hypot(...v) || 1;
  return v.map(value => value / length);
}

function appendBillet(output, { from, to, radius, opening, roll, nearSide, seed }, collectSolidTriangle, collectBody) {
  const firstVertex = output.length/13;
  const span = sub(to, from);
  const length = Math.hypot(...span);
  const axis = unit(span);
  const side = unit([-axis[2], 0, axis[0]]);
  const up = cross(side, axis);
  const half = opening * radians / 2;
  const join = nearSide * half * .40;
  const alongSteps = 44;
  const surfaces = [
    { kind: 'radial', a: -half, b: -half, steps: 12 },
    { kind: nearSide < 0 ? 'rift' : 'bark', a: -half, b: join, steps: nearSide < 0 ? 18 : 34 },
    { kind: nearSide > 0 ? 'rift' : 'bark', a: join, b: half, steps: nearSide > 0 ? 18 : 34 },
    { kind: 'radial', a: half, b: half, steps: 12 }
  ];

  function outer(u, angle) {
    const wander = angle + .036 * Math.sin(6.5 * u + seed + 2.7 * angle) + .021 * u;
    const taper = 1.05 - .11 * u + .027 * Math.sin(3.4 * u + seed);
    const furrows = .029 * Math.sin(19*wander + seed + .81*Math.sin(wander*4.6)) + .015*Math.sin(41*wander + 3*seed);
    const bite = .052 * Math.pow(Math.max(0, Math.sin(11 * angle + seed)), 9) * Math.pow(Math.abs(2 * u - 1), 5);
    const r = radius * taper * (1 + furrows - bite + .049 * Math.sin(4 * angle + seed));
    return [r * Math.cos(angle), r * Math.sin(angle)];
  }

  // One outer flank has split off along a chord, exposing fibres directly
  // alongside the curved bark. Neighbouring strips share the same edge.
  function profile(u, surface, f) {
    const { kind, a, b } = surface;
    if (kind === 'bark') return outer(u, mix(a, b, f));
    const start = kind === 'radial' && a < 0 ? [0, 0] : outer(u, a);
    const end = kind === 'radial' && a > 0 ? [0, 0] : outer(u, b);
    const [dy, dz] = sub(end, start);
    const width = Math.hypot(dy, dz);
    const wave = 2.9 * Math.sin(3 * u + seed) + .8 * Math.sin(7 * u + seed + 3 * f);
    const fibre = Math.sin(32 * f + wave + seed) + .47 * Math.sin(71 * f + wave + seed);
    const lift = radius * .024 * fibre * Math.sin(Math.PI * f);
    return [mix(start[0], end[0], f) + dz / width * lift, mix(start[1], end[1], f) - dy / width * lift];
  }

  function section(u, y, z) {
    const twist = roll * radians + .10 * (u - .5) + .048 * Math.sin(4 * u + seed);
    const c = Math.cos(twist);
    const s = Math.sin(twist);
    const dy = y - radius * .53;
    return [dy * c - z * s, dy * s + z * c];
  }

  const support = [0, 1].map(u => {
    let lowest = Infinity;
    for (const surface of surfaces) {
      for (let j = 0; j <= surface.steps; j++) {
        lowest = Math.min(lowest, section(u, ...profile(u, surface, j / surface.steps))[0]);
      }
    }
    return -lowest * up[1];
  });

  function vertex(u, y, z) {
    const [lift, width] = section(u, y, z);
    const end = u < .5 ? -1 : 1;
    const endWeight = Math.pow(Math.abs(2 * u - 1), 8);
    const radial = Math.min(1, Math.hypot(y, z) / radius);
    const looseFibre = Math.pow(Math.max(0, Math.sin(103 * z + 51 * y + seed)), 7);
    const cut = .005 * Math.sin(65 * y + 43 * z + seed) + .003 * Math.sin(146 * z - 74 * y + seed);
    // The buck cut crosses the split on a steeper plane than its leaning axis.
    const cutLean = (axis[1] / Math.hypot(axis[0],axis[2]) + .14) * lift;
    const crossCut = -.22 * side[2] / (axis[2] || 1) * width;
    const sawAngle = cutLean + (Math.abs(axis[2]) > .55 ? crossCut : 0);
    const x = length * u + endWeight * (sawAngle + end*(.052*y - .059*z + cut + .033*radial**3*looseFibre));
    const world = from.map((value, i) => value + axis[i] * x + up[i] * lift + side[i] * width);
    world[1] += mix(support[0], support[1], u) + .009 * Math.sin(Math.PI * u);
    return { world, local: [x - length / 2, y, z] };
  }

  let faceKind;
  function write(point, normal, material) {
    const [, y, z] = point.local;
    const across = faceKind === 'radial' ? Math.hypot(y, z) : Math.atan2(z, y)*radius;
    output.push(...point.world, ...normal, ...point.local, material, seed, across, radius);
  }

  function flatTriangle(a, b, c, material) {
    const normal = unit(cross(sub(b.world, a.world), sub(c.world, a.world)));
    for (const point of [a, b, c]) write(point, normal, material);
  }

  let randomState = Math.round(seed * 1e6);
  function random() {
    randomState = (Math.imul(randomState, 1664525) + 1013904223) >>> 0;
    return randomState / 4294967296;
  }

  function raisedScales(surface, material) {
    const bark = material === 1;
    const alongCount = bark ? 10 : 6;
    const lanes = bark ? 8 : 5;
    const outline = [[-.49, -.22], [-.33, -.46], [.22, -.5], [.5, -.14], [.39, .34], [.04, .50], [-.41, .32]];
    const sample = (u, f) => vertex(u, ...profile(u, surface, f));
    for (let lane = 0; lane < lanes; lane++) {
      for (let i = 0; i < alongCount; i++) {
        if (random() < (bark ? .22 : .62)) continue;
        const u = .06 + .88 * (i + random()) / alongCount;
        const f = .046 + .90 * (lane + random()) / lanes;
        const along = (bark ? .024 : .042) + random() * .085;
        const across = (bark ? .025 : .01) + random() * (bark ? .045 : .022);
        const height = radius * (bark ? .018 + .032 * random() : .007 + .024 * random());
        const tangent = sub(sample(u + .004, f).world, sample(u - .004, f).world);
        const acrossGrain = sub(sample(u, f + .005).world, sample(u, f - .005).world);
        const normal = unit(cross(acrossGrain, tangent));
        function offset(point, amount) {
          return { local: point.local, world: point.world.map((v, k) => v + normal[k] * amount) };
        }
        const base = [];
        const edge = [];
        for (const [x, y] of outline) {
          const point = sample(u + along * x, f + across * y * (.72 + .5 * random()));
          base.push(offset(point, -.0035));
          edge.push(offset(point, height * (.12 + (x + .5) * .7) - .001));
        }
        const ridge = offset(sample(u + .12 * along, f), height);
        for (let j = 0; j < edge.length; j++) {
          const next = (j + 1) % edge.length;
          flatTriangle(ridge, edge[next], edge[j], material);
          flatTriangle(edge[j], edge[next], base[next], material);
          flatTriangle(edge[j], base[next], base[j], material);
        }
      }
    }
  }

  for (const surface of surfaces) {
    faceKind = surface.kind;
    const steps = surface.steps;
    const material = surface.kind === 'bark' ? 1 : 0;
    const grid = [];
    for (let i = 0; i <= alongSteps; i++) {
      const u = i / alongSteps;
      const ring = [];
      for (let j = 0; j <= steps; j++) ring.push(vertex(u, ...profile(u, surface, j / steps)));
      grid.push(ring);
    }
    for (let i = 0; i <= alongSteps; i++) {
      for (let j = 0; j <= steps; j++) {
        const around = sub(grid[i][Math.min(j + 1, steps)].world, grid[i][Math.max(j - 1, 0)].world);
        const along = sub(grid[Math.min(i + 1, alongSteps)][j].world, grid[Math.max(i - 1, 0)][j].world);
        grid[i][j].normal = unit(cross(around, along));
      }
    }
    for (let i = 0; i < alongSteps; i++) {
      for (let j = 0; j < steps; j++) {
        const a = grid[i][j], b = grid[i][j + 1], c = grid[i + 1][j + 1], d = grid[i + 1][j];
        collectSolidTriangle?.(a.world, b.world, c.world, seed);
        collectSolidTriangle?.(a.world, c.world, d.world, seed);
        for (const p of [a, b, c, a, c, d]) write(p, p.normal, material);
      }
    }
    raisedScales(surface, material);
  }

  for (const u of [0, 1]) {
    const rim = [];
    for (const surface of surfaces) {
      for (let j = 0; j < surface.steps; j++) rim.push(profile(u, surface, j / surface.steps));
    }
    const hub = [.45 * radius, 0];
    function capPoint(y, z) {
      const point = vertex(u, y, z);
      const dy = sub(vertex(u, y + .010, z).world, vertex(u, y - .010, z).world);
      const dz = sub(vertex(u, y, z + .010).world, vertex(u, y, z - .010).world);
      point.normal = unit(u ? cross(dy, dz) : cross(dz, dy));
      return point;
    }
    function capTriangle(a, b, c) {
      const [first, second, third] = u ? [a, b, c] : [a, c, b];
      collectSolidTriangle?.(first.world, second.world, third.world, seed);
      for (const p of [first, second, third]) write(p, p.normal, 2);
    }
    const center = capPoint(...hub);
    let inner;
    for (let k = 1; k <= 9; k++) {
      const outerRing = rim.map(([y, z]) => capPoint(mix(hub[0], y, k / 9), mix(hub[1], z, k / 9)));
      for (let j = 0; j < rim.length; j++) {
        const next = (j + 1) % rim.length;
        if (!inner) capTriangle(center, outerRing[j], outerRing[next]);
        else {
          capTriangle(inner[j], outerRing[j], outerRing[next]);
          capTriangle(inner[j], outerRing[next], inner[next]);
        }
      }
      inner = outerRing;
    }
  }
  if (collectBody) {
    // A convex cross-section through the mesh makes the split face stable on
    // the floor and lets the bark side roll. The small inset excludes loose fibres.
    const points = [[0,0]];
    for (const surface of surfaces) {
      if (surface.kind === 'radial') continue;
      for (let j = 0; j <= 5; j++) points.push(profile(.5,surface,j/5));
    }
    points.sort((a,b) => a[0]-b[0] || a[1]-b[1]);
    function edge(points) {
      const chain = [];
      for (const p of points) {
        while (chain.length>=2) {
          const a = chain.at(-2), b = chain.at(-1);
          if ((b[0]-a[0])*(p[1]-a[1])-(b[1]-a[1])*(p[0]-a[0]) > .00001) break;
          chain.pop();
        }
        chain.push(p);
      }
      return chain.slice(0,-1);
    }
    const outline = [...edge(points),...edge(points.reverse())];
    const hull = [];
    for (const end of [-1,1]) {
      for (const [y,z] of outline) {
        const mid = vertex(.5,y*.96,z*.96).world;
        hull.push(mid.map((v,k) => v+end*axis[k]*length*.47));
      }
    }
    const n = outline.length;
    const indices = outline.map((_,i) => i);
    const faces = [indices.slice().reverse(),indices.map(i=>i+n)];
    for (let i=0; i<n; i++) {
      const j = (i+1)%n;
      faces.push([i,j,j+n,i+n]);
    }
    collectBody({start:firstVertex,count:output.length/13-firstVertex,hull,faces});
  }
}

export function buildLogs(collectSolidTriangle,collectBody) {
  const vertices = [];
  for (const billet of billets) appendBillet(vertices, billet, collectSolidTriangle,collectBody);
  return new Float32Array(vertices);
}
