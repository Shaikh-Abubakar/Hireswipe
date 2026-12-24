/* Choose or take a photo, crop it square, and shrink it to the size limit.
   The result replaces the file in <input data-crop="MAX_BYTES">. */
(() => {
  const root = document.querySelector('[data-photo]');
  if (!root) return;
  const find = selector => root.querySelector(selector);
  const input = find('[data-crop]');
  const fallback = find('[data-camera-file]');
  const preview = find('[data-preview]');
  const videoBox = find('[data-video-box]');
  const video = find('video');
  const cropBox = find('[data-crop-box]');
  const canvas = find('canvas');
  const zoom = find('[data-zoom]');
  const slot = input.form.querySelector('[data-error-for="picture"]');
  const context = canvas.getContext('2d');
  let image = null;
  let type = 'image/jpeg';
  let x = 0; // top left corner of the photo inside the crop square
  let y = 0;
  let stream = null;
  let current = 1; // scale used by the last draw

  const scale = () => Math.max(canvas.width / image.width, canvas.height / image.height) * Number(zoom.value);

  function draw() {
    const width = image.width * scale();
    const height = image.height * scale();
    x = Math.min(0, Math.max(canvas.width - width, x)); // the square is always full
    y = Math.min(0, Math.max(canvas.height - height, y));
    context.fillStyle = '#fff';
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.drawImage(image, x, y, width, height);
  }

  function stopCamera() {
    if (stream) stream.getTracks().forEach(track => track.stop());
    stream = null;
    videoBox.hidden = true;
  }

  async function load(source, sourceType) {
    try {
      image = await createImageBitmap(source);
    } catch (error) {
      slot.textContent = input.dataset.typeError;
      return;
    }
    type = sourceType;
    input.value = ''; // the uncropped original is never uploaded
    input.dataset.pending = '1';
    slot.textContent = '';
    zoom.value = 1;
    current = scale();
    cropBox.hidden = false;
    preview.hidden = true;
    x = (canvas.width - image.width * scale()) / 2;
    y = (canvas.height - image.height * scale()) / 2;
    draw();
  }

  function pick(picker) {
    const file = picker.files[0];
    if (!file) return;
    stopCamera();
    if (!['image/jpeg', 'image/png'].includes(file.type)) {
      picker.value = '';
      slot.textContent = input.dataset.typeError;
      return;
    }
    load(file, file.type);
  }
  input.addEventListener('change', () => pick(input));
  fallback.addEventListener('change', () => pick(fallback));

  find('[data-camera]').addEventListener('click', async () => {
    // Live camera needs https or localhost. Otherwise open the phone's camera.
    if (!navigator.mediaDevices?.getUserMedia) { fallback.click(); return; }
    stopCamera();
    try {
      stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
      video.srcObject = stream;
      await video.play();
      videoBox.hidden = false;
    } catch (error) {
      stopCamera();
      slot.textContent = root.dataset.cameraError;
    }
  });
  find('[data-shoot]').addEventListener('click', () => {
    if (!video.videoWidth) return;
    const shot = document.createElement('canvas');
    shot.width = video.videoWidth;
    shot.height = video.videoHeight;
    shot.getContext('2d').drawImage(video, 0, 0);
    stopCamera();
    load(shot, 'image/jpeg');
  });

  // Drag with mouse or finger.
  let last = null;
  canvas.addEventListener('pointerdown', event => {
    last = event;
    canvas.setPointerCapture(event.pointerId);
  });
  canvas.addEventListener('pointermove', event => {
    if (!last) return;
    const ratio = canvas.width / canvas.clientWidth;
    x += (event.clientX - last.clientX) * ratio;
    y += (event.clientY - last.clientY) * ratio;
    last = event;
    draw();
  });
  ['pointerup', 'pointercancel'].forEach(name => canvas.addEventListener(name, () => { last = null; }));

  // Zoom around the middle of the square.
  zoom.addEventListener('input', () => {
    const centre = canvas.width / 2;
    const next = scale();
    x = centre - (centre - x) * next / current;
    y = centre - (centre - y) * next / current;
    current = next;
    draw();
  });

  find('[data-use]').addEventListener('click', async () => {
    const source = canvas.width / scale(); // side of the crop, in photo pixels
    const output = document.createElement('canvas');
    let side = Math.max(1, Math.round(Math.min(1024, source)));
    let blob;
    do {
      output.width = output.height = side;
      const target = output.getContext('2d');
      target.fillStyle = '#fff';
      if (type === 'image/jpeg') target.fillRect(0, 0, side, side);
      target.drawImage(image, -x / scale(), -y / scale(), source, source, 0, 0, side, side);
      blob = await new Promise(done => output.toBlob(done, type, 0.85));
      side = Math.floor(side * 0.8);
    } while (blob && blob.size > Number(input.dataset.crop) && side > 0);

    const files = new DataTransfer();
    files.items.add(new File([blob], type === 'image/png' ? 'photo.png' : 'photo.jpg', { type }));
    input.files = files.files;
    delete input.dataset.pending;
    preview.src = URL.createObjectURL(blob);
    preview.hidden = false;
    cropBox.hidden = true;
    slot.textContent = '';
    input.removeAttribute('aria-invalid');
  });

  window.addEventListener('pagehide', stopCamera);
})();
