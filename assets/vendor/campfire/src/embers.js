// Each vent follows its own firing interval. The same clock drives its coal
// flare and the small group of flakes released by the updraft.
const ventTiming = `
const vec2 emberVents[4] = vec2[4](
  vec2(-.66,.18), vec2(.02,.49), vec2(.55,.14), vec2(-.21,-.50)
);
float sparkHash(vec2 v) {
  vec3 k = fract(v.xyx*vec3(.1031,.11369,.13787));
  k += dot(k,k.yzx+19.19);
  return fract((k.x+k.y)*k.z);
}
vec3 ventEvent(float time, int vent) {
  float v = float(vent);
  float period = 3.71+.31*v;
  float clock = time+1.52*v+.73;
  vec2 key = vec2(floor(clock/period),v+11.7);
  float delay = .14+.48*sparkHash(key+2.74);
  return vec3(key,mod(clock,period)-delay);
}
`;

export const emberPulse = ventTiming + `
vec3 emberEmission(vec3 p, float mask, float time, float intensity) {
  if (mask < .004 || intensity <= 0.0) return vec3(0);
  float warming = 0.0, flare = 0.0;
  for (int i=0; i<4; ++i) {
    vec2 offset = (p.xz-emberVents[i])/vec2(.40,.35);
    float influence = exp(-1.04*dot(offset,offset));
    float v = float(i);
    float wave = .58*sin((2.14+.39*v)*time + 2.3*v + 2.0*offset.x)
               + .42*sin((3.68-.31*v)*time - .76*v + 1.7*offset.y);
    warming += influence*wave;
    vec3 event = ventEvent(time,i);
    float age = max(0.0,event.z);
    float flash = smoothstep(0.0,.11,age)*exp(-2.75*age);
    flare += influence*flash*(.75+.65*sparkHash(event.xy+17.22));
  }
  // Carbon darkens between pulses. A fresh pocket turns the fissures amber
  // before they cool through red; grey ash has no emissive weight.
  float glow = clamp(.72*warming+flare,-.90,1.4);
  return intensity*mask*(vec3(.36,.21,.027)*glow + vec3(.075,.20,.027)*flare);
}
`;

