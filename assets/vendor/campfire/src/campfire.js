import { createRenderer } from './renderer.js';
import { connectInput } from './input.js';

import { materials as sources, normalize } from './configuration.js';

const stillTime = 4.4;

export function mountCampfire(host, options = {}) {
  let configuration = normalize(options);
  const doc = host.ownerDocument;
  const win = doc.defaultView;
  const root = doc.createElement('div');
  const canvas = doc.createElement('canvas');
  const poster = doc.createElement('img');
  root.className = 'campfire';
  const status = doc.createElement('span');
  status.className = 'campfire__status';
  status.setAttribute('role','status');
  canvas.tabIndex = 0;
  canvas.setAttribute('role','group');
  canvas.setAttribute('aria-label','Campfire. Drag a log to move it. With the keyboard, choose a log with the arrow keys, then press Space to grab or release.');
  poster.alt = '';
  poster.hidden = true;
  root.append(canvas,poster,status);
  host.append(root);

  let renderer = null;
  let materials;
  let elapsed = stillTime;
  let previous = null;
  let frame = 0;
  let visible = false;
  let disposed = false;
  let mode = 'loading';
  let loadError = '';
  let settleReady, rejectReady;
  const ready = new Promise((resolve, reject) => { settleReady = resolve; rejectReady = reject; });
  const motion = win.matchMedia('(prefers-reduced-motion: reduce)');
  const gl = canvas.getContext('webgl2',{alpha:true, premultipliedAlpha:true, antialias:false, stencil:false});
  function paint() {
    renderer?.draw(elapsed, configuration.flameHeight / 100, configuration.fireIntensity / 100);
  }
  function animate(now) {
    frame = 0;
    if (previous !== null) {
      const delta = Math.min((now-previous)/1000,.10);
      renderer.stepPile(delta,motion.matches);
      if (!motion.matches) {
        elapsed += delta;
        renderer.advance(delta, configuration.flameHeight / 100, configuration.fireIntensity / 100);
      }
    }
    previous = now;
    paint();
    if (!motion.matches || renderer.active) frame = win.requestAnimationFrame(animate);
    else previous = null;
  }
  function schedule() {
    if (frame) win.cancelAnimationFrame(frame);
    frame = 0;
    previous = null;
    if (!disposed && renderer && visible && (!motion.matches || renderer.active) && !doc.hidden) frame = win.requestAnimationFrame(animate);
  }
  const disconnectInput = connectInput(canvas,status,()=>renderer,()=>{ paint(); schedule(); });
  function resize() {
    if (!renderer) return;
    const box = canvas.getBoundingClientRect();
    renderer.bake(box.width,box.height,win.devicePixelRatio || 1);
    paint();
  }
  function getState() {
    return {
      status: disposed ? 'destroyed' : mode === 'error' ? 'error' : mode === 'loading' ? 'loading' : 'ready',
      ready: !disposed && (mode === 'live' || mode === 'still'),
      renderMode: mode, loadError, reducedMotion: motion.matches,
      configuration: { ...configuration },
    };
  }
  async function showStill(error) {
    canvas.hidden = true;
    poster.src = sources.still;
    poster.hidden = false;
    poster.alt = 'Campfire with split oak, glowing coals and rising flames';
    try {
      await poster.decode();
    } catch (decodeError) {
      error ??= decodeError;
    }
    if (disposed || poster.hidden) return;
    mode = error ? 'error' : 'still';
    loadError = error ? String(error.message || error) : '';
    if (error) rejectReady(error);
    else settleReady(getState());
  }
  function start() {
    if (disposed || !materials || gl?.isContextLost()) return;
    if (!gl) {
      showStill();
      return;
    }
    try {
      elapsed = stillTime;
      renderer = createRenderer(gl,materials,stillTime);
      canvas.hidden = false;
      poster.hidden = true;
      resize();
      mode = 'live';
      loadError = '';
      settleReady(getState());
      schedule();
    } catch (error) {
      renderer?.destroy();
      renderer = null;
      console.error('Campfire renderer:',error);
      showStill(error);
    }
  }
  function motionChanged() {
    paint();
    schedule();
  }
  function lost(event) {
    event.preventDefault();
    renderer?.destroy();
    renderer = null;
    schedule();
    showStill();
  }
  const size = new win.ResizeObserver(resize);
  size.observe(root);
  const view = new win.IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    schedule();
  });
  view.observe(root);
  motion.addEventListener('change',motionChanged);
  doc.addEventListener('visibilitychange',schedule);
  canvas.addEventListener('webglcontextlost',lost);
  canvas.addEventListener('webglcontextrestored',start);
  if (gl) {
    Promise.all([sources.oak, sources.flame, sources.gas].map(async url => {
      const image = new win.Image();
      image.src = url;
      await image.decode();
      return image;
    })).then(images => {
      if (disposed) return;
      materials = images;
      start();
    }).catch(error => {
      if (!disposed) {
        console.error('Campfire materials:',error);
        showStill(error);
      }
    });
  } else {
    showStill();
  }
  return {
    root, ready, getState,
    async update(patch = {}) {
      if (disposed) throw new Error('Campfire has been destroyed.');
      configuration = normalize({ ...configuration, ...patch });
      paint();
      await ready;
      return getState();
    },
    destroy() {
      if (disposed) return;
      disposed = true;
      settleReady(getState());
      schedule();
      disconnectInput();
      view.disconnect();
      size.disconnect();
      motion.removeEventListener('change',motionChanged);
      doc.removeEventListener('visibilitychange',schedule);
      canvas.removeEventListener('webglcontextlost',lost);
      canvas.removeEventListener('webglcontextrestored',start);
      renderer?.destroy();
      if (gl && !gl.isContextLost()) gl.getExtension('WEBGL_lose_context')?.loseContext();
      materials = null;
      root.remove();
    },
  };
}
