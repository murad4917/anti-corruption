/**
 * Interactive multi-file picker for public and staff report forms.
 */
document.addEventListener('DOMContentLoaded', function () {
    var maxFiles = 5;
    var maxBytes = 10 * 1024 * 1024;
    var allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'txt', 'csv', 'doc', 'docx', 'xls', 'xlsx'];

    document.querySelectorAll('[data-tms-file-picker]').forEach(function (picker) {
        var input = picker.querySelector('input[type="file"]');
        var dropzone = picker.querySelector('.tms-upload-dropzone');
        var list = picker.querySelector('.tms-upload-list');
        var error = picker.querySelector('.tms-upload-error');
        if (!input || !dropzone || !list || !error) {
            return;
        }

        var files = [];
        var previewUrls = [];

        function formatSize(bytes) {
            return bytes < 1024 * 1024
                ? Math.max(1, Math.round(bytes / 1024)) + ' KB'
                : (bytes / (1024 * 1024)).toFixed(1) + ' MB';
        }

        function setFiles(fileList) {
            var nextFiles = Array.prototype.slice.call(fileList || []);
            var messages = [];
            var validFiles = [];

            nextFiles.forEach(function (file) {
                var extension = file.name.split('.').pop().toLowerCase();
                if (allowedExtensions.indexOf(extension) === -1) {
                    messages.push(file.name + ': unsupported file type.');
                } else if (file.size > maxBytes) {
                    messages.push(file.name + ': larger than 10 MB.');
                } else {
                    validFiles.push(file);
                }
            });

            if (validFiles.length > maxFiles) {
                messages.push('Choose no more than 5 files.');
                validFiles = validFiles.slice(0, maxFiles);
            }

            files = validFiles;
            var transfer = new DataTransfer();
            files.forEach(function (file) { transfer.items.add(file); });
            input.files = transfer.files;
            error.textContent = messages.join(' ');
            error.hidden = messages.length === 0;
            renderFiles();
        }

        function renderFiles() {
            previewUrls.forEach(function (url) { URL.revokeObjectURL(url); });
            previewUrls = [];
            list.replaceChildren();

            files.forEach(function (file, index) {
                var item = document.createElement('li');
                item.className = 'tms-upload-item';
                var extension = file.name.split('.').pop().toLowerCase();
                var image = /^image\/(jpeg|png|gif)$/.test(file.type);
                var icon;

                if (image) {
                    icon = document.createElement('img');
                    icon.className = 'tms-upload-thumb';
                    icon.alt = '';
                    var url = URL.createObjectURL(file);
                    previewUrls.push(url);
                    icon.src = url;
                } else {
                    icon = document.createElement('span');
                    icon.className = 'tms-upload-file-icon';
                    icon.textContent = extension;
                    icon.setAttribute('aria-hidden', 'true');
                }

                var info = document.createElement('span');
                info.className = 'tms-upload-file-info';
                var name = document.createElement('span');
                name.className = 'tms-upload-file-name';
                name.textContent = file.name;
                name.title = file.name;
                var size = document.createElement('span');
                size.className = 'tms-upload-file-size';
                size.textContent = formatSize(file.size);
                info.appendChild(name);
                info.appendChild(size);

                var remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'tms-upload-remove';
                remove.textContent = '\u00d7';
                remove.setAttribute('aria-label', 'Remove ' + file.name);
                remove.addEventListener('click', function () {
                    var remaining = files.filter(function (_, fileIndex) { return fileIndex !== index; });
                    setFiles(remaining);
                });

                item.appendChild(icon);
                item.appendChild(info);
                item.appendChild(remove);
                list.appendChild(item);
            });
        }

        input.addEventListener('change', function () { setFiles(input.files); });
        dropzone.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                input.click();
            }
        });
        ['dragenter', 'dragover'].forEach(function (eventName) {
            dropzone.addEventListener(eventName, function (event) {
                event.preventDefault();
                picker.classList.add('is-dragging');
            });
        });
        ['dragleave', 'drop'].forEach(function (eventName) {
            dropzone.addEventListener(eventName, function (event) {
                event.preventDefault();
                picker.classList.remove('is-dragging');
            });
        });
        dropzone.addEventListener('drop', function (event) {
            setFiles(event.dataTransfer.files);
        });
        if (input.form) {
            input.form.addEventListener('reset', function () {
                window.setTimeout(function () { setFiles([]); }, 0);
            });
        }
    });
});
