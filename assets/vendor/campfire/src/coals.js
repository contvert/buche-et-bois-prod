// Split, blistered charcoal with a bed of smaller burnt splinters between the billets.
export function buildCoals(collectLoose) {
  let state = 589023;
  function random() {
    state = (Math.imul(state, 1664525) + 1013904223) >>> 0;
    return state / 4294967296;
  }
  const fixed = [], loose = [];
  let vertices = fixed, looseCount = 0;
  function triangle(a, b, c, seed, material = 3) {
    const u = b.map((v, i) => v - a[i]);
    const v = c.map((s, i) => s - a[i]);
    const normal = [u[1]*v[2]-u[2]*v[1], u[2]*v[0]-u[0]*v[2], u[0]*v[1]-u[1]*v[0]];
    const length = Math.hypot(...normal);
    if (length < .00001) return;
    for (const p of [a, b, c]) vertices.push(...p, ...normal.map(x => x/length), ...p, material, seed, 0, 0);
  }
  for (let i = 0; i < 150; i++) {
    const angle = random() * Math.PI * 2;
    const r = Math.sqrt(random());
    const x = 1.21 * r * Math.cos(angle);
    const z = .65 * r * Math.sin(angle) + .015;
    const length = .045 + .18 * random() * (1.2 - .45*r);
    const width = length * (.32 + .42 * random());
    const height = width * (.6 + .55*random());
    const tilt = random() * 6.28;
    const ct = Math.cos(tilt), st = Math.sin(tilt);
    const lower = [], middle = [], upper = [];
    const seed = random() * 47;
    const floor = .006 + .13 * (1-r*r) * random();
    for (let j = 0; j < 7; j++) {
      const theta = (j + random()*.32) * 2*Math.PI/7;
      const a = length * Math.cos(theta) * (.83 + .30*random());
      const b = width * Math.sin(theta) * (.85 + .26*random());
      const dx = a*ct - b*st, dz = a*st + b*ct;
      lower.push([x+dx*.76, floor, z+dz*.76]);
      middle.push([x+dx, floor+height*(.24+.25*random()), z+dz]);
      const top = .55 + random()*.37;
      upper.push([x+dx*top, floor+height*(.75+.24*random()), z+dz*top]);
    }
    const movable = collectLoose && looseCount<44 && r>.34 && z>-.18;
    vertices = movable ? loose : fixed;
    const start = vertices.length/13;
    const peak = [x + .07*length, floor+height*1.15, z-.1*width];
    for (let j = 0; j < 7; j++) {
      const k = (j+1)%7;
      triangle(lower[j], middle[j], lower[k], seed);
      triangle(lower[k], middle[j], middle[k], seed);
      triangle(middle[j], upper[j], middle[k], seed);
      triangle(middle[k], upper[j], upper[k], seed);
      triangle(upper[j], peak, upper[k], seed);
    }
    if (movable) {
      looseCount++;
      collectLoose({start,count:vertices.length/13-start,center:[x,floor+.46*height,z],
        radius:width,halfExtents:[length*.88,height*.46,width*.86],yaw:-tilt});
    }
  }
  vertices = fixed;
  // A low, uneven bed fills the gaps below the loose charcoal. Its outer edge
  // tapers to ash at ground level, while the mound rises beneath the crossed logs.
  let inner = Array(64).fill([0,.15,.03]);
  for (let ring = 1; ring <= 15; ring++) {
    const r = ring/15;
    const outer = Array.from({length:64}, (_, i) => {
      const a = Math.PI*2*i/64;
      const rim = 1+.041*Math.sin(a*9.0)+.035*Math.cos(a*17.0);
      return [1.08*r*rim*Math.cos(a),.004+(1-r*r)*(.075+.076*random()),.03+.65*r*rim*Math.sin(a)];
    });
    for (let i=0; i<outer.length; i++) {
      const next = (i+1)%outer.length;
      triangle(inner[i],outer[next],outer[i],4.17,4);
      if (ring>1) triangle(inner[i],inner[next],outer[next],4.17,4);
    }
    inner = outer;
  }
  const result = new Float32Array(loose.length+fixed.length);
  result.set(loose);
  result.set(fixed,loose.length);
  return result;
}
