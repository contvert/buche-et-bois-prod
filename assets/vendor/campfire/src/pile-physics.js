import {
  Body, ConvexPolyhedron, GSSolver, Plane, PointToPointConstraint,
  Quaternion, RaycastResult, SAPBroadphase, Vec3, World,
} from './vendor/cannon-es.js';

const LOG = 1, COAL = 2, ROOM = 4;
const FIXED_STEP = 1 / 90;
const axisX = new Vec3(1, 0, 0);
const axisY = new Vec3(0, 1, 0);
const axisZ = new Vec3(0, 0, 1);

function coordinates(v) {
  return [v.x, v.y, v.z];
}

function vector(p) {
  return new Vec3(p[0], p[1], p[2]);
}

function finitePoint(p) {
  return p?.length === 3 && p.every(Number.isFinite);
}

// Rotate the collision hull into its long-axis frame so that its inertia
// follows the split, even when the billet starts at an angle to every world axis.
function logShape(billet) {
  const points = billet.hull.map(vector);
  const centre = new Vec3();
  for (const p of points) centre.vadd(p, centre);
  centre.scale(1 / points.length, centre);
  let longest = 0;
  const axis = new Vec3(1, 0, 0);
  for (let i = 0; i < points.length; i++) {
    for (let j = i + 1; j < points.length; j++) {
      const d = points[i].distanceSquared(points[j]);
      if (d > longest) {
        longest = d;
        points[j].vsub(points[i], axis);
      }
    }
  }
  axis.normalize();
  const orientation = new Quaternion().setFromVectors(axisX, axis);
  const inverse = orientation.conjugate();
  const vertices = points.map(p => inverse.vmult(p.vsub(centre)));
  const faces = billet.faces.map(indices => {
    const [a,b,c] = indices.map(i => vertices[i]);
    const normal = b.vsub(a).cross(c.vsub(a));
    return normal.dot(a) < 0 ? [...indices].reverse() : [...indices];
  });
  const shape = new ConvexPolyhedron({vertices, faces});
  // Tetrahedra from the interior origin give a volume independent of pose.
  let volume = 0;
  for (const face of faces) {
    for (let i = 1; i + 1 < face.length; i++) {
      volume += vertices[face[0]].dot(vertices[face[i]].cross(vertices[face[i+1]])) / 6;
    }
  }
  return {centre, orientation, shape, mass: Math.max(.34, Math.min(5.4, volume * 20))};
}

function coalShape(chunk) {
  const [x,y,z] = chunk.halfExtents;
  const orientation = new Quaternion().setFromAxisAngle(axisY, chunk.yaw);
  const outline = [[-.75,-1],[.64,-1],[1,-.47],[.94,.62],[.63,1],[-.64,.94],[-1,.43],[-.97,-.57]];
  const vertices = outline.map(([u,v]) => new Vec3(.84*x*u,-y,.84*z*v));
  vertices.push(...outline.map(([u,v]) => new Vec3(x*u,y,z*v)));
  const count = outline.length;
  const bottom = outline.map((_,i) => i);
  const faces = [bottom,[...bottom].reverse().map(i => i+count)];
  for (let i=0; i<count; i++) {
    const j=(i+1)%count;
    faces.push([i,i+count,j+count,j]);
  }
  return {
    centre: vector(chunk.center), orientation, shape: new ConvexPolyhedron({vertices,faces}),
    mass: Math.max(.048, Math.min(.23, 8*x*y*z*19)),
  };
}

// Matrix maps world-space vertices of the staged mesh to its current pose.
// Its inverse maps current world samples back to the staged collision field.
function cachePose(item, matrices, inverseMatrices) {
  const body = item.body;
  const p = body.position, q = body.quaternion;
  if (p.x === item.lastPosition.x && p.y === item.lastPosition.y && p.z === item.lastPosition.z &&
      q.x === item.lastRotation.x && q.y === item.lastRotation.y && q.z === item.lastRotation.z && q.w === item.lastRotation.w) return false;
  item.lastPosition.copy(p);
  item.lastRotation.copy(q);
  q.mult(item.initialInverse, item.delta);
  const {x,y,z,w} = item.delta;
  const xx = x*x, xy = x*y, xz = x*z, yy = y*y, yz = y*z, zz = z*z;
  const m00 = 1-2*(yy+zz), m01 = 2*(xy-z*w), m02 = 2*(xz+y*w);
  const m10 = 2*(xy+z*w), m11 = 1-2*(xx+zz), m12 = 2*(yz-x*w);
  const m20 = 2*(xz-y*w), m21 = 2*(yz+x*w), m22 = 1-2*(xx+yy);
  const o = item.initialCentre;
  const tx = p.x-(m00*o.x+m01*o.y+m02*o.z);
  const ty = p.y-(m10*o.x+m11*o.y+m12*o.z);
  const tz = p.z-(m20*o.x+m21*o.y+m22*o.z);
  const offset = item.index*16;
  matrices.set([m00,m10,m20,0, m01,m11,m21,0, m02,m12,m22,0, tx,ty,tz,1], offset);
  if (inverseMatrices) {
    inverseMatrices.set([
      m00,m01,m02,0, m10,m11,m12,0, m20,m21,m22,0,
      -(m00*tx+m10*ty+m20*tz), -(m01*tx+m11*ty+m21*tz), -(m02*tx+m12*ty+m22*tz),1,
    ], offset);
  }
  return true;
}

