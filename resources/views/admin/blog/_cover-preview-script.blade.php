<script>
(function () {
    var urlInput = document.getElementById('cover-image-input');
    var fileInput = document.getElementById('cover-image-file');
    var wrapper = document.getElementById('cover-preview-wrapper');
    var image = document.getElementById('cover-preview-img');
    var removeButton = document.getElementById('remove-cover-btn');
    var removeFlag = document.getElementById('remove-cover-image-input');
    if (!wrapper || !image) return;

    var objectUrl = null;
    function showPreview(src) {
        image.onload = function () { wrapper.classList.remove('d-none'); };
        image.onerror = function () {
            wrapper.classList.add('d-none');
            image.removeAttribute('src');
        };
        image.src = src;
        if (image.complete && image.naturalWidth > 0) wrapper.classList.remove('d-none');
    }
    function releaseObjectUrl() {
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = null;
    }

    if (urlInput) urlInput.addEventListener('input', function () {
        var url = this.value.trim();
        if (url) {
            releaseObjectUrl();
            if (fileInput) fileInput.value = '';
            if (removeFlag) removeFlag.value = '0';
            showPreview(url);
        } else if (!(fileInput && fileInput.files && fileInput.files.length)) {
            wrapper.classList.add('d-none');
        }
    });

    if (fileInput) fileInput.addEventListener('change', function () {
        var file = this.files && this.files[0];
        if (!file) return;
        releaseObjectUrl();
        if (urlInput) urlInput.value = '';
        if (removeFlag) removeFlag.value = '0';
        objectUrl = URL.createObjectURL(file);
        showPreview(objectUrl);
    });

    if (removeButton) removeButton.addEventListener('click', function () {
        if (urlInput) urlInput.value = '';
        if (fileInput) fileInput.value = '';
        if (removeFlag) removeFlag.value = '1';
        releaseObjectUrl();
        image.onload = null;
        image.onerror = null;
        image.removeAttribute('src');
        wrapper.classList.add('d-none');
    });
})();
</script>
