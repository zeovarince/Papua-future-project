(() => {
  const form = document.getElementById('galleryUploadForm');
  if (!form) return;

  const fileInput = document.getElementById('galleryPhoto');
  const cropButton = document.getElementById('galleryCropOpen');
  const status = document.getElementById('galleryCropStatus');
  const preview = document.getElementById('galleryCroppedPreview');
  const previewImage = document.getElementById('galleryCroppedPreviewImage');
  const previewDimensions = document.getElementById('galleryCroppedDimensions');
  const dialog = document.getElementById('galleryCropDialog');
  const cropImage = document.getElementById('galleryCropImage');
  const viewport = document.getElementById('galleryCropViewport');
  const ratioSelect = document.getElementById('galleryCropRatio');
  const zoomInput = document.getElementById('galleryCropZoom');
  const zoomValue = document.getElementById('galleryCropZoomValue');
  const applyButton = document.getElementById('galleryCropApply');

  if (!fileInput || !cropButton || !dialog || !cropImage || !viewport || !ratioSelect || !zoomInput || !applyButton) return;

  const crop = {
    sourceFile: null,
    acceptedFile: null,
    sourceUrl: null,
    previewUrl: null,
    naturalWidth: 0,
    naturalHeight: 0,
    ratio: 4 / 3,
    scale: 1,
    baseScale: 1,
    left: 0,
    top: 0,
    stageWidth: 0,
    stageHeight: 0,
    pointer: null,
  };

  const clamp = (value, min, max) => Math.min(max, Math.max(min, value));

  function setStatus(message, isReady = false) {
    status.textContent = message;
    status.classList.toggle('is-ready', isReady);
  }

  function selectedRatio() {
    if (ratioSelect.value === 'original') return crop.naturalWidth / crop.naturalHeight;
    const [width, height] = ratioSelect.value.split('/').map(Number);
    return width / height;
  }

  function clampPosition() {
    const imageWidth = crop.naturalWidth * crop.scale;
    const imageHeight = crop.naturalHeight * crop.scale;
    crop.left = clamp(crop.left, crop.stageWidth - imageWidth, 0);
    crop.top = clamp(crop.top, crop.stageHeight - imageHeight, 0);
  }

  function paintImage() {
    if (!crop.naturalWidth || !crop.stageWidth) return;
    clampPosition();
    cropImage.style.width = `${crop.naturalWidth * crop.scale}px`;
    cropImage.style.height = `${crop.naturalHeight * crop.scale}px`;
    cropImage.style.left = `${crop.left}px`;
    cropImage.style.top = `${crop.top}px`;
  }

  function layoutStage(reset = false) {
    if (!crop.naturalWidth || !crop.naturalHeight) return;
    crop.ratio = selectedRatio();
    const parentWidth = Math.max(1, viewport.parentElement.getBoundingClientRect().width);
    const maxHeight = Math.max(240, Math.min(window.innerHeight * 0.56, 560));
    const width = Math.max(1, Math.min(parentWidth, maxHeight * crop.ratio));
    crop.stageWidth = width;
    crop.stageHeight = width / crop.ratio;
    viewport.style.width = `${width}px`;
    viewport.style.aspectRatio = `${crop.ratio}`;

    if (reset) {
      crop.baseScale = Math.max(crop.stageWidth / crop.naturalWidth, crop.stageHeight / crop.naturalHeight);
      crop.scale = crop.baseScale;
      crop.left = (crop.stageWidth - crop.naturalWidth * crop.scale) / 2;
      crop.top = (crop.stageHeight - crop.naturalHeight * crop.scale) / 2;
      zoomInput.value = '1';
      zoomValue.textContent = '100%';
    }

    paintImage();
  }

  function openEditor() {
    if (!crop.sourceFile || !crop.sourceUrl) return;
    if (!dialog.open) dialog.showModal();
    window.requestAnimationFrame(() => layoutStage(true));
  }

  function clearNewSelection() {
    fileInput.value = '';
    if (crop.sourceUrl) URL.revokeObjectURL(crop.sourceUrl);
    crop.sourceUrl = null;
    crop.sourceFile = null;
    crop.acceptedFile = null;
    crop.naturalWidth = 0;
    crop.naturalHeight = 0;
    cropButton.disabled = true;
    preview.hidden = true;
    if (crop.previewUrl) URL.revokeObjectURL(crop.previewUrl);
    crop.previewUrl = null;
    previewImage.removeAttribute('src');
    cropImage.removeAttribute('src');
    setStatus('Pilih foto untuk mulai crop.');
  }

  function cancelEditor() {
    if (!crop.acceptedFile) clearNewSelection();
    if (dialog.open) dialog.close();
  }

  function loadSelection(file) {
    if (crop.sourceUrl) URL.revokeObjectURL(crop.sourceUrl);
    if (crop.previewUrl) URL.revokeObjectURL(crop.previewUrl);
    crop.sourceFile = file;
    crop.acceptedFile = null;
    crop.sourceUrl = URL.createObjectURL(file);
    crop.previewUrl = null;
    cropButton.disabled = false;
    preview.hidden = true;
    setStatus('Atur crop sebelum menyimpan foto.');
    cropImage.onload = () => {
      crop.naturalWidth = cropImage.naturalWidth;
      crop.naturalHeight = cropImage.naturalHeight;
      if (!crop.naturalWidth || !crop.naturalHeight) {
        cancelEditor();
        setStatus('Foto tidak dapat dibuka. Coba pilih file gambar lain.');
        return;
      }
      openEditor();
    };
    cropImage.onerror = () => {
      cancelEditor();
      setStatus('Foto tidak dapat dibuka. Coba pilih file gambar lain.');
    };
    cropImage.src = crop.sourceUrl;
  }

  fileInput.addEventListener('change', () => {
    const file = fileInput.files && fileInput.files[0];
    if (!file) return;
    if (!file.type.startsWith('image/')) {
      clearNewSelection();
      setStatus('Pilih file gambar JPEG, PNG, atau WebP.');
      return;
    }
    loadSelection(file);
  });

  cropButton.addEventListener('click', openEditor);
  document.getElementById('galleryCropClose')?.addEventListener('click', cancelEditor);
  document.getElementById('galleryCropCancel')?.addEventListener('click', cancelEditor);
  dialog.addEventListener('cancel', (event) => {
    event.preventDefault();
    cancelEditor();
  });
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) cancelEditor();
  });

  ratioSelect.addEventListener('change', () => layoutStage(true));

  zoomInput.addEventListener('input', () => {
    if (!crop.stageWidth) return;
    const centerSourceX = (crop.stageWidth / 2 - crop.left) / crop.scale;
    const centerSourceY = (crop.stageHeight / 2 - crop.top) / crop.scale;
    const zoom = Number(zoomInput.value);
    crop.scale = crop.baseScale * zoom;
    crop.left = crop.stageWidth / 2 - centerSourceX * crop.scale;
    crop.top = crop.stageHeight / 2 - centerSourceY * crop.scale;
    zoomValue.textContent = `${Math.round(zoom * 100)}%`;
    paintImage();
  });

  viewport.addEventListener('pointerdown', (event) => {
    if (!crop.stageWidth) return;
    crop.pointer = { id: event.pointerId, x: event.clientX, y: event.clientY, left: crop.left, top: crop.top };
    viewport.classList.add('is-dragging');
    viewport.setPointerCapture(event.pointerId);
  });

  viewport.addEventListener('pointermove', (event) => {
    if (!crop.pointer || crop.pointer.id !== event.pointerId) return;
    const rect = viewport.getBoundingClientRect();
    const ratioX = crop.stageWidth / rect.width;
    const ratioY = crop.stageHeight / rect.height;
    crop.left = crop.pointer.left + (event.clientX - crop.pointer.x) * ratioX;
    crop.top = crop.pointer.top + (event.clientY - crop.pointer.y) * ratioY;
    paintImage();
  });

  function finishDrag(event) {
    if (crop.pointer && crop.pointer.id === event.pointerId) crop.pointer = null;
    viewport.classList.remove('is-dragging');
  }
  viewport.addEventListener('pointerup', finishDrag);
  viewport.addEventListener('pointercancel', finishDrag);

  applyButton.addEventListener('click', () => {
    if (!crop.sourceFile || !crop.stageWidth) return;
    applyButton.disabled = true;
    const label = applyButton.querySelector('span');
    const originalLabel = label ? label.textContent : 'Gunakan crop';
    if (label) label.textContent = 'Memproses…';

    const sourceX = clamp(-crop.left / crop.scale, 0, crop.naturalWidth);
    const sourceY = clamp(-crop.top / crop.scale, 0, crop.naturalHeight);
    const sourceWidth = Math.min(crop.stageWidth / crop.scale, crop.naturalWidth - sourceX);
    const sourceHeight = Math.min(crop.stageHeight / crop.scale, crop.naturalHeight - sourceY);
    const outputScale = 1600 / Math.max(sourceWidth, sourceHeight);
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(sourceWidth * outputScale));
    canvas.height = Math.max(1, Math.round(sourceHeight * outputScale));
    const context = canvas.getContext('2d');

    if (!context) {
      applyButton.disabled = false;
      if (label) label.textContent = originalLabel;
      setStatus('Crop tidak dapat diproses di browser ini.');
      return;
    }

    context.drawImage(cropImage, sourceX, sourceY, sourceWidth, sourceHeight, 0, 0, canvas.width, canvas.height);
    const finish = (blob) => {
      if (!blob) {
        applyButton.disabled = false;
        if (label) label.textContent = originalLabel;
        setStatus('Crop gagal dibuat. Coba ulangi.');
        return;
      }

      try {
        const type = blob.type === 'image/webp' ? 'image/webp' : 'image/jpeg';
        const extension = type === 'image/webp' ? 'webp' : 'jpg';
        const croppedFile = new File([blob], `gallery-crop.${extension}`, { type, lastModified: Date.now() });
        const transfer = new DataTransfer();
        transfer.items.add(croppedFile);
        fileInput.files = transfer.files;
        crop.acceptedFile = croppedFile;
        if (crop.previewUrl) URL.revokeObjectURL(crop.previewUrl);
        crop.previewUrl = URL.createObjectURL(croppedFile);
        previewImage.src = crop.previewUrl;
        previewDimensions.textContent = `${canvas.width} × ${canvas.height} px · crop siap`;
        preview.hidden = false;
        setStatus('Crop siap. Foto akan diunggah setelah formulir disimpan.', true);
        if (dialog.open) dialog.close('applied');
      } catch (error) {
        setStatus('Browser tidak mendukung unggah hasil crop. Coba gunakan browser terbaru.');
      } finally {
        applyButton.disabled = false;
        if (label) label.textContent = originalLabel;
      }
    };

    canvas.toBlob((blob) => {
      if (blob) {
        finish(blob);
      } else {
        canvas.toBlob(finish, 'image/jpeg', 0.92);
      }
    }, 'image/webp', 0.92);
  });

  form.addEventListener('submit', (event) => {
    if (!crop.acceptedFile || !fileInput.files || !fileInput.files.length) {
      event.preventDefault();
      if (crop.sourceFile) {
        setStatus('Terapkan crop terlebih dahulu sebelum menyimpan foto.');
        openEditor();
      } else {
        setStatus('Pilih foto dokumentasi terlebih dahulu.');
        fileInput.focus();
      }
    }
  });

  window.addEventListener('resize', () => {
    if (dialog.open) layoutStage(true);
  });
})();
