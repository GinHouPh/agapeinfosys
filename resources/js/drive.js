/**
 * Agape Drive explorer interactions: drag-and-drop uploads (files & folders),
 * grid/list view persistence, bulk selection, modals, and file preview.
 */
const initDriveExplorer = () => {
    const root = document.getElementById('drive-explorer');
    if (!root) {
        return;
    }

    const uploadUrl = root.dataset.uploadUrl;
    const teamId = root.dataset.teamId;
    const parentId = root.dataset.parentId;
    const csrf = root.dataset.csrf;
    const statusBox = document.getElementById('drive-upload-status');

    const uploadFiles = async (fileList) => {
        if (!fileList || fileList.length === 0) {
            return;
        }

        const formData = new FormData();
        formData.append('team_id', teamId);
        if (parentId) {
            formData.append('parent_id', parentId);
        }

        Array.from(fileList).forEach((file) => {
            formData.append('files[]', file);
            formData.append('relative_paths[]', file.webkitRelativePath || '');
        });

        if (statusBox) {
            statusBox.classList.remove('hidden');
            statusBox.textContent = `Uploading ${fileList.length} file(s)...`;
        }

        try {
            const response = await fetch(uploadUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                },
                body: formData,
            });

            if (!response.ok) {
                const payload = await response.json().catch(() => ({}));
                throw new Error(payload.message || 'Upload failed.');
            }

            window.location.reload();
        } catch (error) {
            if (statusBox) {
                statusBox.textContent = error.message;
            }
        }
    };

    const fileInput = document.getElementById('drive-file-input');
    const folderInput = document.getElementById('drive-folder-input');
    if (fileInput) {
        fileInput.addEventListener('change', (e) => uploadFiles(e.target.files));
    }
    if (folderInput) {
        folderInput.addEventListener('change', (e) => uploadFiles(e.target.files));
    }

    const dropzone = document.getElementById('drive-dropzone');
    if (dropzone) {
        ['dragenter', 'dragover'].forEach((evt) => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                dropzone.classList.add('ring-2', 'ring-accent');
            });
        });
        ['dragleave', 'drop'].forEach((evt) => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                dropzone.classList.remove('ring-2', 'ring-accent');
            });
        });
        dropzone.addEventListener('drop', (e) => {
            if (e.dataTransfer?.files?.length) {
                uploadFiles(e.dataTransfer.files);
            }
        });
    }

    // Grid / List toggle
    const listView = document.getElementById('drive-list-view');
    const gridView = document.getElementById('drive-grid-view');
    const applyView = (mode) => {
        if (!listView || !gridView) {
            return;
        }
        const isGrid = mode === 'grid';
        listView.classList.toggle('hidden', isGrid);
        gridView.classList.toggle('hidden', !isGrid);
        localStorage.setItem('agape_drive_view', mode);
    };
    applyView(localStorage.getItem('agape_drive_view') || 'list');

    document.querySelectorAll('[data-drive-view]').forEach((btn) => {
        btn.addEventListener('click', () => applyView(btn.dataset.driveView));
    });

    // Bulk selection
    const bulkBar = document.getElementById('drive-bulk-bar');
    const bulkCount = document.getElementById('drive-bulk-count');
    const selectAll = document.getElementById('drive-select-all');
    const checkboxes = Array.from(document.querySelectorAll('.drive-item-checkbox'));

    const syncBulk = () => {
        const selected = Array.from(new Set(checkboxes.filter((c) => c.checked).map((c) => c.value)));
        if (bulkBar && bulkCount) {
            bulkBar.classList.toggle('hidden', selected.length === 0);
            bulkBar.classList.toggle('flex', selected.length > 0);
            bulkCount.textContent = String(selected.length);
        }
        document.querySelectorAll('.drive-bulk-inputs').forEach((container) => {
            container.innerHTML = '';
            selected.forEach((id) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'item_ids[]';
                input.value = id;
                container.appendChild(input);
            });
        });
    };

    if (selectAll) {
        selectAll.addEventListener('change', () => {
            checkboxes.forEach((cb) => {
                cb.checked = selectAll.checked;
            });
            syncBulk();
        });
    }
    checkboxes.forEach((cb) => cb.addEventListener('change', syncBulk));

    // Modals
    document.querySelectorAll('[data-drive-modal-open]').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.getElementById(btn.dataset.driveModalOpen)?.classList.remove('hidden');
        });
    });
    document.querySelectorAll('[data-drive-modal-close]').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.getElementById(btn.dataset.driveModalClose)?.classList.add('hidden');
        });
    });

    // Rename modal
    document.querySelectorAll('[data-drive-rename]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const form = document.getElementById('drive-rename-form');
            const input = document.getElementById('drive-rename-input');
            if (form && input) {
                form.action = btn.dataset.action;
                input.value = btn.dataset.name;
                document.getElementById('drive-rename-modal')?.classList.remove('hidden');
            }
        });
    });

    // Move modal
    document.querySelectorAll('[data-drive-move]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const form = document.getElementById('drive-move-form');
            const label = document.getElementById('drive-move-label');
            if (form && label) {
                form.action = btn.dataset.action;
                label.textContent = btn.dataset.name;
                document.getElementById('drive-move-modal')?.classList.remove('hidden');
            }
        });
    });

    // File preview modal
    document.querySelectorAll('[data-drive-preview]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const modal = document.getElementById('drive-preview-modal');
            const title = document.getElementById('drive-preview-title');
            const body = document.getElementById('drive-preview-body');
            const dl = document.getElementById('drive-preview-download');
            if (!modal || !title || !body || !dl) {
                return;
            }

            const url = btn.dataset.previewUrl;
            const mime = btn.dataset.mime || '';
            title.textContent = btn.dataset.name || 'Preview';
            dl.href = btn.dataset.downloadUrl || '#';
            body.innerHTML = '';

            if (mime.startsWith('image/')) {
                const img = document.createElement('img');
                img.src = url;
                img.className = 'max-h-[65vh] rounded object-contain';
                body.appendChild(img);
            } else if (mime === 'application/pdf') {
                const iframe = document.createElement('iframe');
                iframe.src = url;
                iframe.className = 'w-full h-[65vh] rounded';
                body.appendChild(iframe);
            } else if (mime.startsWith('video/')) {
                const video = document.createElement('video');
                video.src = url;
                video.controls = true;
                video.className = 'max-h-[65vh] rounded';
                body.appendChild(video);
            } else if (mime.startsWith('audio/')) {
                const audio = document.createElement('audio');
                audio.src = url;
                audio.controls = true;
                body.appendChild(audio);
            } else {
                const msg = document.createElement('p');
                msg.className = 'text-sm text-muted py-12';
                msg.textContent = 'Inline preview is not available for this file type. Use Download to open it.';
                body.appendChild(msg);
            }

            modal.classList.remove('hidden');
        });
    });
};

document.addEventListener('DOMContentLoaded', initDriveExplorer);
