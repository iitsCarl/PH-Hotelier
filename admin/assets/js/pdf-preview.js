/* The picture of the first page of each PDF of the form that has none yet (PdfPreview): drawn here, in the browser
   of the administrator, with PDF.js, then sent to the server, which keeps a JPEG it draws again itself. The server
   never reads a PDF. A PDF whose picture cannot be drawn keeps its icon. */
(function () {
    'use strict';
    var script = document.currentScript;

    document.addEventListener('DOMContentLoaded', function () {
        var boxes = Array.prototype.slice.call(document.querySelectorAll('[data-pdf-preview]'));
        var admin = window.PandaoAdmin;
        if (!boxes.length || !admin || !script || !window.fetch || !window.FormData) return;
        var library = new URL('plugins/pdfjs/pdf.min.js', script.src).href;
        var worker = new URL('plugins/pdfjs/pdf.worker.min.js', script.src).href;

        import(library).then(function (pdfjs) {
            pdfjs.GlobalWorkerOptions.workerSrc = worker;
            // One document after the other: a form may hold many.
            return boxes.reduce(function (previous, box) {
                return previous.then(function () {
                    return draw(pdfjs, box).catch(function () {});
                });
            }, Promise.resolve());
        }).catch(function () {});

        function draw(pdfjs, box) {
            var card = box.closest('[data-media-file-id]');
            if (!card) return Promise.resolve();
            var task = pdfjs.getDocument({ url: box.getAttribute('data-pdf-preview') });
            return task.promise.then(function (pdf) {
                return pdf.getPage(1).then(function (page) {
                    var viewport = page.getViewport({ scale: 600 / page.getViewport({ scale: 1 }).width });
                    var canvas = document.createElement('canvas');
                    canvas.width = Math.round(viewport.width);
                    canvas.height = Math.round(viewport.height);
                    return page.render({ canvas: canvas, viewport: viewport, background: '#ffffff' }).promise.then(function () {
                        // The picture is taken before the document is let go: PDF.js empties its canvas then.
                        return new Promise(function (resolve) { canvas.toBlob(resolve, 'image/jpeg', 0.85); });
                    }).then(function (blob) {
                        // PDF.js 6 lets a document go by its loading task.
                        if (typeof task.destroy === 'function') task.destroy();
                        return blob;
                    });
                });
            }).then(function (blob) {
                if (!blob) return null;
                var body = new FormData();
                body.append('preview', blob, 'preview.jpg');
                body.append('module', admin.module);
                body.append('item_id', String(admin.itemId));
                body.append('file_id', card.getAttribute('data-media-file-id'));
                body.append('csrf_token', admin.csrfToken);
                return fetch(admin.baseUrl + '/xhr/pdf_preview', {
                    method: 'POST',
                    body: body,
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                }).then(function (response) {
                    return response.json();
                }).then(function (result) {
                    if (!result || !result.url) return;
                    // The page, faded behind the icon of the PDF, as MediaModel writes it for a PDF that has its picture.
                    var image = document.createElement('img');
                    image.alt = '';
                    image.src = result.url;
                    var badge = document.createElement('span');
                    badge.className = 'file-badge';
                    while (box.firstChild) badge.appendChild(box.firstChild);
                    box.removeAttribute('data-pdf-preview');
                    box.classList.add('has-page');
                    box.appendChild(image);
                    box.appendChild(badge);
                });
            });
        }
    });
}());
