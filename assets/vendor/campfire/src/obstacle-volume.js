import { GRID, MIN, MAX } from './wood-volume.js';

const vertex = `#version 300 es
void main() {
  vec2 point = vec2((gl_VertexID << 1) & 2, gl_VertexID & 2);
  gl_Position = vec4(point * 2.0 - 1.0, 0.0, 1.0);
}
`;
const fragment = `#version 300 es
precision highp float;
precision highp sampler3D;
uniform sampler3D restAtlas;
uniform mat4 restFromWorld[8];
uniform vec3 lower[8], upper[8];
uniform int layer, bodyCount;
out vec4 obstacle;
const vec3 volumeMin = vec3(${MIN.join(',')});
const vec3 cell = (vec3(${MAX.join(',')}) - volumeMin) / vec3(${GRID.join(',')});
void main() {
  vec3 world = volumeMin + vec3(gl_FragCoord.xy, float(layer) + .5) * cell;
  vec3 atlasSize = vec3(textureSize(restAtlas, 0));
  obstacle = vec4(1.0, .5, 1.0, .5);
  for (int i = 0; i < bodyCount; ++i) {
    vec3 p = (restFromWorld[i] * vec4(world, 1.0)).xyz;
    if (any(lessThan(p, lower[i])) || any(greaterThanEqual(p, upper[i]))) continue;
    vec3 tile = vec3(i & 1, (i >> 1) & 1, i >> 2);
    // Centre clamping keeps filtering inside the populated part of each tile.
    vec3 size = (upper[i] - lower[i]) / cell;
    vec3 texel = clamp((p - lower[i]) / cell, vec3(.5), size - .5);
    vec4 field = texture(restAtlas, tile * .5 + texel / atlasSize);
    if (field.r >= obstacle.r) continue;
    vec3 normal = transpose(mat3(restFromWorld[i])) * (2.0 * field.gba - 1.0);
    float magnitude = length(normal);
    normal = magnitude > .001 ? normal / magnitude : vec3(0.0, 1.0, 0.0);
    obstacle = vec4(field.r, .5 + normal * .5);
  }
}
`;

export function createMovingObstacles(gl, { own, program }, fieldBuilder, combinedTex) {
  let atlas, target, shader;
  function prepare() {
    const fields = fieldBuilder.finishAtlas();
    atlas = own(gl.createTexture(), gl.deleteTexture);
    gl.activeTexture(gl.TEXTURE0);
    gl.bindTexture(gl.TEXTURE_3D, atlas);
    gl.texImage3D(gl.TEXTURE_3D, 0, gl.RGBA8, ...fields.dimensions, 0, gl.RGBA, gl.UNSIGNED_BYTE, fields.rgba);
    for (const key of [gl.TEXTURE_MIN_FILTER, gl.TEXTURE_MAG_FILTER]) gl.texParameteri(gl.TEXTURE_3D, key, gl.LINEAR);
    for (const key of [gl.TEXTURE_WRAP_S, gl.TEXTURE_WRAP_T, gl.TEXTURE_WRAP_R]) gl.texParameteri(gl.TEXTURE_3D, key, gl.CLAMP_TO_EDGE);
    target = own(gl.createFramebuffer(), gl.deleteFramebuffer);
    gl.bindFramebuffer(gl.FRAMEBUFFER, target);
    gl.framebufferTextureLayer(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, combinedTex, 0, 0);
    if (gl.checkFramebufferStatus(gl.FRAMEBUFFER) !== gl.FRAMEBUFFER_COMPLETE) {
      throw new Error('Campfire could not update the moving wood volume.');
    }
    shader = program(vertex, fragment, 'restAtlas restFromWorld lower upper layer bodyCount');
    gl.useProgram(shader.id);
    gl.uniform1i(shader.restAtlas, 0);
    gl.uniform1i(shader.bodyCount, fields.min.length / 3);
    gl.uniform3fv(shader.lower, fields.min);
    gl.uniform3fv(shader.upper, fields.max);
  }

  return function update(restFromWorldMatrices) {
    if (!shader) prepare();
    gl.useProgram(shader.id);
    gl.activeTexture(gl.TEXTURE0);
    gl.bindTexture(gl.TEXTURE_3D, atlas);
    gl.uniformMatrix4fv(shader.restFromWorld, false, restFromWorldMatrices);
    gl.bindVertexArray(null);
    gl.disable(gl.DEPTH_TEST);
    gl.disable(gl.BLEND);
    gl.bindFramebuffer(gl.FRAMEBUFFER, target);
    gl.viewport(0, 0, GRID[0], GRID[1]);
    for (let z = 0; z < GRID[2]; z++) {
      gl.framebufferTextureLayer(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, combinedTex, 0, z);
      gl.uniform1i(shader.layer, z);
      gl.drawArrays(gl.TRIANGLES, 0, 3);
    }
    gl.bindFramebuffer(gl.FRAMEBUFFER, null);
  };
}
