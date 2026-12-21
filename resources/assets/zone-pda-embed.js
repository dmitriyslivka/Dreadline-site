(() => {
  const frame = document.querySelector('[data-zone-pda-prototype-frame]');
  if (!frame) return;

  let contentObserver = null;

  const updateFrameHeight = () => {
    const frameDocument = frame.contentDocument;
    if (!frameDocument?.body) return;

    const body = frameDocument.body;
    const height = Math.max(body.scrollHeight, body.offsetHeight);

    if (height > 0) frame.style.height = Math.ceil(height) + 'px';
  };

  const connectFrame = () => {
    const frameWindow = frame.contentWindow;
    const frameDocument = frame.contentDocument;
    if (!frameWindow || !frameDocument?.body) return;

    updateFrameHeight();
    frameWindow.addEventListener('resize', updateFrameHeight, { passive: true });

    if (typeof frameWindow.ResizeObserver === 'function' && !contentObserver) {
      contentObserver = new frameWindow.ResizeObserver(updateFrameHeight);
      contentObserver.observe(frameDocument.body);
    }
  };

  frame.addEventListener('load', connectFrame);
  window.addEventListener('resize', updateFrameHeight, { passive: true });

  if (frame.contentDocument?.readyState === 'complete') connectFrame();
})();
