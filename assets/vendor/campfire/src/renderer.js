import { buildLogs } from './wood.js';
import { buildCoals } from './coals.js';
import { createPile } from './pile-physics.js';
import { createMovingObstacles } from './obstacle-volume.js';
import { createAsh } from './ash.js';
import * as shaders from './shaders.js';
import { createWoodVolume, GRID } from './wood-volume.js';
import { fieldWidth, fieldHeight } from './gas-grid.js';

const identity = new Float32Array([1,0,0,0, 0,1,0,0, 0,0,1,0, 0,0,0,1]);
const eye = [.42, 1.16, 7.05];
const unit = vector => vector.map(x => x / Math.hypot(...vector));
function basis(direction) {
  const forward = unit(direction);
  const right = unit([-forward[2], 0, forward[0]]);
  const up = [
    right[1]*forward[2] - right[2]*forward[1],
    right[2]*forward[0] - right[0]*forward[2],
    right[0]*forward[1] - right[1]*forward[0],
  ];
  return new Float32Array([...right,...up,...forward]);
}
const view = basis([-eye[0], 1.22-eye[1], -eye[2]]);
const lamp = basis([2.8,-6.4,-2.6]);

export function createRenderer(gl, materials, initialTime) {
  const dispose = [];
  function own(resource, release) {
    if (!resource) throw new Error('Campfire could not allocate a rendering resource.');
    dispose.push(() => release.call(gl, resource));
    return resource;
  }
  function destroy() {
    for (const release of dispose.reverse()) release();
    dispose.length = 0;
  }
  function program(vert, frag, names) {
    const id = own(gl.createProgram(), gl.deleteProgram);
    for (const [kind, source] of [[gl.VERTEX_SHADER,vert],[gl.FRAGMENT_SHADER,frag]]) {
      const stage = own(gl.createShader(kind),gl.deleteShader);
      gl.shaderSource(stage, source);
      gl.compileShader(stage);
      if (!gl.getShaderParameter(stage,gl.COMPILE_STATUS)) throw new Error(gl.getShaderInfoLog(stage));
      gl.attachShader(id, stage);
    }
    gl.linkProgram(id);
    if (!gl.getProgramParameter(id,gl.LINK_STATUS)) throw new Error(gl.getProgramInfoLog(id));
    const locations = Object.fromEntries(names.split(' ').map(name => [name,gl.getUniformLocation(id,name)]));
    return { id, ...locations };
  }
  function texture(linear) {
    const tex = own(gl.createTexture(),gl.deleteTexture);
    gl.bindTexture(gl.TEXTURE_2D,tex);
    for (const key of [gl.TEXTURE_MIN_FILTER,gl.TEXTURE_MAG_FILTER]) {
      gl.texParameteri(gl.TEXTURE_2D,key,linear ? gl.LINEAR : gl.NEAREST);
    }
    for (const key of [gl.TEXTURE_WRAP_S,gl.TEXTURE_WRAP_T]) gl.texParameteri(gl.TEXTURE_2D,key,gl.CLAMP_TO_EDGE);
    return tex;
  }
  function materialTexture(image) {
    const tex = texture(true);
    gl.texImage2D(gl.TEXTURE_2D,0,gl.RGBA,gl.RGBA,gl.UNSIGNED_BYTE,image);
    gl.generateMipmap(gl.TEXTURE_2D);
    gl.texParameteri(gl.TEXTURE_2D,gl.TEXTURE_MIN_FILTER,gl.LINEAR_MIPMAP_LINEAR);
    const aniso = gl.getExtension('EXT_texture_filter_anisotropic');
    if (aniso) gl.texParameterf(gl.TEXTURE_2D,aniso.TEXTURE_MAX_ANISOTROPY_EXT,Math.min(8,gl.getParameter(aniso.MAX_TEXTURE_MAX_ANISOTROPY_EXT)));
    return tex;
  }
  function allocate(tex, width, height, depth) {
    gl.bindTexture(gl.TEXTURE_2D,tex);
    gl.texImage2D(gl.TEXTURE_2D,0,depth ? gl.DEPTH_COMPONENT24 : gl.RGBA8,width,height,0,
      depth ? gl.DEPTH_COMPONENT : gl.RGBA,depth ? gl.UNSIGNED_INT : gl.UNSIGNED_BYTE,null);
  }
  function bindSampler(tex, location, unit) {
    gl.activeTexture(gl.TEXTURE0+unit);
    gl.bindTexture(gl.TEXTURE_2D,tex);
    gl.uniform1i(location,unit);
  }
  function checkFramebuffer() {
    if (gl.checkFramebufferStatus(gl.FRAMEBUFFER) !== gl.FRAMEBUFFER_COMPLETE) {
      throw new Error('Campfire could not create the scene buffer.');
    }
  }
  try {
    const light = program(shaders.lightVertex,shaders.depthFragment,'lampBasis model');
    const ground = program(shaders.screenVertex,shaders.groundFragment,'eye viewBasis frustum lampBasis shadowMap');
    const wood = program(shaders.woodVertex,shaders.woodFragment,'eye viewBasis frustum lampBasis shadowMap oakAtlas model selected');
    const transport = program(shaders.screenVertex,shaders.transportFragment,'gasMap woodVolume clock dt height intensity');
    const fire = program(shaders.screenVertex,shaders.flameFragment,'eye viewBasis frustum sceneMap depthMap time intensity flameHeight flameAtlas gasMap woodVolume emberMap turbulence');
    const sparks = program(shaders.sparkVertex,shaders.sparkFragment,'eye viewBasis frustum depthMap woodVolume time height intensity viewport pixelRatio');
    const ashProgram = program(shaders.ashVertex,shaders.ashFragment,'eye viewBasis frustum viewport pixelRatio depthMap');
    const ash = createAsh();
    const ashArray = own(gl.createVertexArray(),gl.deleteVertexArray);
    gl.bindVertexArray(ashArray);
    const ashBuffer = own(gl.createBuffer(),gl.deleteBuffer);
    gl.bindBuffer(gl.ARRAY_BUFFER,ashBuffer);
    for (let i=0;i<3;i++) {
      gl.enableVertexAttribArray(i);
      gl.vertexAttribPointer(i,3,gl.FLOAT,false,9*4,i*3*4);
    }
    gl.bindVertexArray(null);
    const oakAtlas = materialTexture(materials[0]);
    const flameAtlas = materialTexture(materials[1]);
    // A small repeating 3D lattice supplies sub-cell detail to the reaction fronts.
    const turbulence = own(gl.createTexture(),gl.deleteTexture);
    const noise = new Uint8Array(32*32*32*4);
    let seed = 516519;
    for (let i=0; i<noise.length; i++) {
      seed = (Math.imul(1664525,seed)+1013904223)>>>0;
      noise[i] = seed>>>24;
    }
    gl.bindTexture(gl.TEXTURE_3D,turbulence);
    gl.texImage3D(gl.TEXTURE_3D,0,gl.RGBA8,32,32,32,0,gl.RGBA,gl.UNSIGNED_BYTE,noise);
    for (const key of [gl.TEXTURE_MIN_FILTER,gl.TEXTURE_MAG_FILTER]) gl.texParameteri(gl.TEXTURE_3D,key,gl.LINEAR);
    for (const key of [gl.TEXTURE_WRAP_S,gl.TEXTURE_WRAP_T,gl.TEXTURE_WRAP_R]) gl.texParameteri(gl.TEXTURE_3D,key,gl.REPEAT);
    const geometry = own(gl.createVertexArray(),gl.deleteVertexArray);
    gl.bindVertexArray(geometry);
    const buffer = own(gl.createBuffer(),gl.deleteBuffer);
    gl.bindBuffer(gl.ARRAY_BUFFER,buffer);
    const obstacles = createWoodVolume();
    const billets = [], chunks = [];
    const logs = buildLogs(obstacles.addTriangle,body => billets.push(body));
    const coals = buildCoals(body => chunks.push(body));
    const pile = createPile(billets,chunks,(p,v,power) => ash.disturb(p,v,power));
    dispose.push(() => pile.destroy());
    const woodVolume = own(gl.createTexture(),gl.deleteTexture);
    gl.bindTexture(gl.TEXTURE_3D,woodVolume);
    gl.texImage3D(gl.TEXTURE_3D,0,gl.RGBA8,...GRID,0,gl.RGBA,gl.UNSIGNED_BYTE,obstacles.finish());
    for (const key of [gl.TEXTURE_MIN_FILTER,gl.TEXTURE_MAG_FILTER]) gl.texParameteri(gl.TEXTURE_3D,key,gl.LINEAR);
    for (const key of [gl.TEXTURE_WRAP_S,gl.TEXTURE_WRAP_T,gl.TEXTURE_WRAP_R]) gl.texParameteri(gl.TEXTURE_3D,key,gl.CLAMP_TO_EDGE);
    const updateObstacles = createMovingObstacles(gl,{own,program},obstacles,woodVolume);
    function bindWood(p) {
      gl.activeTexture(gl.TEXTURE4);
      gl.bindTexture(gl.TEXTURE_3D,woodVolume);
      gl.uniform1i(p.woodVolume,4);
    }

    // Each tile is a physical depth slice. Start with a settled combustion
    // state so a cold mount and the reduced-motion view both have a full fire.
    const gasTextures = [texture(true),texture(true)];
    const gasBuffers = gasTextures.map(tex => {
      gl.bindTexture(gl.TEXTURE_2D,tex);
      gl.texImage2D(gl.TEXTURE_2D,0,gl.RGBA8,gl.RGBA,gl.UNSIGNED_BYTE,materials[2]);
      const target = own(gl.createFramebuffer(),gl.deleteFramebuffer);
      gl.bindFramebuffer(gl.FRAMEBUFFER,target);
      gl.framebufferTexture2D(gl.FRAMEBUFFER,gl.COLOR_ATTACHMENT0,gl.TEXTURE_2D,tex,0);
      checkFramebuffer();
      return target;
    });
    let currentGas = 0;
    let clock = initialTime;
    let remainder = 0;
    function advance(seconds,height,intensity) {
      const step = 1/30;
      remainder += Math.min(seconds,.1);
      if (remainder+1.e-8<step) return;
      gl.disable(gl.BLEND);
      gl.disable(gl.DEPTH_TEST);
      gl.bindVertexArray(null);
      gl.useProgram(transport.id);
      bindWood(transport);
      gl.uniform1f(transport.dt,step);
      gl.uniform1f(transport.height,height);
      gl.uniform1f(transport.intensity,intensity);
      gl.viewport(0,0,fieldWidth,fieldHeight);
      while (remainder+1.e-8>=step) {
        clock += step;
        remainder -= step;
        gl.uniform1f(transport.clock,clock);
        bindSampler(gasTextures[currentGas],transport.gasMap,0);
        currentGas = 1-currentGas;
        gl.bindFramebuffer(gl.FRAMEBUFFER,gasBuffers[currentGas]);
        gl.drawArrays(gl.TRIANGLES,0,3);
      }
      gl.bindFramebuffer(gl.FRAMEBUFFER,null);
    }
    gl.bufferData(gl.ARRAY_BUFFER,logs.byteLength+coals.byteLength,gl.STATIC_DRAW);
    gl.bufferSubData(gl.ARRAY_BUFFER,0,logs);
    gl.bufferSubData(gl.ARRAY_BUFFER,logs.byteLength,coals);
    let offset = 0;
    [3,3,3,1,1,2].forEach((count,index) => {
      gl.enableVertexAttribArray(index);
      gl.vertexAttribPointer(index,count,gl.FLOAT,false,13*4,offset*4);
      offset += count;
    });
    const vertexCount = (logs.length+coals.length)/13;
    const coalOffset = logs.length/13;
    const fixedStart = coalOffset+chunks.at(-1).start+chunks.at(-1).count;
    let selected = -1;
    function drawMeshes(p) {
      const models = [pile.logMatrices,pile.coalMatrices];
      gl.bindVertexArray(geometry);
      for (const [group,bodies] of [billets,chunks].entries()) {
        const offset = group === 1 ? coalOffset : 0;
        bodies.forEach((body,i) => {
          gl.uniformMatrix4fv(p.model,false,models[group],i*16,16);
          if (p.selected) gl.uniform1f(p.selected,group===0 && i===selected ? 1 : 0);
          gl.drawArrays(gl.TRIANGLES,offset+body.start,body.count);
        });
      }
      gl.uniformMatrix4fv(p.model,false,identity);
      if (p.selected) gl.uniform1f(p.selected,0);
      gl.drawArrays(gl.TRIANGLES,fixedStart,vertexCount-fixedStart);
      gl.bindVertexArray(null);
    }
    const lightBuffer = own(gl.createFramebuffer(),gl.deleteFramebuffer);
    const shadowMap = texture(false);
    allocate(shadowMap,1024,1024,true);
    gl.bindFramebuffer(gl.FRAMEBUFFER,lightBuffer);
    gl.framebufferTexture2D(gl.FRAMEBUFFER,gl.DEPTH_ATTACHMENT,gl.TEXTURE_2D,shadowMap,0);
    gl.drawBuffers([gl.NONE]);
    gl.readBuffer(gl.NONE);
    checkFramebuffer();
    function castShadows() {
      gl.bindFramebuffer(gl.FRAMEBUFFER,lightBuffer);
      gl.viewport(0,0,1024,1024);
      gl.enable(gl.DEPTH_TEST);
      gl.clear(gl.DEPTH_BUFFER_BIT);
      gl.useProgram(light.id);
      gl.uniformMatrix3fv(light.lampBasis,false,lamp);
      drawMeshes(light);
    }
    const stillBuffer = own(gl.createFramebuffer(),gl.deleteFramebuffer);
    const colourMap = texture(true), depthMap = texture(false), emberMap = texture(true);
    let width = 0, height = 0, pixelRatio = 1;
    let framing = [1,1];
    function setCamera(p) {
      gl.useProgram(p.id);
      gl.uniform3fv(p.eye,eye);
      gl.uniformMatrix3fv(p.viewBasis,false,view);
      gl.uniform2fv(p.frustum,framing);
    }
    function bake(cssWidth,cssHeight,density) {
      if (cssWidth <= 0 || cssHeight <= 0) return;
      pixelRatio = Math.min(density, 1.6, 1500/cssWidth);
      const w = Math.max(1,Math.round(cssWidth*pixelRatio));
      const h = Math.max(1,Math.round(cssHeight*pixelRatio));
      if (width === w && height === h) return;
      width = gl.canvas.width = w;
      height = gl.canvas.height = h;
      // Include the leading flame tip and both cut ends at every viewport width.
      const halfHeight = Math.max(.231, .255*h/w);
      framing = [halfHeight*w/h,halfHeight];
      gl.activeTexture(gl.TEXTURE0);
      allocate(colourMap,w,h,false);
      allocate(depthMap,w,h,true);
      gl.bindTexture(gl.TEXTURE_2D,emberMap);
      gl.texImage2D(gl.TEXTURE_2D,0,gl.R8,w,h,0,gl.RED,gl.UNSIGNED_BYTE,null);
      gl.bindFramebuffer(gl.FRAMEBUFFER,stillBuffer);
      gl.framebufferTexture2D(gl.FRAMEBUFFER,gl.COLOR_ATTACHMENT0,gl.TEXTURE_2D,colourMap,0);
      gl.framebufferTexture2D(gl.FRAMEBUFFER,gl.COLOR_ATTACHMENT1,gl.TEXTURE_2D,emberMap,0);
      gl.drawBuffers([gl.COLOR_ATTACHMENT0,gl.COLOR_ATTACHMENT1]);
      gl.framebufferTexture2D(gl.FRAMEBUFFER,gl.DEPTH_ATTACHMENT,gl.TEXTURE_2D,depthMap,0);
      checkFramebuffer();
      redraw();
    }
    function redraw() {
      if (!width) return;
      castShadows();
      gl.bindFramebuffer(gl.FRAMEBUFFER,stillBuffer);
      gl.viewport(0,0,width,height);
      gl.clearColor(0,0,0,0);
      gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
      gl.disable(gl.DEPTH_TEST);
      setCamera(ground);
      bindSampler(shadowMap,ground.shadowMap,0);
      gl.uniformMatrix3fv(ground.lampBasis,false,lamp);
      gl.drawArrays(gl.TRIANGLES,0,3);
      gl.enable(gl.DEPTH_TEST);
      setCamera(wood);
      bindSampler(shadowMap,wood.shadowMap,0);
      bindSampler(oakAtlas,wood.oakAtlas,2);
      gl.uniformMatrix3fv(wood.lampBasis,false,lamp);
      drawMeshes(wood);
      gl.disable(gl.DEPTH_TEST);
      gl.bindFramebuffer(gl.FRAMEBUFFER,null);
    }
    function draw(time,flameHeight,intensity) {
      if (!width) return;
      gl.bindFramebuffer(gl.FRAMEBUFFER,null);
      gl.viewport(0,0,width,height);
      setCamera(fire);
      bindSampler(colourMap,fire.sceneMap,0);
      bindSampler(depthMap,fire.depthMap,1);
      bindSampler(flameAtlas,fire.flameAtlas,2);
      bindSampler(gasTextures[currentGas],fire.gasMap,3);
      bindWood(fire);
      bindSampler(emberMap,fire.emberMap,5);
      gl.activeTexture(gl.TEXTURE6);
      gl.bindTexture(gl.TEXTURE_3D,turbulence);
      gl.uniform1i(fire.turbulence,6);
      gl.uniform1f(fire.time,time);
      gl.uniform1f(fire.intensity,intensity);
      gl.uniform1f(fire.flameHeight,flameHeight);
      gl.drawArrays(gl.TRIANGLES,0,3);
      setCamera(sparks);
      bindWood(sparks);
      bindSampler(depthMap,sparks.depthMap,1);
      gl.uniform1f(sparks.time,time);
      gl.uniform1f(sparks.height,flameHeight);
      gl.uniform1f(sparks.intensity,intensity);
      gl.uniform1f(sparks.pixelRatio,pixelRatio);
      gl.uniform2f(sparks.viewport,width,height);
      gl.enable(gl.BLEND);
      gl.blendFunc(gl.ONE,gl.ONE_MINUS_SRC_ALPHA);
      gl.drawArrays(gl.POINTS,0,24);
      if (ash.count) {
        setCamera(ashProgram);
        bindSampler(depthMap,ashProgram.depthMap,1);
        gl.uniform2f(ashProgram.viewport,width,height);
        gl.uniform1f(ashProgram.pixelRatio,pixelRatio);
        gl.bindVertexArray(ashArray);
        gl.bindBuffer(gl.ARRAY_BUFFER,ashBuffer);
        gl.bufferData(gl.ARRAY_BUFFER,ash.vertices,gl.DYNAMIC_DRAW);
        gl.drawArrays(gl.POINTS,0,ash.count);
        gl.bindVertexArray(null);
      }
      gl.disable(gl.BLEND);
    }

    let grabDepth = 0, grabbedPoint = null;
    const previousPose = new Float32Array(pile.logMatrices);
    function stepPile(delta,reduced) {
      ash.setReducedMotion(reduced);
      if (pile.step(delta)) {
        if (previousPose.some((v,i) => Math.abs(v-pile.logMatrices[i])>(pile.active ? .009 : 0))) {
          updateObstacles(pile.logInverseMatrices);
          previousPose.set(pile.logMatrices);
        }
        redraw();
      }
      ash.advance(delta);
    }
    function rayAt(x,y) {
      return unit([0,1,2].map(i => view[6+i]+view[i]*x*framing[0]+view[3+i]*y*framing[1]));
    }
    function grab(index,point) {
      if (!pile.grab(index,point)) return false;
      grabbedPoint = [...point];
      grabDepth = point.reduce((sum,v,i)=>sum+(v-eye[i])*view[6+i],0);
      return true;
    }
    function beginGrab(x,y) {
      const hit = pile.pick(eye,rayAt(x,y));
      return hit ? grab(hit.index,hit.point) : false;
    }
    function moveGrab(x,y,depth=grabDepth) {
      if (!grabbedPoint) return;
      grabDepth = Math.max(5.7,Math.min(8.2,depth));
      const ray = rayAt(x,y);
      const axial = ray.reduce((sum,v,i)=>sum+v*view[6+i],0);
      grabbedPoint = eye.map((v,i)=>v+ray[i]*grabDepth/axial);
      pile.drag(grabbedPoint);
    }
    function release() {
      grabbedPoint = null;
      pile.release();
    }
    function select(i) {
      selected = i;
      redraw();
    }
    return {
      bake, draw, advance, stepPile, beginGrab, moveGrab, release, select, destroy,
      get active() { return pile.active; },
      get held() { return Boolean(grabbedPoint); },
      get logCount() { return billets.length; },
      get depth() { return grabDepth; },
      hit(x,y) { return Boolean(pile.pick(eye,rayAt(x,y))); },
      grabSelected(i) { return grab(i,pile.center(i)); },
      nudge(dx,dy,dz) {
        if (!grabbedPoint) return;
        grabbedPoint = grabbedPoint.map((v,i)=>v+[dx,dy,dz][i]);
        pile.drag(grabbedPoint);
      },
    };
  } catch (error) {
    destroy();
    throw error;
  }
}