export function createPile(billets, chunks, onDisturb) {
  const world = new World({gravity: new Vec3(0,-9.81,0), allowSleep: true});
  world.broadphase = new SAPBroadphase(world);
  const solver = new GSSolver();
  solver.iterations = 15;
  solver.tolerance = .00015;
  world.solver = solver;
  Object.assign(world.defaultContactMaterial, {
    friction: .66, restitution: .012, contactEquationStiffness: 65000, contactEquationRelaxation: 8,
    frictionEquationStiffness: 55000, frictionEquationRelaxation: 6,
  });
  const pieces = new Map();
  const logMatrices = new Float32Array(billets.length*16);
  const logInverseMatrices = new Float32Array(logMatrices.length);
  const coalMatrices = new Float32Array(chunks.length*16);
  const walls = [];
  function boundary(origin, inward) {
    const body = new Body({mass:0, shape:new Plane(), position:vector(origin), collisionFilterGroup:ROOM,
      collisionFilterMask:LOG|COAL});
    const normal = vector(inward);
    normal.normalize();
    body.quaternion.setFromVectors(axisZ, normal);
    world.addBody(body);
    walls.push(body);
    return body;
  }
  const floor = boundary([0,-.003,0],[0,1,0]);
  boundary([-1.64,0,0],[1,0,-.15]);
  boundary([1.66,0,0],[-1,0,-.19]);
  boundary([0,0,-1.12],[0,0,1]);
  boundary([0,0,1.16],[0,0,-1]);
  boundary([0,2.63,0],[0,-1,-.20]);

  function addPart(description, index, group, matrices, inverseMatrices) {
    const {centre, orientation, shape, mass} = description;
    const body = new Body({mass, shape, position:centre, quaternion:orientation,
      collisionFilterGroup:group, collisionFilterMask:ROOM|LOG|COAL,
      linearDamping:group === COAL ? .25 : .11, angularDamping:group === COAL ? .47 : .29,
      allowSleep:true, sleepSpeedLimit:group === COAL ? .19 : .085, sleepTimeLimit:.45});
    world.addBody(body);
    body.sleep();
    const item = {body, group, index, initialCentre:centre.clone(), initialInverse:orientation.conjugate(),
      delta:new Quaternion(), lastPosition:new Vec3(Infinity,0,0), lastRotation:new Quaternion(),
      restPosition:centre.clone(), restRotation:orientation.clone(), supportedAt:-1, radius:shape.boundingSphereRadius};
    pieces.set(body, item);
    cachePose(item, matrices, inverseMatrices);
    return item;
  }
  const logs = billets.map((b,i) => addPart(logShape(b), i, LOG, logMatrices, logInverseMatrices));
  const coals = chunks.map((chunk,index) => {
    const part = addPart(coalShape(chunk), index, COAL, coalMatrices);
    part.radius = Math.hypot(...chunk.halfExtents);
    part.supported = false;
    part.restTime = 0;
    return part;
  });

  // The handle has no collider. The constraint acts at the actual grab point,
  // letting gravity turn the rest of the billet around it.
  const handle = new Body({type:Body.KINEMATIC, mass:0, collisionFilterGroup:0, collisionFilterMask:0});
  world.addBody(handle);
  const target = new Vec3(), movement = new Vec3(), localGrab = new Vec3();
  const hit = new RaycastResult();
  let held = null, joint = null, accumulator = 0, disturbed = false;
  let age = 0, nextEmission = 0, strongest = null, quietTime = 0;
  const pairTimes = new Map();

  function touch(a,b) {
    if (a.aabbNeedsUpdate) a.updateAABB();
    if (b.aabbNeedsUpdate) b.updateAABB();
    const lowA=a.aabb.lowerBound, highA=a.aabb.upperBound, lowB=b.aabb.lowerBound, highB=b.aabb.upperBound;
    const margin=.035;
    return lowA.x<highB.x+margin && highA.x+margin>lowB.x && lowA.y<highB.y+margin &&
      highA.y+margin>lowB.y && lowA.z<highB.z+margin && highA.z+margin>lowB.z;
  }
  function wakeSupports(body) {
    const visited = new Set([body]);
    const queue = [body];
    while (queue.length) {
      const moving = queue.pop();
      moving.wakeUp();
      for (const part of logs) {
        if (visited.has(part.body) || !touch(moving,part.body)) continue;
        visited.add(part.body);
        part.body.wakeUp();
        if (part.body.position.y>=moving.position.y-.04) queue.push(part.body);
      }
      for (const coal of coals) if (touch(moving,coal.body)) coal.body.wakeUp();
    }
  }

  function pick(origin, ray) {
    if (!finitePoint(origin) || !finitePoint(ray)) return null;
    const start = vector(origin);
    const end = vector(ray).scale(24);
    end.vadd(start,end);
    hit.reset();
    if (!world.raycastClosest(start,end,{collisionFilterMask:LOG|COAL, skipBackfaces:true},hit)) return null;
    const item = pieces.get(hit.body);
    return item?.group === LOG ? {index:item.index, point:coordinates(hit.hitPointWorld), distance:hit.distance} : null;
  }
  function release() {
    if (!joint) return false;
    world.removeConstraint(joint);
    held.wakeUp();
    held = null;
    joint = null;
    handle.velocity.setZero();
    return true;
  }
  function grab(index, point) {
    if (!logs[index] || !finitePoint(point)) return false;
    release();
    held = logs[index].body;
    disturbed = true;
    quietTime = 0;
    wakeSupports(held);
    target.copy(vector(point));
    handle.position.copy(target);
    handle.velocity.setZero();
    held.pointToLocalFrame(target,localGrab);
    joint = new PointToPointConstraint(held,localGrab,handle,new Vec3(),held.mass*66);
    world.addConstraint(joint);
    return true;
  }
  function drag(point) {
    if (!held || !finitePoint(point)) return false;
    target.set(Math.max(-1.58,Math.min(1.60,point[0])),Math.max(.025,Math.min(2.52,point[1])),
      Math.max(-1.08,Math.min(1.11,point[2])));
    held.wakeUp();
    return true;
  }

  const va = new Vec3(), vb = new Vec3(), atA = new Vec3(), atB = new Vec3();
  function contactCandidate(c) {
    if (!onDisturb || age < nextEmission) return;
    const a=c.bi, b=c.bj;
    const loose = a.collisionFilterGroup===COAL || b.collisionFilterGroup===COAL;
    if (!loose && a!==floor && b!==floor) return;
    if (a.sleepState===Body.SLEEPING && b.sleepState===Body.SLEEPING) return;
    a.position.vadd(c.ri,atA);
    b.position.vadd(c.rj,atB);
    const x=(atA.x+atB.x)*.5, y=(atA.y+atB.y)*.5, z=(atA.z+atB.z)*.5;
    if (y>.54 || (!loose && x*x/.99 + z*z/.51 > 1.0)) return;
    const id = Math.min(a.id,b.id)+','+Math.max(a.id,b.id);
    if ((pairTimes.get(id) ?? -1) > age) return;
    a.getVelocityAtWorldPoint(atA,va);
    b.getVelocityAtWorldPoint(atB,vb);
    va.vsub(vb,movement);
    const speed = movement.length();
    if (speed < .31 || (strongest && speed <= strongest.speed)) return;
    const impulse = va.lengthSquared() >= vb.lengthSquared() ? va : vb;
    strongest = {point:[x,y,z],velocity:coordinates(impulse),speed,id};
  }
  function newContact(event) { contactCandidate(event.contact); }
  if (onDisturb) for (const body of pieces.keys()) body.addEventListener('collide',newContact);

  function active() {
    if (held) return true;
    if (disturbed) for (const body of pieces.keys()) if (body.sleepState!==Body.SLEEPING) return true;
    return false;
  }
  function limitSpeed(v, maximum) {
    const length = v.length();
    if (length > maximum) v.scale(maximum/length,v);
  }
  function settleChips() {
    for (const chip of coals) chip.supported = false;
    for (const contact of world.contacts) {
      const ny = contact.ni.y;
      if (Math.abs(ny) < .40) continue;
      const piece = pieces.get(ny>0 ? contact.bj : contact.bi);
      if (!piece || piece.body.sleepState === Body.SLEEPING) continue;
      const support = ny>0 ? contact.bi : contact.bj;
      if (support === held || support.velocity.lengthSquared() > .14*.14) continue;
      piece.supportedAt = age;
      if (piece.group === COAL) piece.supported = true;
    }
    for (const chip of coals) {
      const body = chip.body;
      const surfaceSpeed = body.angularVelocity.length()*chip.radius;
      if (!chip.supported || body.velocity.lengthSquared() > .23*.23 || surfaceSpeed > .65) {
        chip.restTime = 0;
        continue;
      }
      // Flaky charcoal loses energy as its bevels turn against a supporting
      // surface. A small chip can have appreciable angular speed while its
      // rim is barely moving, so settle on surface speed, not radians/second.
      body.angularVelocity.scale(Math.exp(-10*FIXED_STEP),body.angularVelocity);
      body.velocity.scale(Math.exp(-3.8*FIXED_STEP),body.velocity);
      if (surfaceSpeed < .063 && body.velocity.lengthSquared() < .044*.044) {
        chip.restTime += FIXED_STEP;
        if (chip.restTime > .41) body.sleep();
      } else {
        chip.restTime = 0;
      }
    }
  }
  function settleStack() {
    if (held) return;
    // Touching chips can wake each other on solver impulses even when the
    // supported stack has stopped moving. Measure displacement over an
    // entire rest interval before sleeping those bodies together.
    if (quietTime === 0) {
      for (const item of pieces.values()) {
        item.restPosition.copy(item.body.position);
        item.restRotation.copy(item.body.quaternion);
      }
    }
    for (const item of pieces.values()) {
      const b = item.body;
      if (b.sleepState === Body.SLEEPING) continue;
      const q=b.quaternion, r=item.restRotation;
      const cosine = q.x*r.x + q.y*r.y + q.z*r.z + q.w*r.w;
      const tipShiftSquared = 4*item.radius*item.radius*Math.max(0,1-cosine*cosine);
      if (age-item.supportedAt > .14 || b.position.distanceSquared(item.restPosition) > .023*.023 ||
          tipShiftSquared > .031*.031) {
        quietTime = 0;
        return;
      }
    }
    quietTime += FIXED_STEP;
    if (quietTime > .62) {
      for (const body of pieces.keys()) body.sleep();
      quietTime = 0;
    }
  }
  function step(delta) {
    if (!disturbed || !(delta>0) || !Number.isFinite(delta)) return false;
    if (!active()) {
      accumulator=0;
      return false;
    }
    accumulator = Math.min(accumulator+delta,FIXED_STEP*6);
    while (accumulator+1e-10 >= FIXED_STEP) {
      accumulator -= FIXED_STEP;
      age += FIXED_STEP;
      if (held) {
        target.vsub(handle.position,movement);
        const distance = movement.length();
        movement.scale(Math.min(1/FIXED_STEP,3.8/Math.max(distance,.00001)),handle.velocity);
      }
      strongest = null;
      world.step(FIXED_STEP);
      settleChips();
      settleStack();
      // Coarse staged hulls can overlap slightly when a support first wakes.
      // Bound corrective velocities, also keeping fast pointer throws contained.
      for (const item of pieces.values()) {
        if (item.body.sleepState===Body.SLEEPING) continue;
        limitSpeed(item.body.velocity, Math.min(4.15,1.25+age*13));
        limitSpeed(item.body.angularVelocity, item.group===LOG ? 5.5 : 12);
      }
      if (onDisturb && age>=nextEmission) {
        for (const c of world.contacts) contactCandidate(c);
        if (strongest) {
          nextEmission = age+.072;
          pairTimes.set(strongest.id,age+.19);
          onDisturb(strongest.point,strongest.velocity,Math.min(1,(strongest.speed-.18)/1.8));
        }
      }
    }
    let changed=false;
    for (const part of logs) if (cachePose(part,logMatrices,logInverseMatrices)) changed=true;
    for (const part of coals) if (cachePose(part,coalMatrices)) changed=true;
    return changed;
  }
  function center(index) {
    return logs[index] ? coordinates(logs[index].body.position) : null;
  }
  function destroy() {
    release();
    for (const body of pieces.keys()) {
      if (onDisturb) body.removeEventListener('collide',newContact);
      world.removeBody(body);
    }
    for (const wall of walls) world.removeBody(wall);
    world.removeBody(handle);
    pieces.clear();
    disturbed=false;
  }
  return {
    pick, grab, drag, release, step, center, destroy,
    logMatrices, logInverseMatrices, coalMatrices,
    get active() { return active(); },
    get anchor() { return held ? coordinates(held.pointToWorldFrame(localGrab)) : null; },
  };
}
