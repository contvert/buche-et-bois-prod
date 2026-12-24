export const GRID = [80, 96, 24];
export const MIN = [-1.52, 0, -1.12];
export const MAX = [1.52, 2.95, 1.04];

const spacing = GRID.map((n, axis) => (MAX[axis] - MIN[axis]) / n);
const padding = spacing.map(step => Math.ceil(.4 / step) + 1);

// Each solid voxel is a box, so its nearest point along an axis is either the
// query coordinate itself or a face half a cell away from the voxel centre.
// Find the lower envelope of the squared distances from those faces in O(n).
function squaredDistance(mask, target, size) {
  const count = mask.length;
  const stride = [1, size[0], size[0] * size[1]];
  const field = new Float32Array(count);
  for (let i = 0; i < count; i++) field[i] = mask[i] === target ? 0 : Infinity;
  const longest = Math.max(...size);
  const centres = new Float64Array(longest);
  const costs = new Float64Array(longest);
  const starts = new Float64Array(longest);
  const line = new Float32Array(longest);
  for (let axis = 0; axis < 3; axis++) {
    const n = size[axis], step = stride[axis], scale = spacing[axis] ** 2;
    for (let block = 0; block < count; block += n * step) {
      for (let lane = 0; lane < step; lane++) {
        const start = block + lane;
        for (let j = 0; j < n; j++) line[j] = field[start + j * step];
        let last = -1;
        for (let j = 1; j < n; j++) {
          const cost = Math.min(line[j - 1], line[j]);
          if (!Number.isFinite(cost)) continue;
          const centre = j - .5;
          let cut = -Infinity;
          while (last >= 0) {
            const prev = centres[last];
            cut = (centre + prev) * .5 + (cost - costs[last]) / (2 * scale * (centre - prev));
            if (cut > starts[last]) break;
            last--;
          }
          last++;
          centres[last] = centre;
          costs[last] = cost;
          starts[last] = last ? cut : -Infinity;
        }
        if (last < 0) continue;
        let closest = 0;
        for (let j = 0; j < n; j++) {
          while (closest < last && starts[closest + 1] <= j) closest++;
          const delta = j - centres[closest];
          field[start + j * step] = Math.min(line[j], costs[closest] + delta * delta * scale);
        }
      }
    }
  }
  return field;
}

function edge(a, b, x, y) {
  return (b[0] - a[0]) * (y - a[1]) - (b[1] - a[1]) * (x - a[0]);
}

function includeEdge(a, b) {
  return b[1] > a[1] || (b[1] === a[1] && b[0] < a[0]);
}

function encode(value) {
  return Math.round(255 * Math.max(0, Math.min(1, value)));
}

function distanceField(solid, size) {
  const [nx, ny, nz] = size;
  const count = solid.length;
  const stride = [1, nx, nx * ny];
  const distance = squaredDistance(solid, 1, size);
  const toAir = squaredDistance(solid, 0, size);
  for (let i = 0; i < count; i++) {
    distance[i] = solid[i] ? -Math.sqrt(toAir[i]) : Math.sqrt(distance[i]);
  }
  function gradient(i, position, axis) {
    const lo = position > 0 ? -1 : 0;
    const hi = position + 1 < size[axis] ? 1 : 0;
    return (distance[i + hi * stride[axis]] - distance[i + lo * stride[axis]]) / ((hi - lo) * spacing[axis]);
  }
  const rgba = new Uint8Array(count * 4);
  for (let z = 0; z < nz; z++) {
    for (let y = 0; y < ny; y++) {
      for (let x = 0; x < nx; x++) {
        const i = x + y * nx + z * stride[2];
        const dx = gradient(i, x, 0), dy = gradient(i, y, 1), dz = gradient(i, z, 2);
        const length = Math.sqrt(dx * dx + dy * dy + dz * dz);
        rgba[4 * i] = encode(.5 + distance[i] / .8);
        rgba[4 * i + 1] = encode(.5 + (length > 0 ? dx / length : 0) * .5);
        rgba[4 * i + 2] = encode(.5 + (length > 0 ? dy / length : 1) * .5);
        rgba[4 * i + 3] = encode(.5 + (length > 0 ? dz / length : 0) * .5);
      }
    }
  }
  return rgba;
}

// Copy occupied runs between grids which share the same world-space lattice.
// Offsets may be negative when a resting billet extends outside the gas box.
function unionMask(target, size, body, offset) {
  const [w, h, d] = body.size;
  const x0 = Math.max(0, -offset[0]), x1 = Math.min(w, size[0] - offset[0]);
  const y0 = Math.max(0, -offset[1]), y1 = Math.min(h, size[1] - offset[1]);
  const z0 = Math.max(0, -offset[2]), z1 = Math.min(d, size[2] - offset[2]);
  for (let z = z0; z < z1; z++) {
    for (let y = y0; y < y1; y++) {
      let dst = x0 + offset[0] + size[0] * (y + offset[1] + size[1] * (z + offset[2]));
      let src = x0 + w * (y + h * z);
      for (let x = x0; x < x1; x++) target[dst++] |= body.solid[src++];
    }
  }
}

