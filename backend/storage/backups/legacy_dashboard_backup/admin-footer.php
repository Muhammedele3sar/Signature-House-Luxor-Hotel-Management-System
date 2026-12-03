        <footer class="admin-page-footer">
            <span>© <?= date('Y'); ?> Signature House Luxor</span>
            <span>Management console · v1.2.0</span>
        </footer>
    </main>
</div>

<input type="hidden" id="tinymce_external_picker" value="">

<div id="fm-modal" class="fm-modal" aria-hidden="true">
    <div class="fm-modal-box">
        <div class="fm-modal-head">
            <h3 class="fm-modal-title">Media File Manager</h3>
            <div class="fm-modal-actions">
                <button type="button" id="fm-insert-selected-btn" class="fm-insert-btn" onclick="forceInsertSelectedMedia()">
                    <i class="fa-solid fa-check"></i>
                    Insert Selected
                </button>
                <button type="button" class="fm-close-btn" onclick="closeFM()" aria-label="Close">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>
        <iframe id="fm-frame" src="" title="Responsive Filemanager"></iframe>
    </div>
</div>

<script>
(function () {
    'use strict';

    var placeholderImage = '/assets/images/logo.png';
    var currentFMField = '';
    var tinyMceCallback = null;

    window.adminToast = function (message, icon) {
        if (!message || typeof Swal === 'undefined') {
            return;
        }

        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: icon || 'success',
            title: message,
            showConfirmButton: false,
            timer: 3200,
            timerProgressBar: true
        });
    };

    function normalizeMediaPath(path) {
        var value = String(path || '').trim();

        if (!value || value === 'on' || value === '#') {
            return '';
        }

        try {
            value = decodeURIComponent(value);
        } catch (e) {}

        value = value.replace(/\\/g, '/');
        value = value.split('?')[0].split('#')[0];

        if (/^https?:\/\//i.test(value)) {
            try {
                value = new URL(value).pathname;
            } catch (e) {
                value = value.replace(/^https?:\/\/[^/]+/i, '');
            }
        }

        value = value.replace(/^\/+/, '');
        value = value.replace(/\/+/g, '/');
        value = value.replace(/(^|\/)thumbs\//i, '$1source/');
        value = value.replace(/_thumb(?=\.[a-z0-9]+$)/i, '');

        var patterns = [
            /^uploads\//i,
            /^admin\/tinymce\/filemanager\/source\//i,
            /^tinymce\/filemanager\/source\//i,
            /^filemanager\/source\//i,
            /^source\//i,
            /^admin\/tinymce\/filemanager\/userfiles\//i,
            /^tinymce\/filemanager\/userfiles\//i,
            /^filemanager\/userfiles\//i
        ];

        patterns.forEach(function (pattern) {
            value = value.replace(pattern, '');
        });

        return value.replace(/^\/+|\/+$/g, '');
    }

    function publicImageSrc(path) {
        var value = normalizeMediaPath(path);

        if (!value) {
            return placeholderImage;
        }

        if (/^(data:|blob:|https?:\/\/)/i.test(path)) {
            return path;
        }

        if (/^assets\//i.test(value)) {
            return '/' + value;
        }

        return '/uploads/' + value;
    }

    function escapeHtml(value) {
        return String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    window.refreshImagePreview = function (field) {
        var input = document.getElementById(field);
        var preview = document.querySelector('[data-preview-for="' + field + '"]');

        if (!input || !preview) {
            return;
        }

        input.value = normalizeMediaPath(input.value);
        preview.src = publicImageSrc(input.value);

        var picker = preview.closest('.image-picker');
        if (picker) {
            picker.classList.toggle('has-image', input.value !== '');
        }
    };

    window.clearImageField = function (field) {
        var input = document.getElementById(field);
        if (input) {
            input.value = '';
            input.dispatchEvent(new Event('change', { bubbles: true }));
            window.refreshImagePreview(field);
        }
    };

    window.openFM = function (field, multiple) {
        var modal = document.getElementById('fm-modal');
        var frame = document.getElementById('fm-frame');
        var insertBtn = document.getElementById('fm-insert-selected-btn');
        var multipleParam = multiple ? '&multiple=1&multiple_selection=1' : '';
        var showInsertButton = multiple || String(field).indexOf('gallery_image_') === 0;

        currentFMField = field;

        if (insertBtn) {
            insertBtn.classList.toggle('is-visible', showInsertButton);
        }

        if (frame) {
            frame.onload = function () {
                injectInsertButtonIntoFileManager();
            };
            frame.src = '/dashboard/tinymce/filemanager/dialog.php?relative_url=1&type=0&field_id=' + encodeURIComponent(field) + multipleParam;
        }

        if (modal) {
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
        }
    };

    window.closeFM = function () {
        var modal = document.getElementById('fm-modal');
        var frame = document.getElementById('fm-frame');
        var insertBtn = document.getElementById('fm-insert-selected-btn');

        currentFMField = '';

        if (insertBtn) {
            insertBtn.classList.remove('is-visible');
        }

        if (frame) {
            frame.onload = null;
        }

        if (modal) {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
        }
    };

    function getTextCandidateFromMediaElement(element) {
        if (!element) {
            return '';
        }

        var selectors = ['.file-name', '.filename', '.name', '.title', '.info', 'figcaption', '.card-title'];

        for (var i = 0; i < selectors.length; i++) {
            var node = element.querySelector(selectors[i]);
            var text = node ? node.textContent.trim() : '';
            if (text) {
                return text;
            }
        }

        return element.textContent ? element.textContent.trim().split(/\n/).map(function (part) {
            return part.trim();
        }).filter(Boolean).pop() || '' : '';
    }

    function getCurrentFileManagerFolder(doc) {
        try {
            var url = new URL(doc.defaultView.location.href);
            var fldr = url.searchParams.get('fldr') || url.searchParams.get('folder') || '';
            if (fldr) {
                return normalizeMediaPath(fldr).replace(/\/$/, '');
            }
        } catch (e) {}

        return '';
    }

    function buildFilePathFromName(doc, fileName) {
        fileName = String(fileName || '').trim();

        if (!fileName || fileName.indexOf('.') === -1) {
            return '';
        }

        var folder = getCurrentFileManagerFolder(doc);
        return normalizeMediaPath((folder ? folder + '/' : '') + fileName);
    }

    function getPathFromSelectedMediaElement(doc, element) {
        if (!element) {
            return '';
        }

        var containers = [
            element.closest('[data-path]'),
            element.closest('[data-url]'),
            element.closest('[data-src]'),
            element.closest('[data-name]'),
            element.closest('.file'),
            element.closest('.thumbnail'),
            element.closest('.box'),
            element.closest('li'),
            element.parentElement
        ].filter(Boolean);

        var directCandidates = [
            element.dataset ? element.dataset.path : '',
            element.dataset ? element.dataset.url : '',
            element.dataset ? element.dataset.src : '',
            element.dataset ? element.dataset.name : '',
            element.value,
            element.getAttribute ? element.getAttribute('href') : ''
        ];

        containers.forEach(function (container) {
            if (container.dataset) {
                directCandidates.push(container.dataset.path, container.dataset.url, container.dataset.src, container.dataset.name);
            }
            directCandidates.push(container.getAttribute('data-file'));

            var link = container.querySelector('a[href]');
            var image = container.querySelector('img[src]');

            if (link) {
                directCandidates.push(link.getAttribute('data-path'), link.getAttribute('data-url'), link.getAttribute('href'));
            }

            if (image) {
                directCandidates.push(image.getAttribute('data-path'), image.getAttribute('data-url'), image.getAttribute('data-src'), image.getAttribute('src'), image.getAttribute('alt'), image.getAttribute('title'));
            }
        });

        for (var i = 0; i < directCandidates.length; i++) {
            var normalized = normalizeMediaPath(directCandidates[i]);
            if (normalized && /\.(jpe?g|png|webp|gif|avif|svg)$/i.test(normalized)) {
                return normalized;
            }
        }

        for (var j = 0; j < containers.length; j++) {
            var built = buildFilePathFromName(doc, getTextCandidateFromMediaElement(containers[j]));
            if (built && /\.(jpe?g|png|webp|gif|avif|svg)$/i.test(built)) {
                return built;
            }
        }

        return '';
    }

    function collectSelectedMediaFromFileManager() {
        var frame = document.getElementById('fm-frame');
        var selectedImages = [];
        var seen = {};

        if (!frame) {
            return selectedImages;
        }

        try {
            var doc = frame.contentDocument || frame.contentWindow.document;
            if (!doc) {
                return selectedImages;
            }

            var checkedBoxes = Array.prototype.slice.call(doc.querySelectorAll('input[type="checkbox"]:checked'));
            checkedBoxes.forEach(function (checkbox) {
                var path = getPathFromSelectedMediaElement(doc, checkbox);
                if (path && !seen[path]) {
                    seen[path] = true;
                    selectedImages.push(path);
                }
            });

            if (selectedImages.length === 0) {
                var selectedItems = Array.prototype.slice.call(doc.querySelectorAll('.selected, .active, .ui-selected'));
                selectedItems.forEach(function (item) {
                    var fakeCheckbox = item.querySelector('input[type="checkbox"]') || item;
                    var path = getPathFromSelectedMediaElement(doc, fakeCheckbox);
                    if (path && !seen[path]) {
                        seen[path] = true;
                        selectedImages.push(path);
                    }
                });
            }
        } catch (e) {
            return selectedImages;
        }

        return selectedImages;
    }

    function injectInsertButtonIntoFileManager() {
        var frame = document.getElementById('fm-frame');
        if (!frame) {
            return;
        }

        try {
            var doc = frame.contentDocument || frame.contentWindow.document;
            if (!doc || doc.getElementById('signature-rfm-insert-selected')) {
                return;
            }

            var button = doc.createElement('button');
            button.type = 'button';
            button.id = 'signature-rfm-insert-selected';
            button.textContent = '✓ Insert Selected';
            button.style.position = 'fixed';
            button.style.right = '18px';
            button.style.bottom = '18px';
            button.style.zIndex = '999999';
            button.style.border = '0';
            button.style.borderRadius = '12px';
            button.style.padding = '12px 18px';
            button.style.background = '#16a34a';
            button.style.color = '#ffffff';
            button.style.fontWeight = '800';
            button.style.boxShadow = '0 12px 26px rgba(15,23,42,.25)';
            button.onclick = function () {
                if (window.parent && typeof window.parent.forceInsertSelectedMedia === 'function') {
                    window.parent.forceInsertSelectedMedia();
                }
            };

            doc.body.appendChild(button);
        } catch (e) {}
    }

    window.forceInsertSelectedMedia = function () {
        var selectedImages = collectSelectedMediaFromFileManager();

        if (selectedImages.length === 0) {
            adminToast('Please select an image first.', 'warning');
            return;
        }

        var input = document.getElementById(currentFMField);
        if (input) {
            input.value = selectedImages[0];
            input.dispatchEvent(new Event('change', { bubbles: true }));
            refreshImagePreview(currentFMField);
        }

        window.closeFM();
    };

    window.responsive_filemanager_callback = function (field) {
        var input = document.getElementById(field);
        var value = input ? input.value : '';

        if (field === 'tinymce_external_picker' && tinyMceCallback) {
            var src = publicImageSrc(value);
            tinyMceCallback(src, { alt: '' });
            tinyMceCallback = null;
            window.closeFM();
            return;
        }

        if (input) {
            input.value = normalizeMediaPath(value);
            input.dispatchEvent(new Event('change', { bubbles: true }));
            refreshImagePreview(field);
        }

        window.closeFM();
    };

    window.addApartmentGalleryRow = function (holderId, image, title, sort) {
        var holder = document.getElementById(holderId);
        if (!holder) {
            return;
        }

        var uid = 'gallery_image_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
        var safeImage = normalizeMediaPath(image || '');
        var row = document.createElement('div');
        row.className = 'gallery-editor-row';
        row.innerHTML = '' +
            '<div class="image-picker gallery-picker' + (safeImage ? ' has-image' : '') + '">' +
                '<img src="' + publicImageSrc(safeImage) + '" data-preview-for="' + uid + '" alt="Gallery image">' +
                '<input type="hidden" id="' + uid + '" name="gallery_images[]" value="' + escapeHtml(safeImage) + '" onchange="refreshImagePreview(\'' + uid + '\')">' +
                '<div class="image-actions">' +
                    '<button type="button" class="image-action image-edit" onclick="openFM(\'' + uid + '\', false)"><i class="fa-solid fa-pen"></i></button>' +
                    '<button type="button" class="image-action image-remove" onclick="this.closest(\'.gallery-editor-row\').remove()"><i class="fa-solid fa-xmark"></i></button>' +
                '</div>' +
            '</div>' +
            '<div class="gallery-row-fields">' +
                '<input name="gallery_titles[]" placeholder="Image title" value="' + escapeHtml(title || '') + '">' +
                '<input type="number" name="gallery_sort[]" placeholder="Sort" value="' + escapeHtml(sort || '0') + '">' +
            '</div>';

        holder.appendChild(row);
        window.refreshImagePreview(uid);
    };

    function initTinyMce() {
        if (typeof tinymce === 'undefined') {
            return;
        }

        tinymce.remove('.js-wysiwyg');
        tinymce.init({
            selector: '.js-wysiwyg',
            height: 450,
            min_height: 450,
            plugins: 'lists link image code media table preview fullscreen',
            toolbar_mode: 'wrap',
            toolbar: 'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | forecolor backcolor | responsivefilemanager | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image media table | removeformat code preview fullscreen',
            font_family_formats:
                'Cairo=Cairo, sans-serif;' +
                'Arial=arial,helvetica,sans-serif;' +
                'Tahoma=tahoma,arial,helvetica,sans-serif;' +
                'Times New Roman=times new roman,times,serif;',
            content_style: `
                @import url('https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700&display=swap');
                body {
                    font-family: 'Cairo', sans-serif;
                    font-size: 15px;
                    line-height: 1.8;
                }
            `,
            menubar: false,
            branding: false,
            relative_urls: false,
            document_base_url: '/',
            file_picker_types: 'image',
            file_picker_callback: function (callback) {
                tinyMceCallback = callback;
                var input = document.getElementById('tinymce_external_picker');
                if (input) {
                    input.value = '';
                }
                openFM('tinymce_external_picker', false);
            },
            setup: function (editor) {
                editor.ui.registry.addButton('responsivefilemanager', {
                    text: 'File Manager',
                    icon: 'browse',
                    onAction: function () {
                        tinyMceCallback = function (src) {
                            editor.insertContent('<img src="' + src + '" alt="" />');
                            editor.save();
                        };
                        var input = document.getElementById('tinymce_external_picker');
                        if (input) {
                            input.value = '';
                        }
                        openFM('tinymce_external_picker', false);
                    }
                });

                editor.on('keyup change input undo redo blur', function () {
                    editor.save();
                });
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initTinyMce();

        document.querySelectorAll('.js-admin-flash').forEach(function (item) {
            adminToast(item.dataset.message, item.dataset.type || 'success');
            item.remove();
        });

        var params = new URLSearchParams(window.location.search);
        if (params.has('saved')) adminToast('Saved successfully.');
        if (params.has('deleted')) adminToast('Deleted successfully.');
        if (params.has('updated')) adminToast('Updated successfully.');
        if (params.has('added')) adminToast('Added successfully.');

        document.querySelectorAll('[data-confirm]').forEach(function (link) {
            link.addEventListener('click', function (event) {
                event.preventDefault();
                var href = this.href;
                Swal.fire({
                    title: this.dataset.confirm || 'Are you sure?',
                    text: 'This action cannot be undone.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, continue',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#b88746'
                }).then(function (result) {
                    if (result.isConfirmed) {
                        window.location.href = href;
                    }
                });
            });
        });

        document.querySelectorAll('[data-modal-open]').forEach(function (button) {
            button.addEventListener('click', function () {
                var target = document.querySelector(this.dataset.modalOpen);
                if (target) {
                    target.classList.add('is-open');
                    document.body.classList.add('modal-open');
                    initTinyMce();
                    target.querySelectorAll('.image-picker input[type="hidden"]').forEach(function (input) {
                        input.addEventListener('change', function () {
                            refreshImagePreview(input.id);
                        });
                        refreshImagePreview(input.id);
                    });
                }
            });
        });

        document.querySelectorAll('[data-modal-close]').forEach(function (button) {
            button.addEventListener('click', function () {
                var modal = this.closest('.admin-modal');
                if (modal) {
                    modal.classList.remove('is-open');
                    document.body.classList.remove('modal-open');
                }
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeFM();
            }
        });



        var sidebarToggle = document.querySelector('[data-sidebar-toggle]');
        var sidebarBackdrop = document.querySelector('[data-sidebar-close]');

        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', function () {
                document.body.classList.toggle('sidebar-open');
            });
        }

        if (sidebarBackdrop) {
            sidebarBackdrop.addEventListener('click', function () {
                document.body.classList.remove('sidebar-open');
            });
        }

        document.querySelectorAll('.admin-nav a').forEach(function (link) {
            link.addEventListener('click', function () {
                document.body.classList.remove('sidebar-open');
            });
        });

        document.querySelectorAll('.image-picker input[type="hidden"]').forEach(function (input) {
            input.addEventListener('change', function () {
                refreshImagePreview(input.id);
            });
            refreshImagePreview(input.id);
        });
    });
})();
</script>
</body>
</html>
