export const flameShader = `
uniform sampler2D flameAtlas;
uniform float flameHeight;
uniform highp sampler3D turbulence;

// Coal vents and their typical reach. The rear and forward fuel streams
// converge toward the updraft above the pile.
const vec4 vents[9] = vec4[9](
  vec4(-.20,-.75,1.35,2.84), vec4(.31,-.57,.91,1.94),
  vec4(-.47,-.43,.83,1.89), vec4(-.76,-.16,.80,1.29),
  vec4(.63,-.10,.86,1.42), vec4(-.10,-.30,1.17,2.60),
  vec4(.42,.16,.79,1.24), vec4(-.41,.23,.77,1.13),
  vec4(.07,.48,.79,.88)
);
const vec2 roots[4] = vec2[4](vec2(.43,.95),vec2(.46,.95),vec2(.40,.91),vec2(.50,.91));
float randomParcel(float k) {
  return fract(sin(k*28.531+17.71)*17812.71);
}
vec3 lattice(vec3 p) {
  vec3 f = fract(p);
  return textureLod(turbulence,(floor(p)+f*f*(3.0-2.0*f)+.5)/32.0,0.0).rgb*2.0-1.0;
}

// As a parcel catches, it grows from the vent, rolls over and lifts off.
// Alternate parcels have independent lifetimes, lean and internal hot folds.
vec3 burningParcel(vec2 section,vec3 gas,vec3 swirl,float life,float id,float width,float rise) {
  float variety = randomParcel(id);
  int tile = int(floor(variety*4.0));
  float release = smoothstep(.56,1.0,life);
  float lift = release*rise*(.055+.10*variety);
  float stretch = (.61+.42*smoothstep(.0,.64,life))*(.87+.22*randomParcel(id+8.2));
  float y = (section.y-lift)/(rise*stretch);
  if (y<-.035 || y>1.12) return vec3(0);
  float lean = (randomParcel(id+5.1)-.5)*.49;
  float roll = (swirl.x*.22+swirl.z*.10+lean)*smoothstep(.02,1.0,y);
  float x = (section.x/width-roll)*(1.0+.17*swirl.y);
  if (randomParcel(id+2.5)>.49) x = -x;
  vec2 coordinate = roots[tile]+vec2(x,-y*(roots[tile].y-.023));
  // The transported tracer and entrained turbulence shear the fine membranes.
  coordinate += vec2(swirl.z*.051+(gas.b-.35)*.105,swirl.x*.042)
              *smoothstep(.0,.50,y);
  if (any(lessThan(coordinate,vec2(.006))) || any(greaterThan(coordinate,vec2(.994)))) return vec3(0);
  vec2 quadrant = vec2(float(tile%2),float(tile/2));
  vec3 emission = textureLod(flameAtlas,(quadrant+coordinate)*.5,.78).rgb;
  return emission*smoothstep(-.02,.078,y)*(1.0-.54*smoothstep(.65,1.06,y));
}

vec4 fireVolume(vec3 origin,vec3 ray,float stopAt,float time,float intensity) {
  vec3 inv = 1.0/(sign(ray+vec3(1.e-8))*max(abs(ray),vec3(1.e-6)));
  vec3 a = (volumeMin-origin)*inv, b = (volumeMax-origin)*inv;
  vec3 nearSide = min(a,b), farSide = max(a,b);
  float entry = max(0.0,max(nearSide.x,max(nearSide.y,nearSide.z)));
  float exitAt = min(stopAt,min(farSide.x,min(farSide.y,farSide.z)));
  if (exitAt <= entry || intensity<=0.0) return vec4(0);
  vec3 light = vec3(0);
  float opticalDepth = 0.0;
  for (int i=0; i<9; ++i) {
    vec4 vent = vents[i];
    float seed = 9.2+float(i)*6.87;
    float slope = .24*sin(seed);
    float denom = ray.z-slope*ray.x;
    float centre = (vent.y-origin.z+slope*(origin.x-vent.x))/denom;
    vec3 mid = origin+ray*centre;
    float y = (mid.y-.14)/flameHeight;
    if (y<-.15 || y>vent.w*1.20 || abs(mid.x-vent.x)>vent.z*.93) continue;
    float lift = smoothstep(.32,2.3,y);
    float drift = sin(3.71*y-3.86*time+seed+.78*sin(1.92*y-1.54*time));
    float wake = (mix(vent.y,-.29,lift*.80)-vent.y)+(.038+.075*lift)*drift;
    centre += wake/denom;
    float radius = (.087+.048*sin(seed)*sin(seed))/abs(denom);
    float nearGas = max(entry,centre-radius), farGas = min(exitAt,centre+radius);
    if (farGas<=nearGas) continue;
    float period = .85+.65*randomParcel(seed);
    float generation = time/period+seed;
    float life = fract(generation);
    float secondLife = fract(generation+.5);
    float w1 = sin(3.14159265*life);
    w1 *= w1;
    float dt = (farGas-nearGas)/3.0;
    for (int sampleIndex=0; sampleIndex<3; ++sampleIndex) {
      vec3 p = origin+ray*(nearGas+(float(sampleIndex)+.5)*dt);
      // Preserve the solid mask in world space; stretch the free plume above the pile.
      vec3 tracer = p;
      tracer.y = mix(p.y, .14+(p.y-.14)/flameHeight, smoothstep(.65,1.5,p.y));
      vec4 gas = gasAt(tracer);
      if (gas.r<.016 || gas.g<.026) continue;
      float distanceToWood = (woodAt(p).r-.5)*.8;
      if (distanceToWood<=.004) continue;
      vec3 flow = p*vec3(3.1,1.74,3.8)+vec3(.11*time,-2.84*time,.15*time);
      vec3 swirl = lattice(flow+.76*lattice(flow*.51));
      float height = (p.y-.14)/flameHeight;
      vec2 section = vec2(p.x-mix(vent.x,-.12,lift*.71)-(.04+.10*lift)*drift,height);
      vec3 first = burningParcel(section,gas.rgb,swirl,life,2.0*floor(generation)+seed,vent.z,vent.w);
      vec3 second = burningParcel(section,gas.rgb,swirl,secondLife,2.0*floor(generation+.5)+seed+1.0,vent.z,vent.w);
      vec3 emission = first*w1+second*(1.0-w1);
      float peak = max(emission.r,max(emission.g,emission.b));
      if (peak<.007) continue;
      float air = smoothstep(.012,.092,distanceToWood);
      float burning = smoothstep(.013,.16,gas.r)*smoothstep(.022,.24,gas.g);
      float shell = 1.0-smoothstep(.18,1.03,abs((nearGas+(float(sampleIndex)+.5)*dt-centre)/radius));
      // Quench the very tallest parcels before they reach the edge of the grid.
      float cap = 1.0-smoothstep(2.60,2.90,p.y)*smoothstep(1.0,1.12,flameHeight);
      float absorption = cap*(8.4+8.6*gas.g)*peak*burning*air*intensity*dt*(.32+.90*shell);
      float hot = emission.g/peak;
      vec3 colour = vec3(1.0,.25+.75*hot,.017+.85*emission.b/peak);
      colour.gb = mix(colour.gb,vec2(.976,.66),.56*smoothstep(.46,.88,hot));
      light += colour*absorption;
      opticalDepth += absorption;
    }
  }
  float alpha = 1.0-exp(-opticalDepth);
  return vec4(light*(alpha/max(opticalDepth,.00001)),alpha);
}
`;