function resolveCrossings(body) {
  if (body.solid) return;
  const size = body.max.map((value, axis) => value - body.min[axis] + 1);
  const [w, h, d] = size;
  const delta = new Int8Array(w * h * d);
  for (let i = 0; i < body.hits.length; i += 4) {
    const x = body.hits[i] - body.min[0];
    const y = body.hits[i + 1] - body.min[1];
    const z = body.hits[i + 2] - body.min[2];
    delta[x + w * (y + h * z)] += body.hits[i + 3];
  }
  for (let ray = 0; ray < w * h; ray++) {
    let winding = 0;
    for (let i = ray; i < delta.length; i += w * h) {
      winding += delta[i];
      delta[i] = winding !== 0 ? 1 : 0;
    }
  }
  body.size = size;
  body.solid = new Uint8Array(delta.buffer);
}

export function createWoodVolume() {
  const bodies = new Map();

  function addTriangle(a, b, c, seed) {
    let area = edge(a, b, c[0], c[1]);
    if (Math.abs(area) < 1e-12) return;
    const winding = Math.sign(area);
    if (area < 0) {
      [b, c] = [c, b];
      area = -area;
    }
    const x0 = Math.ceil((Math.min(a[0], b[0], c[0]) - MIN[0]) / spacing[0] - .5);
    const x1 = Math.floor((Math.max(a[0], b[0], c[0]) - MIN[0]) / spacing[0] - .5);
    const y0 = Math.ceil((Math.min(a[1], b[1], c[1]) - MIN[1]) / spacing[1] - .5);
    const y1 = Math.floor((Math.max(a[1], b[1], c[1]) - MIN[1]) / spacing[1] - .5);
    if (x0 > x1 || y0 > y1) return;
    const ab = includeEdge(a, b), bc = includeEdge(b, c), ca = includeEdge(c, a);
    for (let y = y0; y <= y1; y++) {
      const py = MIN[1] + (y + .5) * spacing[1];
      for (let x = x0; x <= x1; x++) {
        const px = MIN[0] + (x + .5) * spacing[0];
        const u = edge(b, c, px, py), v = edge(c, a, px, py), w = edge(a, b, px, py);
        if (u < 0 || (u === 0 && !bc) || v < 0 || (v === 0 && !ca) || w < 0 || (w === 0 && !ab)) continue;
        const surfaceZ = (a[2] * u + b[2] * v + c[2] * w) / area;
        const z = Math.ceil((surfaceZ - MIN[2]) / spacing[2] - .5);
        let body = bodies.get(seed);
        if (!body) {
          body = { hits: [], min: [x, y, z], max: [x, y, z] };
          bodies.set(seed, body);
        }
        body.solid = null;
        body.hits.push(x, y, z, winding);
        body.min[0] = Math.min(body.min[0], x);
        body.min[1] = Math.min(body.min[1], y);
        body.min[2] = Math.min(body.min[2], z);
        body.max[0] = Math.max(body.max[0], x);
        body.max[1] = Math.max(body.max[1], y);
        body.max[2] = Math.max(body.max[2], z);
      }
    }
  }

  function finish() {
    const solid = new Uint8Array(GRID[0] * GRID[1] * GRID[2]);
    for (const body of bodies.values()) {
      resolveCrossings(body);
      unionMask(solid, GRID, body, body.min);
    }
    return distanceField(solid, GRID);
  }

  function finishAtlas() {
    if (bodies.size < 1 || bodies.size > 8) throw new Error('Campfire needs one to eight solid billets.');
    const entries = Array.from(bodies.values());
    const sizes = entries.map(body => {
      resolveCrossings(body);
      return body.size.map((n, axis) => n + 2 * padding[axis]);
    });
    const tile = padding.map((_, axis) => Math.max(...sizes.map(size => size[axis])));
    const dimensions = tile.map(n => n * 2);
    const rgba = new Uint8Array(dimensions[0] * dimensions[1] * dimensions[2] * 4);
    const min = new Float32Array(entries.length * 3), max = new Float32Array(min.length);
    entries.forEach((body, slot) => {
      const [w, h, d] = sizes[slot];
      const solid = new Uint8Array(w * h * d);
      unionMask(solid, sizes[slot], body, padding);
      const field = distanceField(solid, sizes[slot]);
      const ox = (slot & 1) * tile[0], oy = ((slot >> 1) & 1) * tile[1], oz = (slot >> 2) * tile[2];
      for (let z = 0; z < d; z++) {
        for (let y = 0; y < h; y++) {
          const src = 4 * w * (y + h * z);
          const dst = 4 * (ox + dimensions[0] * (y + oy + dimensions[1] * (z + oz)));
          rgba.set(field.subarray(src, src + w * 4), dst);
        }
      }
      for (let axis = 0; axis < 3; axis++) {
        const lo = MIN[axis] + (body.min[axis] - padding[axis]) * spacing[axis];
        min[slot * 3 + axis] = lo;
        max[slot * 3 + axis] = lo + sizes[slot][axis] * spacing[axis];
      }
    });
    return { rgba, dimensions, min, max };
  }

  return { addTriangle, finish, finishAtlas };
}
