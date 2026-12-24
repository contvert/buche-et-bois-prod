import { GRID, MIN, MAX } from './wood-volume.js';

export const columns = 6;
export const fieldWidth = GRID[0]*columns;
export const fieldHeight = GRID[1]*GRID[2]/columns;

export const volumeSpace = `
const vec3 volumeMin = vec3(${MIN.join(',')});
const vec3 volumeMax = vec3(${MAX.join(',')});
const vec3 cellCount = vec3(${GRID.join(',')});
const vec3 cellSize = (volumeMax-volumeMin)/cellCount;
uniform highp sampler3D woodVolume;

vec4 woodAt(vec3 p) {
  return textureLod(woodVolume,(p-volumeMin)/(volumeMax-volumeMin),0.0);
}
`;

export const gasGrid = volumeSpace + `
const float columns = ${columns}.0;
const vec2 atlasSize = vec2(${fieldWidth},${fieldHeight});
uniform sampler2D gasMap;

vec3 cellWorld() {
  vec2 tile = floor(gl_FragCoord.xy/cellCount.xy);
  vec3 cell = vec3(mod(gl_FragCoord.xy,cellCount.xy),tile.x+columns*tile.y+.5);
  return volumeMin+cell*cellSize;
}
vec2 gasUV(vec2 index,float slice) {
  vec2 tile = vec2(mod(slice,columns),floor(slice/columns));
  return (tile*cellCount.xy+index+.5)/atlasSize;
}
vec4 gasAt(vec3 p) {
  vec3 idx = (p-volumeMin)/cellSize-.5;
  if (any(lessThan(idx,vec3(-.5))) || any(greaterThan(idx,cellCount-.5))) return vec4(0);
  idx = clamp(idx,vec3(0),cellCount-1.0);
  float slice = floor(idx.z);
  vec4 front = textureLod(gasMap,gasUV(idx.xy,slice),0.0);
  vec4 back = textureLod(gasMap,gasUV(idx.xy,min(slice+1.0,cellCount.z-1.0)),0.0);
  return mix(front,back,fract(idx.z));
}
`;
