<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>File Upload</title>
</head>
<body>
    <div style="width: 60%; margin: 50px auto; font-family: Arial, sans-serif;">
        
        <h2>Upload File (Up to 1GB)</h2>
        
        <div style="border: 2px dashed #ccc; padding: 30px; text-align: center; margin: 20px 0;">
            <p>Click to upload or drag and drop file here</p>
            <input type="file" id="fileInput" style="display: none;">
        </div>

        <div id="fileInfo" style="display: none; margin: 10px 0;">
            <p><strong>File:</strong> <span id="fileName"></span></p>
            <p><strong>Size:</strong> <span id="fileSize"></span></p>
        </div>

        <div id="progressContainer" style="display: none; margin: 20px 0;">
            <div style="width: 100%; height: 20px; background: #f0f0f0; border: 1px solid #ccc;">
                <div id="progressFill" style="height: 100%; background: #4CAF50; width: 0%;"></div>
            </div>
            <p id="status" style="margin-top: 5px;"></p>
        </div>

        <div id="successMessage" style="display: none; background: #d4edda; padding: 10px; margin: 10px 0; border: 1px solid #c3e6cb;"></div>
        <div id="errorMessage" style="display: none; background: #f8d7da; padding: 10px; margin: 10px 0; border: 1px solid #f5c6cb;"></div>

        <hr style="margin: 40px 0;">

        <h2>Uploaded Files</h2>
        
        @if($files->count() > 0)
        <table border="1" cellpadding="10" cellspacing="0" style="width: 100%; border-collapse: collapse; margin-top: 20px;">
            <thead>
                <tr style="background: #f0f0f0;">
                    <th>File Name</th>
                    <th>Size</th>
                    <th>Type</th>
                    <th>Uploaded At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="filesTable">
                @foreach($files as $file)
                <tr data-id="{{ $file->id }}">
                    <td>{{ $file->original_name }}</td>
                    <td>{{ $file->file_size }}</td>
                    <td>{{ strtoupper($file->file_type) }}</td>
                    <td>{{ $file->created_at->format('M d, Y H:i') }}</td>
                    <td>
                        <a href="{{ route('files.download', $file->id) }}" style="background: #28a745; color: white; padding: 5px 10px; text-decoration: none; margin-right: 5px;">Download</a>
                        <button onclick="deleteFile({{ $file->id }})" style="background: #dc3545; color: white; padding: 5px 10px; border: none; cursor: pointer;">Delete</button>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @else
        <p style="text-align: center; padding: 20px; color: #999;">No files uploaded yet</p>
        @endif
    </div>

    <script src="https://cdn.jsdelivr.net/npm/resumablejs@1.1.0/resumable.min.js"></script>
    <script>
        const uploadArea = document.querySelector('div[style*="border: 2px dashed"]');
        const fileInput = document.getElementById('fileInput');
        const fileInfo = document.getElementById('fileInfo');
        const fileName = document.getElementById('fileName');
        const fileSize = document.getElementById('fileSize');
        const progressContainer = document.getElementById('progressContainer');
        const progressFill = document.getElementById('progressFill');
        const status = document.getElementById('status');
        const successMessage = document.getElementById('successMessage');
        const errorMessage = document.getElementById('errorMessage');

        const r = new Resumable({
            target: '{{ route("upload.chunk") }}',
            chunkSize: 2 * 1024 * 1024,
            simultaneousUploads: 3,
            testChunks: false,
            throttleProgressCallbacks: 1,
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            maxFiles: 1,
            maxFileSize: 1024 * 1024 * 1024
        });

        r.assignBrowse(uploadArea);
        r.assignDrop(uploadArea);

        uploadArea.addEventListener('click', () => fileInput.click());

        r.on('fileAdded', function(file) {
            successMessage.style.display = 'none';
            errorMessage.style.display = 'none';
            fileName.textContent = file.fileName;
            fileSize.textContent = formatFileSize(file.size);
            fileInfo.style.display = 'block';
            progressContainer.style.display = 'block';
            status.textContent = 'Starting upload...';
            r.upload();
        });

        r.on('fileProgress', function(file) {
            const progress = Math.floor(r.progress() * 100);
            progressFill.style.width = progress + '%';
            status.textContent = 'Uploading... ' + progress + '% complete';
        });

        r.on('fileSuccess', function(file, message) {
            const response = JSON.parse(message);
            progressFill.style.width = '100%';
            status.textContent = 'Upload complete!';
            successMessage.textContent = response.message + ' File: ' + response.file + ' (' + response.size + ')';
            successMessage.style.display = 'block';
            setTimeout(() => location.reload(), 2000);
        });

        r.on('fileError', function(file, message) {
            errorMessage.textContent = 'Upload failed: ' + message;
            errorMessage.style.display = 'block';
            status.textContent = 'Upload failed!';
        });

        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
        }

        function deleteFile(id) {
            if (!confirm('Are you sure you want to delete this file?')) return;
            
            fetch('/files/' + id, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Content-Type': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.querySelector('tr[data-id="' + id + '"]').remove();
                    alert('File deleted successfully!');
                    if (document.querySelectorAll('#filesTable tr').length === 0) {
                        location.reload();
                    }
                } else {
                    alert('Failed to delete file: ' + data.message);
                }
            })
            .catch(error => alert('Error: ' + error.message));
        }
    </script>
</body>
</html>