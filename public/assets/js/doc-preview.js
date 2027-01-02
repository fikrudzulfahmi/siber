(function () {
    'use strict';

    const CDN = {
        jszip: 'https://cdn.jsdelivr.net/npm/jszip@3.10.1/dist/jszip.min.js',
        docxPreview: 'https://cdn.jsdelivr.net/npm/docx-preview@0.3.3/dist/docx-preview.min.js',
        xlsx: 'https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js',
    };

    const scriptCache = new Map();
    let modalEl = null;
    let titleEl = null;
    let extEl = null;
    let bodyEl = null;
    let openTabEl = null;
    let downloadEl = null;
    let requestToken = 0;

    function loadScript(url) {
        if (scriptCache.has(url)) {
            return scriptCache.get(url);
        }

        const promise = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = url;
            script.async = true;
            script.crossOrigin = 'anonymous';
            script.onload = () => resolve();
            script.onerror = () => {
                scriptCache.delete(url);
                script.remove();
                reject(new Error('Gagal memuat library viewer dari CDN.'));
            };
            document.head.appendChild(script);
        });

        scriptCache.set(url, promise);
        return promise;
    }

    function getExtension(url) {
        try {
            const parsed = new URL(url, window.location.href);
            const path = parsed.pathname || '';
            const dot = path.lastIndexOf('.');
            if (dot === -1 || dot === path.length - 1) return '';
            return path.slice(dot + 1).toLowerCase();
        } catch {
            const clean = String(url || '').split(/[?#]/)[0];
            const dot = clean.lastIndexOf('.');
            if (dot === -1 || dot === clean.length - 1) return '';
            return clean.slice(dot + 1).toLowerCase();
        }
    }

    function getFileName(url) {
        try {
            const parsed = new URL(url, window.location.href);
            const seg = parsed.pathname.split('/').pop() || 'dokumen';
            return decodeURIComponent(seg);
        } catch {
            const clean = String(url || '').split(/[?#]/)[0];
            return clean.split('/').pop() || 'dokumen';
        }
    }

    function ensureModal() {
        if (modalEl) return;

        modalEl = document.createElement('div');
        modalEl.className = 'modal fade';
        modalEl.id = 'siberDocPreviewModal';
        modalEl.tabIndex = -1;
        modalEl.setAttribute('aria-labelledby', 'siberDocPreviewTitle');
        modalEl.setAttribute('aria-hidden', 'true');

        modalEl.innerHTML = [
            '<div class="modal-dialog modal-xl modal-dialog-scrollable modal-fullscreen-md-down">',
            '  <div class="modal-content">',
            '    <div class="modal-header align-items-center">',
            '      <div class="d-flex align-items-center gap-2 text-truncate pe-2">',
            '        <h5 class="modal-title text-truncate mb-0" id="siberDocPreviewTitle">Preview Dokumen</h5>',
            '        <span class="badge bg-secondary text-uppercase d-none" id="siberDocPreviewExt"></span>',
            '      </div>',
            '      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>',
            '    </div>',
            '    <div class="modal-body p-0" id="siberDocPreviewBody"></div>',
            '    <div class="modal-footer flex-wrap gap-2">',
            '      <a href="#" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm d-none mb-0" id="siberDocPreviewOpenTab">Buka Tab Baru</a>',
            '      <a href="#" download class="btn btn-success btn-sm mb-0" id="siberDocPreviewDownload">Download</a>',
            '      <button type="button" class="btn btn-secondary btn-sm mb-0" data-bs-dismiss="modal">Tutup</button>',
            '    </div>',
            '  </div>',
            '</div>',
        ].join('');

        document.body.appendChild(modalEl);

        titleEl = modalEl.querySelector('#siberDocPreviewTitle');
        extEl = modalEl.querySelector('#siberDocPreviewExt');
        bodyEl = modalEl.querySelector('#siberDocPreviewBody');
        openTabEl = modalEl.querySelector('#siberDocPreviewOpenTab');
        downloadEl = modalEl.querySelector('#siberDocPreviewDownload');

        modalEl.addEventListener('hidden.bs.modal', () => {
            requestToken += 1;
            bodyEl.replaceChildren();
        });
    }

    function showLoading(message) {
        const wrap = document.createElement('div');
        wrap.className = 'doc-preview-loading';

        const spinner = document.createElement('div');
        spinner.className = 'spinner-border text-success mb-3';
        spinner.setAttribute('role', 'status');

        const sr = document.createElement('span');
        sr.className = 'visually-hidden';
        sr.textContent = 'Memuat...';
        spinner.appendChild(sr);

        const text = document.createElement('p');
        text.className = 'text-muted mb-0';
        text.textContent = message || 'Memuat dokumen...';

        wrap.appendChild(spinner);
        wrap.appendChild(text);
        bodyEl.replaceChildren(wrap);
    }

    function showFallback(heading, message, url, fileName, isError) {
        const wrap = document.createElement('div');
        wrap.className = 'doc-preview-fallback';

        const alert = document.createElement('div');
        alert.className = isError ? 'alert alert-danger mb-3' : 'alert alert-light border mb-3';
        alert.setAttribute('role', isError ? 'alert' : 'status');

        const title = document.createElement('h6');
        title.className = 'mb-2';
        title.textContent = heading;

        const desc = document.createElement('p');
        desc.className = 'mb-0 text-sm';
        desc.textContent = message;

        alert.appendChild(title);
        alert.appendChild(desc);

        const dl = document.createElement('a');
        dl.href = url;
        dl.setAttribute('download', fileName);
        dl.className = 'btn btn-success btn-sm mb-0';
        dl.textContent = 'Download File';

        wrap.appendChild(alert);
        wrap.appendChild(dl);
        bodyEl.replaceChildren(wrap);
    }

    async function fetchArrayBuffer(url) {
        const res = await fetch(url, { credentials: 'same-origin' });
        if (!res.ok) {
            throw new Error(`File gagal dimuat (HTTP ${res.status}).`);
        }
        return res.arrayBuffer();
    }

    function renderPdf(url, title) {
        const iframe = document.createElement('iframe');
        iframe.className = 'doc-preview-iframe';
        iframe.src = url;
        iframe.title = title;
        bodyEl.replaceChildren(iframe);
    }

    function renderImage(url, title) {
        const wrap = document.createElement('div');
        wrap.className = 'doc-preview-img-wrap';

        const img = document.createElement('img');
        img.className = 'img-fluid d-block mx-auto doc-preview-img';
        img.src = url;
        img.alt = title;

        wrap.appendChild(img);
        bodyEl.replaceChildren(wrap);
    }

    async function renderDocx(url, token, fileName) {
        showLoading('Memuat dokumen Word...');
        await loadScript(CDN.jszip);
        await loadScript(CDN.docxPreview);

        if (!window.docx || typeof window.docx.renderAsync !== 'function') {
            throw new Error('Library docx-preview tidak tersedia.');
        }

        const buffer = await fetchArrayBuffer(url);
        if (token !== requestToken) return;

        const host = document.createElement('div');
        host.className = 'doc-preview-docx-host';
        bodyEl.replaceChildren(host);

        await window.docx.renderAsync(buffer, host, null, {
            inWrapper: true,
            ignoreWidth: false,
            ignoreHeight: false,
            breakPages: true,
        });

        if (token !== requestToken) return;
        if (!host.childNodes.length) {
            showFallback(
                'Dokumen kosong',
                'Isi dokumen tidak dapat ditampilkan. Silakan unduh file untuk membuka secara lokal.',
                url,
                fileName,
                false
            );
        }
    }

    function buildSheetTable(sheet) {
        const rows = window.XLSX.utils.sheet_to_json(sheet, { header: 1, defval: '' });
        const hasContent = rows.some((row) =>
            Array.isArray(row) && row.some((cell) => String(cell ?? '').trim() !== '')
        );

        const wrap = document.createElement('div');
        wrap.className = 'doc-preview-sheet-wrap';

        if (!rows.length || !hasContent) {
            const empty = document.createElement('div');
            empty.className = 'doc-preview-fallback';
            const msg = document.createElement('p');
            msg.className = 'text-muted mb-0';
            msg.textContent = 'Sheet ini tidak memiliki data.';
            empty.appendChild(msg);
            wrap.appendChild(empty);
            return wrap;
        }

        const maxCols = rows.reduce((max, row) => Math.max(max, Array.isArray(row) ? row.length : 0), 0);

        const table = document.createElement('table');
        table.className = 'table table-bordered table-striped table-sm doc-preview-sheet-table';

        const thead = document.createElement('thead');
        const headRow = document.createElement('tr');
        const firstRow = Array.isArray(rows[0]) ? rows[0] : [];
        for (let c = 0; c < maxCols; c += 1) {
            const th = document.createElement('th');
            th.scope = 'col';
            th.textContent = firstRow[c] !== undefined && firstRow[c] !== null ? String(firstRow[c]) : '';
            headRow.appendChild(th);
        }
        thead.appendChild(headRow);
        table.appendChild(thead);

        const tbody = document.createElement('tbody');
        for (let r = 1; r < rows.length; r += 1) {
            const tr = document.createElement('tr');
            const rowData = Array.isArray(rows[r]) ? rows[r] : [];
            for (let c = 0; c < maxCols; c += 1) {
                const td = document.createElement('td');
                td.textContent = rowData[c] !== undefined && rowData[c] !== null ? String(rowData[c]) : '';
                tr.appendChild(td);
            }
            tbody.appendChild(tr);
        }
        table.appendChild(tbody);

        wrap.appendChild(table);
        return wrap;
    }

    async function renderSpreadsheet(url, token, fileName) {
        showLoading('Memuat spreadsheet...');
        await loadScript(CDN.xlsx);

        if (!window.XLSX || typeof window.XLSX.read !== 'function') {
            throw new Error('Library SheetJS tidak tersedia.');
        }

        const buffer = await fetchArrayBuffer(url);
        if (token !== requestToken) return;

        const workbook = window.XLSX.read(buffer, { type: 'array' });
        const sheetNames = Array.isArray(workbook.SheetNames) ? workbook.SheetNames : [];

        if (!sheetNames.length) {
            showFallback(
                'Spreadsheet kosong',
                'Tidak ditemukan sheet di dalam file ini. Silakan unduh file untuk memeriksa secara langsung.',
                url,
                fileName,
                false
            );
            return;
        }

        const container = document.createElement('div');
        const contentHost = document.createElement('div');

        const activateSheet = (name) => {
            const sheet = workbook.Sheets[name];
            if (!sheet) return;
            contentHost.replaceChildren(buildSheetTable(sheet));
        };

        if (sheetNames.length > 1) {
            const tabList = document.createElement('ul');
            tabList.className = 'nav nav-tabs doc-preview-sheet-tabs';
            tabList.setAttribute('role', 'tablist');

            sheetNames.forEach((name, idx) => {
                const li = document.createElement('li');
                li.className = 'nav-item';
                li.setAttribute('role', 'presentation');

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = idx === 0 ? 'nav-link active' : 'nav-link';
                btn.setAttribute('role', 'tab');
                btn.setAttribute('aria-selected', idx === 0 ? 'true' : 'false');
                btn.textContent = name;
                btn.addEventListener('click', () => {
                    tabList.querySelectorAll('.nav-link').forEach((link) => {
                        link.classList.remove('active');
                        link.setAttribute('aria-selected', 'false');
                    });
                    btn.classList.add('active');
                    btn.setAttribute('aria-selected', 'true');
                    activateSheet(name);
                });

                li.appendChild(btn);
                tabList.appendChild(li);
            });

            container.appendChild(tabList);
        }

        container.appendChild(contentHost);
        bodyEl.replaceChildren(container);
        activateSheet(sheetNames[0]);
    }

    async function open(options) {
        if (!options || !options.url) return;

        ensureModal();
        requestToken += 1;
        const currentToken = requestToken;

        const url = String(options.url);
        const title = String(options.title || 'Preview Dokumen');
        const fileName = getFileName(url);
        const ext = getExtension(url);

        titleEl.textContent = title;
        titleEl.title = title;

        if (ext) {
            extEl.textContent = ext.toUpperCase();
            extEl.classList.remove('d-none');
        } else {
            extEl.classList.add('d-none');
        }

        downloadEl.href = url;
        downloadEl.setAttribute('download', fileName);

        const canOpenInTab = ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp'].includes(ext);
        if (canOpenInTab) {
            openTabEl.href = url;
            openTabEl.classList.remove('d-none');
        } else {
            openTabEl.classList.add('d-none');
            openTabEl.removeAttribute('href');
        }

        const modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();

        try {
            if (ext === 'pdf') {
                renderPdf(url, title);
            } else if (['png', 'jpg', 'jpeg', 'gif', 'webp'].includes(ext)) {
                renderImage(url, title);
            } else if (ext === 'docx') {
                await renderDocx(url, currentToken, fileName);
            } else if (['xlsx', 'xls', 'csv', 'ods'].includes(ext)) {
                await renderSpreadsheet(url, currentToken, fileName);
            } else if (ext === 'doc') {
                showFallback(
                    'Preview .DOC tidak didukung browser',
                    'Format Word lama (.doc) tidak dapat dirender langsung di browser. Silakan unduh file untuk membukanya, atau minta guru mengunggah dalam format .docx / .pdf.',
                    url,
                    fileName,
                    false
                );
            } else {
                showFallback(
                    'Format file tidak dapat dipreview',
                    `Browser belum mendukung preview langsung untuk file ${ext ? '.' + ext : 'ini'}. Silakan unduh file untuk membukanya.`,
                    url,
                    fileName,
                    false
                );
            }
        } catch (err) {
            if (currentToken !== requestToken) return;
            const detail = err && err.message ? err.message : 'Terjadi kesalahan saat memuat dokumen.';
            showFallback(
                'Gagal menampilkan preview',
                `${detail} Anda tetap dapat mengunduh file menggunakan tombol di bawah.`,
                url,
                fileName,
                true
            );
        }
    }

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-doc-preview]');
        if (!trigger) return;

        event.preventDefault();
        open({
            url: trigger.dataset.docPreview,
            title: trigger.dataset.docTitle || 'Preview Dokumen',
        });
    });

    window.SiberDocPreview = { open };
})();
