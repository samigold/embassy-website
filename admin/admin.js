(function () {
    'use strict';
    const csrf = document.querySelector('meta[name=csrf]').content;

    // Phone photos are often larger than the 2 MB many servers accept, so shrink them here first.
    async function shrink(file) {
        if (file.size < 1.5e6 || !/^image\/(jpeg|png|webp)$/.test(file.type)) return file;
        try {
            const bmp = await createImageBitmap(file);
            const scale = Math.min(1, 2400 / Math.max(bmp.width, bmp.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(bmp.width * scale);
            canvas.height = Math.round(bmp.height * scale);
            canvas.getContext('2d').drawImage(bmp, 0, 0, canvas.width, canvas.height);
            bmp.close();
            const blob = await new Promise(done => canvas.toBlob(done, file.type, 0.85));
            return blob && blob.size < file.size ? new File([blob], file.name, { type: blob.type }) : file;
        } catch (err) {
            return file; // The server gives the reason if it cannot use it.
        }
    }

    async function upload(file) {
        file = await shrink(file);
        const body = new FormData();
        body.append('file', file, file.name || 'image.png');
        const res = await fetch('media.php', { method: 'POST', body: body, headers: { 'X-CSRF': csrf } });
        let data;
        try { data = await res.json(); } catch (e) { data = { error: 'The upload failed. The file may be too large, or you may have been signed out.' }; }
        if (!res.ok || !data.location) throw new Error(data.error || 'The upload failed.');
        return data.location;
    }
    const library = () => fetch('media.php?json=1').then(r => r.json());

    // Unsaved-changes warning
    let dirty = false;
    document.querySelectorAll('form[data-guard]').forEach(form => {
        form.addEventListener('input', () => { dirty = true; });
        form.addEventListener('submit', () => { dirty = false; });
    });
    window.addEventListener('beforeunload', e => { if (dirty) e.preventDefault(); });

    // Show progress and block a second submit (after this tick, so the clicked button is still sent)
    document.addEventListener('submit', e => {
        const b = e.submitter;
        if (b && !e.defaultPrevented) setTimeout(() => { b.disabled = true; if (b.classList.contains('primary')) b.textContent = b.dataset.busy || 'Saving…'; });
    });

    document.addEventListener('click', e => {
        const b = e.target.closest('[data-confirm]');
        if (b && !confirm(b.dataset.confirm)) e.preventDefault();
    });

    // Pick one of the uploaded images; resolves to its path or null
    async function chooseImage() {
        const images = (await library()).files.filter(f => !f.endsWith('.pdf'));
        return new Promise(resolve => {
            const box = document.createElement('dialog');
            box.className = 'library';
            box.innerHTML = '<h2>Choose a photo</h2><div class="grid"></div><button type="button">Cancel</button>';
            const grid = box.querySelector('.grid');
            if (!images.length) grid.textContent = 'Nothing uploaded yet.';
            images.forEach(path => {
                const b = document.createElement('button');
                const img = document.createElement('img');
                b.type = 'button';
                img.src = '../' + path;
                img.alt = path.split('/').pop();
                img.loading = 'lazy';
                b.append(img);
                b.onclick = () => box.close(path);
                grid.append(b);
            });
            box.lastElementChild.onclick = () => box.close();
            box.onclose = () => { box.remove(); resolve(box.returnValue || null); };
            document.body.append(box);
            box.showModal();
        });
    }

    document.querySelectorAll('[data-picker]').forEach(p => {
        const img = p.querySelector('img'), value = p.querySelector('input[type=hidden]');
        const file = p.querySelector('input[type=file]'), clear = p.querySelector('[data-clear]');
        const status = p.querySelector('.picker-status');
        const set = path => {
            value.value = path;
            img.hidden = clear.hidden = !path;
            if (path) img.src = '../' + path;
            dirty = true;
        };
        file.addEventListener('change', async () => {
            if (!file.files[0]) return;
            const save = p.closest('form').querySelector('.save .primary');
            save.disabled = true;
            status.textContent = 'Uploading…';
            try { set(await upload(file.files[0])); status.textContent = 'Uploaded. Remember to save.'; }
            catch (err) { status.textContent = err.message; }
            save.disabled = false;
            file.value = '';
        });
        p.querySelector('[data-choose]').onclick = async () => { const path = await chooseImage(); if (path) set(path); };
        clear.onclick = () => { set(''); status.textContent = ''; };
    });

    document.querySelectorAll('[data-photos]').forEach(p => {
        const list = p.querySelector('ul'), value = p.querySelector('input[type=hidden]');
        const file = p.querySelector('input[type=file]'), status = p.querySelector('.picker-status');
        const sync = () => { value.value = [...list.children].map(li => li.dataset.path).join('\n'); dirty = true; };
        const button = (text, label, act) => {
            const b = document.createElement('button');
            b.type = 'button'; b.textContent = text; b.ariaLabel = label; b.onclick = act;
            return b;
        };
        const dress = li => li.append(
            button('Earlier', 'Move photo earlier', () => { if (li.previousElementSibling) { li.previousElementSibling.before(li); sync(); } }),
            button('Remove', 'Remove photo', () => { li.remove(); sync(); })
        );
        [...list.children].forEach(dress);
        file.addEventListener('change', async () => {
            const files = [...file.files], failed = [];
            const save = p.closest('form').querySelector('.save .primary');
            save.disabled = true;
            for (const [i, f] of files.entries()) {
                status.textContent = 'Uploading ' + (i + 1) + ' of ' + files.length + '…';
                try {
                    const li = document.createElement('li'), img = document.createElement('img');
                    li.dataset.path = await upload(f);
                    img.src = '../' + li.dataset.path;
                    li.append(img);
                    dress(li);
                    list.append(li);
                } catch (err) { failed.push(f.name + ': ' + err.message); }
            }
            sync();
            status.textContent = failed.length ? failed.join(' ') : 'Uploaded. Remember to save.';
            save.disabled = false;
            file.value = '';
        });
    });

    const bulk = document.getElementById('bulk');
    if (bulk) bulk.addEventListener('change', async () => {
        const status = document.getElementById('bulk-status'), failed = [];
        for (const [i, f] of [...bulk.files].entries()) {
            status.textContent = 'Uploading ' + (i + 1) + ' of ' + bulk.files.length + '…';
            try { await upload(f); } catch (err) { failed.push(f.name + ': ' + err.message); }
        }
        bulk.value = '';
        if (failed.length) status.textContent = failed.join(' ');
        else location.reload();
    });

    if (window.tinymce) tinymce.init({
        selector: 'textarea.rich',
        license_key: 'gpl',
        promotion: false,
        branding: false,
        menubar: false,
        height: 620,
        plugins: 'lists link image table code autolink media fullscreen',
        toolbar: 'styles | bold italic | bullist numlist blockquote | link image media table | alignleft aligncenter | undo redo | removeformat code fullscreen',
        toolbar_mode: 'wrap',
        // Store addresses relative to the website, not to /admin
        document_base_url: new URL('../', location.href).href,
        relative_urls: true,
        content_css: ['css/base.css', 'css/main.css', 'css/site.css', 'css/theme.css'],
        content_style: 'html{font-size:8px} body{padding:24px;height:auto}',
        style_formats: [
            { title: 'Paragraph', format: 'p' },
            { title: 'Large opening paragraph', block: 'p', classes: 'lead drop-cap' },
            { title: 'Heading', format: 'h2' },
            { title: 'Smaller heading', format: 'h3' },
            { title: 'Label heading', format: 'h6' },
            { title: 'Link as button', selector: 'a', classes: 'btn btn--primary' }
        ],
        link_list: ok => library().then(d => ok(d.pages.concat(
            [{ title: 'Events', value: 'events.php' }],
            d.files.filter(f => f.endsWith('.pdf')).map(f => ({ title: f.split('/').pop(), value: f }))
        ))),
        image_list: ok => library().then(d => ok(d.files.filter(f => !f.endsWith('.pdf')).map(f => ({ title: f.split('/').pop(), value: f })))),
        images_upload_handler: blob => upload(new File([blob.blob()], blob.filename())).catch(e => Promise.reject({ message: e.message, remove: true })),
        setup: ed => ed.on('input change', () => { if (ed.isDirty()) dirty = true; })
    });
})();