export const sparkMotion = ventTiming + `
uniform float time, height, intensity, pixelRatio;
uniform vec2 viewport;
out float visibility, heat, turn, broadside, eyeDistance;

// Pick the nearest usable chute for this burst. A fixed vertical column often
// runs straight into the underside of the leaning log just above a hot seam.
vec2 openOutlet(vec2 pocket) {
  vec2 best = pocket;
  float bestGap = -1.0;
  for (int i=0; i<11; ++i) {
    float a = 2.39996*float(i);
    float radius = .103*sqrt(float(i));
    vec2 pos = pocket+radius*vec2(cos(a),sin(a));
    float gap = 1.0;
    for (int j=0; j<12; ++j) {
      float y = .18+float(j)*.095;
      gap = min(gap,(woodAt(vec3(pos.x,y,pos.y)).r-.5)*.8);
      if (gap <= bestGap) break;
    }
    if (gap > bestGap) {
      bestGap = gap;
      best = pos;
    }
    if (gap > .065) break;
  }
  return best;
}

vec3 flakePath(vec2 outlet, vec2 breeze, float phase, float scatter,
               float loft, float age, float life) {
  float u = age/life;
  // A chip first jumps as its fuel cracks, then gets carried by the hot air.
  float y = .18+loft*(.24*(1.0-exp(-4.7*age))+age*(1.31+.31*scatter-.43*u));
  float eddy = (.036+.154*u)*smoothstep(0.0,.31,age);
  vec2 curl = vec2(sin(4.2*age+phase+.57*sin(2.3*age-phase)),
                   cos(3.6*age+phase));
  vec2 xz = outlet+eddy*curl+age*breeze;
  return vec3(xz.x,y,xz.y);
}
void main() {
  // Cull inactive slots and chips which have already struck a solid billet.
  gl_Position = vec4(2,2,0,1);
  gl_PointSize = 1.0;
  int vent = gl_VertexID/6;
  float lane = float(gl_VertexID%6);
  vec3 event = ventEvent(time,vent);
  float strength = sparkHash(event.xy+17.22);
  float count = 2.0+floor(4.0*smoothstep(.46,.96,strength));
  vec2 key = event.xy+vec2(lane*3.19,71.4+lane*7.37);
  float size = sparkHash(key), scatter = sparkHash(key+5.73);
  float age = event.z-lane*(.037+.031*scatter);
  float life = mix(1.43,2.47,sparkHash(key+31.83));
  if (lane >= count || age <= 0.0 || age >= life || intensity <= 0.0) return;

  vec2 ventDrift = vec2(sparkHash(event.xy+2.5),sparkHash(event.xy+7.3))-.5;
  vec2 outlet = openOutlet(emberVents[vent]+.14*ventDrift)+.068*vec2(scatter-.5,size-.5);
  // Start on the air side of the nearest fissure, clear of the log skin.
  for (int k=0; k<3; ++k) {
    vec4 wood = woodAt(vec3(outlet.x,.18,outlet.y));
    float sdf = (wood.r-.5)*.8;
    if (sdf > .036) break;
    vec2 outward = wood.ga*2.0-1.0;
    float len = length(outward);
    if (len < .08) break;
    outlet += outward/len*min(.14,.038-sdf);
  }
  float phase = 6.28318*sparkHash(key+9.81);
  float loft = mix(.89,1.07,size)*mix(.78,1.0,clamp(height,0.0,1.0));
  vec2 breeze = .12*ventDrift+vec2(.13*(scatter-.20),-.033);
  // Checking the travelled path makes a buried chip stay extinguished even
  // if its unconstrained trajectory later emerges beyond the front log.
  int steps = int(ceil(age/.036));
  for (int k=0; k<=steps; ++k) {
    float t = age*float(k)/float(steps);
    vec3 samplePoint = flakePath(outlet,breeze,phase,scatter,loft,t,life);
    if (woodAt(samplePoint).r < .511) return;
  }
  vec3 p = flakePath(outlet,breeze,phase,scatter,loft,age,life);
  float u = age/life;
  float spin = phase+age*(3.1+4.4*size);
  turn = .83*sin(spin)+.38*spin;
  broadside = .25+.75*abs(sin(1.29*spin+scatter));
  heat = clamp(1.03-.75*u+.09*sin(2.4*spin),0.0,1.0);
  visibility = smoothstep(0.0,.07,age)*(1.0-smoothstep(.64,1.0,u))
             * (.77+.23*broadside)*min(intensity,1.0);
  eyeDistance = length(p-eye);
  gl_Position = project(p);
  float diameter = mix(.024,.040,size)*(.93+.14*sin(spin));
  gl_PointSize = clamp(diameter*viewport.y/(2.0*frustum.y*gl_Position.w),
                       3.5*pixelRatio,10.0*pixelRatio);
}
`;

export const sparkColour = `
uniform sampler2D depthMap;
uniform vec2 viewport;
in float visibility, heat, turn, broadside, eyeDistance;
out vec4 colour;
void main() {
  vec2 uv = gl_FragCoord.xy/viewport;
  float space = rayDistance(texture(depthMap,uv).r,viewRay(uv))-eyeDistance;
  if (space <= .003) discard;
  vec2 q = gl_PointCoord*2.0-1.0;
  float c = cos(turn), s = sin(turn);
  q = mat2(c,-s,s,c)*q;
  q.x += .14*q.y;
  float halfWidth = mix(.18,.45,broadside);
  float flake = abs(q.x)/halfWidth+abs(q.y-.035)/.78;
  float aa = clamp(fwidth(flake)*.55,.10,.80);
  float body = 1.0-smoothstep(1.0-aa,1.0+aa,flake);
  float aura = .20*heat*exp(-3.8*dot(q,q))*(1.0-smoothstep(.72,.98,length(q)));
  float a = visibility*smoothstep(.003,.023,space)*max(body,aura);
  vec3 skin = mix(vec3(.80,.14,.025),vec3(1.,.57,.055),heat);
  vec3 hot = mix(skin,vec3(1.,.91,.44),heat*max(0.0,1.0-flake));
  colour = vec4(hot*a,a);
}
`;
