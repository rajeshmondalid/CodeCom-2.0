(() => {
    const organizers = document.getElementById('about-organizers');
    const dialog = document.getElementById('about-photo-dialog');
    const canvas = dialog.querySelector('canvas');
    const context = canvas.getContext('2d');
    const zoom = dialog.querySelector('[name="zoom"]');
    const horizontal = dialog.querySelector('[name="horizontal"]');
    const vertical = dialog.querySelector('[name="vertical"]');
    const apply = dialog.querySelector('[data-crop-apply]');
    let source;
    let picker;
    let drag;

    function cropBounds() {
        const side = Math.min(source.naturalWidth, source.naturalHeight) / Number(zoom.value);
        return { side, width: source.naturalWidth - side, height: source.naturalHeight - side };
    }

    function draw() {
        const { side, width, height } = cropBounds();
        context.fillStyle = '#fff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(source, width * horizontal.value / 100, height * vertical.value / 100,
            side, side, 0, 0, canvas.width, canvas.height);
    }

    function showPreview(row, src) {
        const preview = row.querySelector('[data-photo-preview]');
        if (src) {
            preview.src = src;
        } else {
            preview.removeAttribute('src');
        }
        preview.hidden = !src;
    }

    function showPendingCrop(row) {
        const crop = row.querySelector('[data-photo-crop]').value;
        if (/^[A-Za-z0-9+/]+={0,2}$/.test(crop)) {
            showPreview(row, 'data:image/jpeg;base64,' + crop);
            row.querySelector('[data-photo-status]').textContent = 'Crop ready. Save the About page to publish it.';
        }
    }

    organizers.querySelectorAll('[data-organizer]').forEach(showPendingCrop);
    organizers.addEventListener('input', event => {
        if (!event.target.matches('[data-photo-url]')) return;
        const row = event.target.closest('[data-organizer]');
        row.querySelector('[data-photo-crop]').value = '';
        row.querySelector('[data-photo-status]').textContent = '';
        showPreview(row, '');
    });

    organizers.addEventListener('change', async event => {
        const input = event.target;
        if (!input.matches('[data-photo-picker]') || !input.files.length || dialog.open) return;
        const row = input.closest('[data-organizer]');
        const status = row.querySelector('[data-photo-status]');
        const [file] = input.files;
        input.value = '';
        if (file.size > 15 * 1024 * 1024) {
            status.textContent = 'Choose an image smaller than 15 MB.';
            return;
        }
        input.disabled = true;
        const url = URL.createObjectURL(file);
        try {
            const image = new Image();
            image.src = url;
            await image.decode();
            if (!row.isConnected || dialog.open) return;
            source = image;
            picker = input;
            zoom.value = '1';
            horizontal.value = '50';
            vertical.value = '50';
            draw();
            dialog.showModal();
        } catch {
            status.textContent = 'This photo could not be opened. Try a JPG, PNG, or WebP image.';
        } finally {
            URL.revokeObjectURL(url);
            input.disabled = false;
        }
    });

    for (const control of [zoom, horizontal, vertical]) {
        control.addEventListener('input', draw);
    }

    canvas.addEventListener('pointerdown', event => {
        if (event.button !== 0 || drag) return;
        canvas.setPointerCapture(event.pointerId);
        drag = { id: event.pointerId, x: event.clientX, y: event.clientY, left: Number(horizontal.value), top: Number(vertical.value) };
    });
    canvas.addEventListener('pointermove', event => {
        if (drag?.id !== event.pointerId) return;
        const { side, width, height } = cropBounds();
        const scale = side / canvas.getBoundingClientRect().width;
        if (width > 0) horizontal.value = drag.left - 100 * (event.clientX - drag.x) * scale / width;
        if (height > 0) vertical.value = drag.top - 100 * (event.clientY - drag.y) * scale / height;
        draw();
    });
    canvas.addEventListener('lostpointercapture', () => { drag = null; });

    dialog.querySelector('[data-crop-cancel]').addEventListener('click', () => dialog.close());
    apply.addEventListener('click', () => {
        const row = picker.closest('[data-organizer]');
        const crop = canvas.toDataURL('image/jpeg', .86).split(',')[1];
        row.querySelector('[data-photo-crop]').value = crop;
        row.querySelector('[data-photo-url]').value = '';
        showPendingCrop(row);
        dialog.close();
    });
    dialog.addEventListener('close', () => {
        picker.focus();
        picker = null;
        source = null;
        drag = null;
    });
})();
