export const transportShader = `
float fireHash(float k) {
  return fract(sin(k*91.137+18.73)*4381.925);
}

float fireNoise(float value) {
  float low = floor(value);
  float f = fract(value);
  return mix(fireHash(low),fireHash(low+1.0),f*f*(3.0-2.0*f));
}

// Each roll travels with the rising gas. Its centre, spin and strength vary
// between parcels. The envelope closes smoothly before the next roll begins.
vec3 risingRoll(vec3 p, vec2 centre, vec2 axis, float spacing, float speed, float seed, float spin) {
  float phase = (p.y-clock*speed)/spacing + seed;
  float parcel = floor(phase);
  float t = fract(phase);
  float shape = fireHash(parcel+seed*29.73);
  centre += vec2((shape-.5)*.36,(fireHash(parcel*1.9+seed)-.5)*.31);
  vec2 offset = p.xz-centre;
  float side = dot(offset,axis);
  float axle = dot(offset,vec2(-axis.y,axis.x));
  float lift = (t-.5)*spacing;
  float radius = .19+.12*shape;
  float roll = exp(-side*side/(radius*radius)-axle*axle*6.5);
  float window = 4.0*t*(1.0-t);
  float sense = shape < .17 ? -.78 : 1.0;
  float weight = spin*sense*(5.8+2.6*shape)*roll*window*window;
  return vec3(-lift*axis.x,side,-lift*axis.y)*weight;
}

float mouth(vec2 p, vec2 centre, vec2 radius, float seed) {
  vec2 d = (p-centre)/radius;
  float slow = fireNoise(clock*1.37+seed);
  float quick = fireNoise(clock*3.31+seed*2.71);
  float pulse = smoothstep(.17,.82,.74*slow+.26*quick);
  return exp(-dot(d,d))*(.18+1.15*pulse);
}

vec4 stepGas(vec3 p) {
  vec4 wall = woodAt(p);
  float distance = (wall.r-.5)*.8;
  const float clearance = .009;
  if (distance <= clearance) return vec4(0,0,0,1);

  float scale = max(height,.18);
  float h = p.y/scale;
  vec4 here = gasAt(p);
  vec2 centre = vec2(-.10,-.30);
  vec2 radial = p.xz-centre;
  float chimney = exp(-dot(radial*vec2(1.53,1.43),radial*vec2(1.53,1.43)));
  float age = p.y/.99;
  vec2 draft = vec2(fireNoise(.75*clock-.53*age+1.55)-.5,
                    fireNoise(.63*clock-.47*age+17.0)-.5);
  vec3 velocity = vec3(0,1.03+.63*chimney+(.61+.72*chimney)*sqrt(here.g),0);
  velocity.xz = -.50*radial + draft*(.20+.69*smoothstep(.12,1.85,h));
  velocity += risingRoll(p,vec2(-.32,-.30),vec2(.943,.333),.88,1.07,3.21,1.0);
  velocity += risingRoll(p,vec2(.28,-.08),vec2(.765,-.644),.75,1.26,6.19,-.88);
  velocity += risingRoll(p,vec2(-.04,.045),vec2(-.30,.954),.67,.91,9.77,.73);

  // A rising parcel under an overhang escapes laterally. Near the boundary
  // the inward normal component is removed, leaving flow along the billet.
  if (distance < .22) {
    float nearWall = 1.0-smoothstep(clearance,.22,distance);
    vec3 normal = wall.gba*2.0-1.0;
    normal /= max(.001,length(normal));
    vec2 escape = radial+normal.xz*.42+vec2(-.031,.071);
    velocity.xz += escape/max(.13,length(escape))*nearWall*max(-normal.y,0.0)*.94;
    velocity -= normal*min(0.0,dot(velocity,normal))*nearWall;
  }
  vec3 travel = velocity*dt;
  vec3 previous = p-travel;
  if (length(travel) > distance-clearance) {
    // Stop the trace before its first crossing, including thin edges where
    // both ends of the trace can be in air.
    float middle = (woodAt(p-.5*travel).r-.5)*.8;
    float end = (woodAt(previous).r-.5)*.8;
    if (middle < clearance || end < clearance) {
      float fraction = middle < clearance ? .5 : 1.0;
      float obstruction = middle < clearance ? middle : end;
      float reach = clamp((distance-clearance)/max(.0001,distance-obstruction),0.0,1.0);
      previous = p - travel*(fraction*reach*.90);
    }
  }
  vec3 gas = gasAt(previous).rgb;

  // A richer central feed lofts higher than the side pockets. Detached
  // pockets exhaust their own fuel while the cooler surrounding air mixes in.
  float pocket = fireNoise(.94*clock-.71*age+1.6);
  float loft = 1.23+1.62*chimney+.62*(pocket-.5);
  float spent = smoothstep(loft-.58,loft+.15,h);
  float outside = 1.0-chimney;
  float burn = .047+.086*(1.0-gas.r)+.08*outside+3.65*spent;
  float cooling = .050+.061*(1.0-gas.r)+.09*outside+2.6*spent;
  gas = max(vec3(0),gas-vec3(burn,cooling,.17+.31*spent)*dt/scale);

  // The deep central source stays hot. The neighbouring vents flare and die
  // independently, leaving intervals of clean air between rising packets.
  if (p.y < 1.42 && intensity > 0.0) {
    float central = mouth(p.xz,vec2(-.10,-.31),vec2(.34,.30),2.71);
    float left = mouth(p.xz,vec2(-.65,-.10),vec2(.265,.235),8.33);
    float right = mouth(p.xz,vec2(.61,-.10),vec2(.26,.25),19.21);
    float front = mouth(p.xz,vec2(.045,.30),vec2(.24,.175),31.19);
    float rear = mouth(p.xz,vec2(-.19,-.72),vec2(.27,.21),13.51);
    float bed = central+.96*left+.96*right+.76*front+1.48*rear+.20*chimney;
    float feed = bed*(1.0-smoothstep(.24,.48,p.y))*smoothstep(.045,.13,p.y);
    // Previously heated inner char releases a small amount of fresh gas.
    vec2 inward = -radial/max(.11,length(radial));
    float exposure = max(0.0,dot(wall.ga*2.0-1.0,inward));
    float offFace = (1.0-smoothstep(.037,.145,distance))*(.28+.72*exposure);
    float charFeed = offFace*chimney*smoothstep(.12,.33,p.y)*(1.0-smoothstep(.85,1.42,p.y));
    feed += .89*charFeed*(.52+.61*fireNoise(clock*1.8+p.x*3.3+p.z*2.1));
    float uptake = 1.0-exp(-22.0*max(intensity,0.0)*feed*dt);
    float tracer = .17+.81*fireNoise(3.17*clock+6.4*p.x-4.8*p.z+2.13);
    gas = mix(gas,vec3(.96,1.0,tracer),uptake);
  }
  return vec4(clamp(gas,0.0,1.0),1.0);
}
`;
