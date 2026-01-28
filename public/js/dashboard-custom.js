document.addEventListener('DOMContentLoaded', function() {
    
    // File Upload Preview
    const fileInput = document.getElementById('resume');
    const filePreview = document.getElementById('file-preview');
    const dropZone = fileInput.closest('.group');

    if (fileInput) {
        fileInput.addEventListener('change', function(e) {
            if (this.files && this.files[0]) {
                filePreview.textContent = this.files[0].name;
                filePreview.classList.remove('hidden');
            }
        });

        // Drag and drop effects
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, preventDefaults, false);
        });

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, highlight, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, unhighlight, false);
        });

        function highlight(e) {
            dropZone.classList.add('border-blue-500', 'bg-blue-50');
        }

        function unhighlight(e) {
            dropZone.classList.remove('border-blue-500', 'bg-blue-50');
        }

        dropZone.addEventListener('drop', handleDrop, false);

        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            fileInput.files = files;
            
            if (files && files[0]) {
               filePreview.textContent = files[0].name;
               // Trigger change event manually
               const event = new Event('change');
               fileInput.dispatchEvent(event);
            }
        }
    }
});
