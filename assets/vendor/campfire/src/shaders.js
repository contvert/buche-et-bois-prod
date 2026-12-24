import { oakMaterial } from './oak-material.js';
import { flameShader } from './flame.js';

import { gasGrid, volumeSpace } from './gas-grid.js';
import { transportShader } from './transport.js';
import { emberPulse, sparkMotion, sparkColour } from './embers.js';
import { ashMotion, ashColour } from './ash.js';

const header = `#version 300 es
precision highp float;
precision highp int;
`;

// These basis vectors are shared by rasterized geometry and camera rays.
const camera = `
uniform mat3 viewBasis;
uniform vec3 eye;
uniform vec2 frustum;
const float nearClip = 0.6;
const float farClip = 16.0;
vec4 project(vec3 p) {
  vec3 view = transpose(viewBasis) * (p - eye);
  float clipZ = ((farClip + nearClip) * view.z - 2.0 * farClip * nearClip) / (farClip-nearClip);
  return vec4(view.xy / frustum, clipZ, view.z);
}
vec3 viewRay(vec2 coordinates) {
  return normalize(viewBasis * vec3((coordinates * 2.0 - 1.0) * frustum, 1.0));
}
float rayDistance(float depth, vec3 ray) {
  if (depth >= 1.0) return 100.0;
  float axial = nearClip * farClip / (farClip - depth * (farClip-nearClip));
  return axial / dot(ray, viewBasis[2]);
}
`;
const lamp = `
uniform mat3 lampBasis;
const vec3 lampTarget = vec3(0.0, 0.55, 0.0);
vec3 lightSpace(vec3 p) {
  return transpose(lampBasis) * (p-lampTarget) / vec3(2.42, 2.42, 3.2);
}
`;
const shadows = `
uniform sampler2D shadowMap;
float shadow(vec3 p, float radius, float bias) {
  vec3 s = lightSpace(p)*0.5+0.5;
  if (any(lessThan(s.xy,vec2(0))) || any(greaterThan(s.xy,vec2(1)))) return 0.0;
  float covered = 0.0;
  for (int i=0; i<18; ++i) {
    float a = float(i)*2.399963;
    vec2 offset = vec2(cos(a),sin(a))*sqrt((float(i)+0.5)/18.0);
    float caster = texture(shadowMap,s.xy+offset*radius).r;
    covered += step(caster+bias,s.z);
  }
  return covered / 18.0;
}
`;
export const lightVertex = header + lamp + `
layout(location=0) in vec3 position;
uniform mat4 model;
void main() {
  gl_Position = vec4(lightSpace((model*vec4(position,1)).xyz),1);
}
`;
export const depthFragment = header + `
void main() {}
`;
export const woodVertex = header + camera + `
layout(location=0) in vec3 position;
layout(location=1) in vec3 normal;
layout(location=2) in vec3 localPosition;
layout(location=3) in float surface;
layout(location=4) in float seed;
layout(location=5) in vec2 section;
uniform mat4 model;
out vec3 vWorld, vRest, vNormal, vLocal;
flat out float vSurface, vSeed;
out vec2 vSection;
void main() {
  vWorld = (model*vec4(position,1)).xyz;
  vRest = position;
  vNormal = mat3(model)*normal;
  vLocal = localPosition;
  vSurface = surface;
  vSeed = seed;
  vSection = section;
  gl_Position = project(vWorld);
}
`;
export const woodFragment = header + lamp + shadows + oakMaterial + `
in vec3 vWorld, vRest, vNormal, vLocal;
uniform float selected;
flat in float vSurface, vSeed;
in vec2 vSection;
layout(location=0) out vec4 colour;
layout(location=1) out vec4 ember;
vec3 coal(vec3 p, vec3 n,out float emission) {
  vec2 grain = vec2(p.x*.77+p.z*.56, p.y-p.x*.46+p.z*.72);
  vec3 skin = oakSample(vec2(1,0),grain*vec2(2.9,5.1)+vSeed);
  float crust = woodLuma(skin);
  float fuel = oakNoise(grain*9.0+vSeed);
  float core = 1.0-smoothstep(.40,1.33,length(p.xz*vec2(.92,1.26)));
  float heat = core * (.67+.68*fuel);
  float fissure = 1.0-smoothstep(.025,.16,crust);
  float glowing = smoothstep(.23,.91,heat*fissure + .55*heat*heat);
  if (vSurface > 3.5) glowing = max(glowing,.58*core);
  vec3 carbon = skin*(.78+.27*clamp(n.y,0.,1.))+vec3(.092,.025,.009)*heat;
  vec3 ember = mix(vec3(.63,.024,.004),vec3(1.,.55,.028),smoothstep(.21,.94,glowing)*heat);
  emission = glowing;
  return mix(carbon,ember,glowing);
}
void main() {
  vec3 n = normalize(vNormal);
  float emission;
  vec3 base;
  if (vSurface < 2.5) base = shadeWood(vWorld,vRest,n,vLocal,vSurface,vSeed,vSection,emission);
  else base = coal(vRest,n,emission);
  ember = vec4(emission,0,0,1);
  float blocked = shadow(vWorld+n*.004,.008,.0018);
  base *= 1.0 - blocked * (vSurface < 2.5 ? .21 : .09);
  colour = vec4(mix(base,vec3(.99,.68,.24),selected*.26),1);
}
`;
export const screenVertex = header + `
out vec2 uv;
void main() {
  vec2 point = vec2((gl_VertexID << 1) & 2, gl_VertexID & 2);
  uv = point;
  gl_Position = vec4(point*2.0-1.0,0,1);
}
`;
export const groundFragment = header + camera + lamp + shadows + `
in vec2 uv;
layout(location=0) out vec4 colour;
layout(location=1) out vec4 ember;
void main() {
  ember = vec4(0);
  vec3 ray = viewRay(uv);
  if (ray.y >= -.0001) discard;
  vec3 floorPoint = eye - ray * (eye.y / ray.y);
  float ambient = exp(-dot(floorPoint.xz*vec2(.85,1.56),floorPoint.xz*vec2(.85,1.56))*1.4);
  if (ambient < .0002) discard;
  float penumbra = shadow(floorPoint,.038,.0009);
  float a = ambient*.17 + penumbra*.182;
  colour = vec4(vec3(.21,.14,.11)*a,a);
}
`;
export const transportFragment = header + gasGrid + `
uniform float clock, dt, height, intensity;
` + transportShader + `
out vec4 state;
void main() { state = stepGas(cellWorld()); }
`;
export const flameFragment = header + camera + gasGrid + flameShader + emberPulse + `
uniform sampler2D sceneMap, depthMap, emberMap;
uniform float time, intensity;
in vec2 uv;
out vec4 colour;
void main() {
  vec3 ray = viewRay(uv);
  float stopAt = rayDistance(texture(depthMap,uv).r,ray);
  vec3 p = eye+ray*stopAt;
  vec2 sampleAt = uv;
  if (stopAt < 99.0) {
    // Hot air immediately in front of the rear billets refracts their grain.
    float heat = exp(-p.x*p.x*4.0) * smoothstep(.42,.95,p.y) * (1.0-smoothstep(-.15,.42,p.z));
    vec2 ripple = vec2(sin(27.0*p.y-4.4*time+3.6*sin(10.0*p.x-time)),cos(22.0*p.x+4.2*p.y-3.2*time));
    vec2 bent = uv+ripple*heat*intensity*.00078;
    float neighbour = rayDistance(texture(depthMap,bent).r,viewRay(bent));
    if (abs(neighbour-stopAt)<.025) sampleAt = bent;
  }
  vec4 scene = texture(sceneMap,sampleAt);
  if (stopAt < 99.0) {
    float reach = exp(-1.56*dot(p-vec3(.0,.49,.13),p-vec3(.0,.49,.13)));
    float flicker = .51*sin(time*6.6+2.37*p.x) + .27*sin(time*13.3+.6+p.z*2.1) + .22*sin(time*4.3-1.3);
    float gasLight = gasAt(p+vec3(0,.15,-.10)).g;
    scene.rgb += vec3(.18,.081,.015)*reach*intensity*(.32+.26*flicker+.70*gasLight);
    scene.rgb += emberEmission(p,texture(emberMap,uv).r,time,intensity);
    scene.rgb = clamp(scene.rgb,vec3(0),vec3(1));
  }
  vec4 fire = fireVolume(eye,ray,stopAt,time,intensity);
  colour = fire + scene*(1.0-fire.a);
}
`;
export const sparkVertex = header + camera + volumeSpace + sparkMotion;
export const sparkFragment = header + camera + sparkColour;
export const ashVertex = header + camera + ashMotion;
export const ashFragment = header + camera + ashColour;
