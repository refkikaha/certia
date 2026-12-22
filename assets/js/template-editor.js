document.addEventListener('DOMContentLoaded', function () {
    const canvasWrap = document.getElementById('canvasWrap');
    const modal = document.getElementById('fieldModal');
    const form = document.getElementById('fieldForm');
    const fieldList = document.getElementById('fieldList');
    const fieldCount = document.getElementById('fieldCount');
    const emptyHint = document.getElementById('emptyFieldHint');

    let draggingMarker = null;

    // ==== Klik di gambar -> buka modal buat field baru ====
    canvasWrap.addEventListener('click', function (e) {
        if (e.target.closest('.field-marker')) return; // klik marker jangan buka modal baru
        const rect = canvasWrap.getBoundingClientRect();
        const xPct = ((e.clientX - rect.left) / rect.width) * 100;
        const yPct = ((e.clientY - rect.top) / rect.height) * 100;
        openModal(null, xPct, yPct);
    });

    // ==== Drag marker yang sudah ada ====
    canvasWrap.addEventListener('mousedown', function (e) {
        const marker = e.target.closest('.field-marker');
        if (!marker) return;
        e.stopPropagation();
        draggingMarker = marker;
    });

    document.addEventListener('mousemove', function (e) {
        if (!draggingMarker) return;
        const rect = canvasWrap.getBoundingClientRect();
        let xPct = ((e.clientX - rect.left) / rect.width) * 100;
        let yPct = ((e.clientY - rect.top) / rect.height) * 100;
        xPct = Math.max(0, Math.min(100, xPct));
        yPct = Math.max(0, Math.min(100, yPct));
        draggingMarker.style.left = xPct + '%';
        draggingMarker.style.top = yPct + '%';
    });

    document.addEventListener('mouseup', function () {
        if (!draggingMarker) return;
        const id = draggingMarker.dataset.id;
        const xPct = parseFloat(draggingMarker.style.left);
        const yPct = parseFloat(draggingMarker.style.top);
        saveFieldPosition(id, xPct, yPct);
        draggingMarker = null;
    });

    // ==== Edit field lewat tombol Edit ====
    fieldList.addEventListener('click', function (e) {
        const editBtn = e.target.closest('.btn-edit-field');
        const delBtn = e.target.closest('.btn-del-field');

        if (editBtn) {
            const id = editBtn.dataset.id;
            fetch('/api_field.php?action=get&id=' + id)
                .then(r => r.json())
                .then(data => openModal(data));
        }

        if (delBtn) {
            const id = delBtn.dataset.id;
            if (!confirm('Hapus field ini?')) return;
            fetch('/api_field.php?action=delete&id=' + id, { method: 'POST' })
                .then(r => r.json())
                .then(() => {
                    document.querySelector('.field-marker[data-id="' + id + '"]')?.remove();
                    document.querySelector('.field-list-item[data-id="' + id + '"]')?.remove();
                    updateCount();
                });
        }
    });

    function openModal(data, xPct, yPct) {
        form.reset();
        document.getElementById('f_field_id').value = data?.id || '';
        document.getElementById('f_field_key').value = data?.field_key || '';
        document.getElementById('f_font_size').value = data?.font_size || 32;
        document.getElementById('f_font_color').value = data?.font_color || '#000000';
        document.getElementById('f_font_family').value = data?.font_family || 'playfair';
        updateFontPreview();
        document.getElementById('f_align').value = data?.align || 'center';
        document.getElementById('f_max_width').value = data?.max_width || 80;
        document.getElementById('f_pos_x').value = data ? data.pos_x : xPct;
        document.getElementById('f_pos_y').value = data ? data.pos_y : yPct;
        document.getElementById('modalTitle').textContent = data ? 'Edit Field' : 'Field Baru';
        modal.style.display = 'flex';
    }

    document.getElementById('btnCancelModal').addEventListener('click', () => {
        modal.style.display = 'none';
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const formData = new FormData(form);
        const action = formData.get('field_id') ? 'update' : 'create';
        formData.append('action', action);

        fetch('/api_field.php', { method: 'POST', body: formData })
            .then(r => r.json())
            .then(data => {
                if (data.error) {
                    alert(data.error);
                    return;
                }
                modal.style.display = 'none';
                location.reload(); // simple reload biar marker + list sinkron
            });
    });

    // Preview langsung: teks contoh tampil dengan font & warna yang dipilih
    function updateFontPreview() {
        const prev = document.getElementById('fontPreview');
        prev.style.fontFamily = "'cert-" + document.getElementById('f_font_family').value + "', serif";
        prev.style.color = document.getElementById('f_font_color').value;
    }
    document.getElementById('f_font_family').addEventListener('change', updateFontPreview);
    document.getElementById('f_font_color').addEventListener('input', updateFontPreview);

    function saveFieldPosition(id, xPct, yPct) {
        const formData = new FormData();
        formData.append('action', 'move');
        formData.append('field_id', id);
        formData.append('pos_x', xPct.toFixed(2));
        formData.append('pos_y', yPct.toFixed(2));
        fetch('/api_field.php', { method: 'POST', body: formData });
    }

    function updateCount() {
        const n = fieldList.querySelectorAll('.field-list-item').length;
        fieldCount.textContent = n;
        if (n === 0 && emptyHint) emptyHint.style.display = 'block';
    }
});
