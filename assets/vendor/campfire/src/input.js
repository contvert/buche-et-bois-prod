// A grab starts only on wood. Empty space retains the page's native touch scrolling.
export function connectInput(canvas, status, current, wake) {
  const win = canvas.ownerDocument.defaultView;
  const events = new win.AbortController();
  const listen = (target,type,fn,options={}) => target.addEventListener(type,fn,{...options,signal:events.signal});
  let pointer = null, finger = null, chosen = -1;
  let lastY = 0;
  function coordinates(point) {
    const r = canvas.getBoundingClientRect();
    return [2*(point.clientX-r.left)/r.width-1,1-2*(point.clientY-r.top)/r.height];
  }
  function begin(point) {
    const scene = current();
    if (!scene || scene.held || !scene.beginGrab(...coordinates(point))) return false;
    if (chosen !== -1) scene.select(-1);
    chosen = -1;
    lastY = coordinates(point)[1];
    canvas.dataset.held = '';
    wake();
    return true;
  }
  function drag(point,depthGesture=false) {
    const scene = current();
    if (!scene?.held) return;
    const [x,y] = coordinates(point);
    if (depthGesture) scene.moveGrab(x,lastY,scene.depth+(y-lastY)*1.7);
    else scene.moveGrab(x,y);
    lastY = y;
  }
  function release() {
    const wasHeld = current()?.held;
    current()?.release();
    pointer = null;
    finger = null;
    delete canvas.dataset.held;
    if (wasHeld) wake();
  }

  listen(canvas,'pointerdown', event => {
    if (event.pointerType==='touch' || event.button!==0 || !begin(event)) return;
    pointer = event.pointerId;
    canvas.setPointerCapture(pointer);
    event.preventDefault();
  });
  listen(canvas,'pointermove', event => {
    if (event.pointerType==='touch') return;
    if (pointer===event.pointerId) drag(event,event.shiftKey);
    else canvas.toggleAttribute('data-grabbable',Boolean(current()?.hit(...coordinates(event))));
  });
  for (const type of ['pointerup','pointercancel','lostpointercapture']) {
    listen(canvas,type,event => { if (event.pointerId===pointer) release(); });
  }
  listen(canvas,'pointerleave',() => { delete canvas.dataset.grabbable; });
  listen(canvas,'touchstart',event => {
    if (event.touches.length!==1 || finger!==null) return;
    const touch = event.changedTouches[0];
    if (begin(touch)) {
      finger = touch.identifier;
      event.preventDefault();
    }
  },{passive:false});
  listen(canvas,'touchmove',event => {
    const touch = Array.from(event.changedTouches).find(t=>t.identifier===finger);
    if (touch) { event.preventDefault(); drag(touch); }
  },{passive:false});
  for (const type of ['touchend','touchcancel']) {
    listen(canvas,type,event => {
      if (Array.from(event.changedTouches).some(t=>t.identifier===finger)) release();
    });
  }

  listen(canvas,'keydown',event => {
    const scene = current();
    if (!scene || pointer!==null || finger!==null) return;
    const key = event.key;
    if (!['ArrowLeft','ArrowRight','ArrowUp','ArrowDown',' ','Enter','Escape'].includes(key)) return;
    event.preventDefault();
    if (chosen<0) chosen = scene.logCount-1;
    if (key==='Escape' || ((key===' ' || key==='Enter') && scene.held)) {
      if (event.repeat) return;
      release();
      status.textContent = 'Log released.';
    } else if (key===' ' || key==='Enter') {
      if (event.repeat) return;
      scene.select(chosen);
      scene.grabSelected(chosen);
      status.textContent = 'Log held. Use the arrow keys to move it. Hold Shift to move in depth.';
      wake();
    } else if (scene.held) {
      const dx = key==='ArrowLeft' ? -.13 : key==='ArrowRight' ? .13 : 0;
      const lift = key==='ArrowDown' ? -.13 : key==='ArrowUp' ? .13 : 0;
      scene.nudge(dx,event.shiftKey ? 0 : lift,event.shiftKey ? -lift : 0);
    } else {
      chosen = (chosen+scene.logCount+(key==='ArrowLeft' || key==='ArrowDown' ? -1 : 1))%scene.logCount;
      scene.select(chosen);
      status.textContent = 'Log '+(chosen+1)+' of '+scene.logCount+'. Press Space to grab.';
      wake();
    }
  });
  listen(canvas,'blur',() => {
    release();
    if (chosen>=0) current()?.select(-1);
    chosen = -1;
    wake();
  });
  listen(win,'blur',release);
  return () => events.abort();
}
