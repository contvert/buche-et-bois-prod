export const oakMaterial = `
uniform sampler2D oakAtlas;

float oakHash(vec2 p) {
  vec3 h = fract(vec3(p.xyx) * vec3(.1031,.11369,.13787));
  h += dot(h,h.yzx+19.19);
  return fract((h.x+h.y)*h.z);
}
float oakNoise(vec2 p) {
  vec2 i = floor(p), f = fract(p);
  f = f*f*(3.0-2.0*f);
  return mix(mix(oakHash(i),oakHash(i+vec2(1,0)),f.x),
             mix(oakHash(i+vec2(0,1)),oakHash(i+1.0),f.x),f.y);
}
float woodLuma(vec3 rgb) {
  return dot(rgb, vec3(.28,.57,.15));
}
// Mirror the swatch at its ends to keep the fibre direction and avoid a seam.
vec3 oakSample(vec2 quadrant, vec2 grain) {
  vec2 folded = 1.0-abs(1.0-mod(grain,2.0));
  return texture(oakAtlas,(quadrant+mix(vec2(.004),vec2(.996),folded))*.5).rgb;
}
vec3 shadeWood(vec3 p, vec3 rest, vec3 n, vec3 local, float surface, float seed, vec2 section, out float emission) {
  bool bark = surface > .5 && surface < 1.5;
  bool end = surface > 1.5;
  n = normalize(n);
  float across = section.x;
  vec2 grain = vec2(local.x*.85+seed*.69,across*1.65+seed*.38);
  grain.y += .027*sin(local.x*4.6+seed) + .029*(oakNoise(grain*3.2)-.5);
  float mottle = oakNoise(grain*vec2(5.4,7.2));
  vec3 raw = oakSample(bark ? vec2(1,1) : vec2(0),grain);
  if (end) {
    // The ring centre follows the pith across the entire cut, including the bevel.
    vec2 endUV = vec2(.495,.625)+vec2(local.z,-local.y)*(.47/section.y);
    raw = oakSample(vec2(0,1),endUV);
  }
  vec3 charred = oakSample(vec2(1,0),grain*vec2(1.32,1.20)+vec2(.13,.61));
  float charLight = woodLuma(charred);
  float fuelDistance = length((p.xz-vec2(.035,-.07))*vec2(.87,.85));
  float heat = 1.0-smoothstep(.13,1.43,fuelDistance);
  float burnPattern = 1.0-smoothstep(.13,1.43,length((rest.xz-vec2(.035,-.07))*vec2(.87,.85)));
  float scorch = burnPattern + (section.y < .18 ? .9 : 0.0) + .29*(mottle-.52) + (bark ? .12 : -.08) - (end ? .36 : 0.0);
  // The combustion front follows the fibre. It crosses from raw wood into
  // carbon over a short, broken transition rather than staining the entire billet.
  float inner = smoothstep(.40,.72,scorch+.17*(.5-woodLuma(raw)));
  raw *= mix(vec3(1.08,1.00,.91),vec3(.81,.56,.38),smoothstep(.16,.63,scorch));
  vec3 albedo = mix(raw,charred*vec3(.77,.73,.71),inner);
  float relief = woodLuma(albedo)*mix(.008,.013,float(bark));
  vec3 dx = dFdx(p), dy = dFdy(p);
  vec3 rx = cross(dy,n), ry = cross(n,dx);
  float det = dot(dx,rx);
  vec3 slope = (rx*dFdx(relief)+ry*dFdy(relief))*sign(det)/max(abs(det),1e-8);
  vec3 normal = normalize(n-slope/max(1.0,length(slope)*1.65));
  float diffuse = max(0.0,dot(normal,normalize(vec3(-.56,1.2,.92))));
  float ground = smoothstep(.01,.32,p.y+.1*length(p.xz));
  float lamp = (.79+.40*diffuse+.085*max(0.0,normal.y))*(.88+.12*ground);
  vec3 towardFire = normalize(vec3(0,.68,.12)-p+vec3(.0001));
  float bounce = heat*(.27+.73*max(0.0,dot(normal,towardFire)));
  vec3 lit = albedo*lamp + vec3(.35,.126,.018)*bounce*(.52+.65*woodLuma(albedo));
  float fissure = 1.0-smoothstep(.024,.088,charLight);
  emission = 0.0;
  if (section.y < .18) {
    float incandescent = smoothstep(.11,.57,heat)*(.41+.52*mottle);
    lit += vec3(.61,.067,.005)*incandescent;
    emission = incandescent*.85;
  }
  float hotPatch = smoothstep(.45,.78,mottle+.22*oakNoise(grain*14.0));
  float glow = inner*fissure*hotPatch*smoothstep(.37,.82,heat);
  emission = max(emission,glow);
  return mix(lit,mix(vec3(.71,.088,.011),vec3(1,.44,.032),glow),glow*.89);
}
`;
