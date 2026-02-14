// upload_payslip_chunked.js - COMPLETE FIXED VERSION
let modernOverlay; // Declare globally

$(document).ready(function() {
    // Initialize Modern Loading Overlay
    modernOverlay = new ModernLoadingOverlay();
    
    // Rest of your code remains the same...
    // File upload display
    $('#payslipFile').change(function() {
        const file = this.files[0];
        const wrapper = $(this).closest('.file-upload-wrapper');
        const preview = wrapper.find('.file-upload-preview');
        const fileName = wrapper.find('.file-name');
        const fileSize = wrapper.find('.file-size');
       
        if (file) {
            wrapper.addClass('has-file');
            fileName.text(file.name);
            fileSize.text(formatFileSize(file.size));
            preview.removeClass('d-none');
        } else {
            wrapper.removeClass('has-file');
            preview.addClass('d-none');
        }
    });
    
    // Drag and drop functionality
    const fileUpload = $('.file-upload-wrapper');
    fileUpload.on('dragover', function(e) {
        e.preventDefault();
        $(this).addClass('dragover');
    });
    fileUpload.on('dragleave drop', function(e) {
        e.preventDefault();
        $(this).removeClass('dragover');
    });
    fileUpload.on('drop', function(e) {
        e.preventDefault();
        const files = e.originalEvent.dataTransfer.files;
        if (files.length) {
            $('#payslipFile')[0].files = files;
            $('#payslipFile').trigger('change');
        }
    });
    
    // Category change event
    $('#category').change(function() {
        const categoryId = $(this).val();
        const subCategorySelect = $('#subCategory');
       
        if (!categoryId) {
            subCategorySelect.empty().append('<option value="">Select Sub-Category</option>')
                                    .prop('disabled', true);
            return;
        }
        subCategorySelect.prop('disabled', true)
                       .empty()
                       .append('<option value="">Loading...</option>');
               
        $.ajax({
            url: 'get_subcategories.php',
            type: 'GET',
            data: { category_id: categoryId },
            dataType: 'json',
            success: function(response) {
                subCategorySelect.empty();
               
                if (response.status === 'success' && response.data.length > 0) {
                    subCategorySelect.append('<option value="">Select Sub-Category</option>');
                    $.each(response.data, function(key, value) {
                        subCategorySelect.append(
                            `<option value="${value.Id}">${value.Sub_Cat_Name}</option>`
                        );
                    });
                } else {
                    const msg = response.message || 'No subcategories available';
                    subCategorySelect.append(
                        `<option value="" disabled>${msg}</option>`
                    );
                }
                subCategorySelect.prop('disabled', false);
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error, xhr.responseText);
                subCategorySelect.empty()
                               .append('<option value="" disabled>Error loading subcategories</option>');
                Swal.fire({
                    icon: 'error',
                    title: 'Load Error',
                    text: 'Could not load subcategories. Please try again.',
                    timer: 3000
                });
            }
        });
    });
    
    // Form submission handler
$('#uploadForm').on('submit', async function(e) {
    e.preventDefault();
    
    // Validate form
    const fileInput = $('#payslipFile')[0];
    if (!fileInput.files[0]) {
        Swal.fire('Error', 'Please select a file', 'error');
        return;
    }
    
    // Validate other fields
    const requiredFields = ['year', 'month', 'category', 'subCategory'];
    let missingFields = [];
    requiredFields.forEach(field => {
        if (!$(`[name="${field}"]`).val()) missingFields.push(field);
    });
    
    if (missingFields.length > 0) {
        Swal.fire('Missing Information', `Please fill in: ${missingFields.join(', ')}`, 'warning');
        return;
    }
    
    const formData = new FormData(this);
    const file = fileInput.files[0];
    
    // Validate file size first
    if (file.size > 700 * 1024 * 1024) {
        Swal.fire({
            icon: 'error',
            title: 'File Too Large',
            text: 'File exceeds 700MB limit. Please compress or use a smaller file.',
        });
        return;
    }
    
    // Check if we should use chunked upload (for files > 50MB)
    const useChunked = file.size > 50 * 1024 * 1024;
    
    console.log(`File size: ${formatFileSize(file.size)}, Use chunked: ${useChunked}`);
    
    if (useChunked) {
        // Calculate optimal chunk size
        let chunkSize = 5 * 1024 * 1024; // Reduced to 5MB for reliability
        const minChunkSize = 5 * 1024 * 1024; // Minimum 5MB
        const maxChunks = 25; // Don't create too many chunks
        
        // Adjust chunk size if file is very large
        if (file.size / chunkSize > maxChunks) {
            chunkSize = Math.ceil(file.size / maxChunks);
            chunkSize = Math.max(chunkSize, minChunkSize);
        }
        
        console.log(`Using chunked upload: ${formatFileSize(file.size)}, ${Math.ceil(file.size / chunkSize)} chunks of ${formatFileSize(chunkSize)} each`);
        
        // Use chunked upload
        const uploader = new ChunkedUploader(file, formData, {
            chunkSize: chunkSize
        });
        await uploader.upload();
    } else {
        // Use normal upload for small files
        const uploader = new NormalUploader(file, formData);
        await uploader.upload();
    }
});
    
    // Helper function for file size formatting
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
});

// Normal Uploader Class (for small files)
class NormalUploader {
     constructor(file, formData) {
        this.file = file;
        this.formData = formData;
        this.aborted = false;
        this.paused = false;
        this.progress = 0;
        this.speedTracker = new SpeedTracker();
    }
    
    async upload() {
        modernOverlay.show();
        $('#submitBtn').prop('disabled', true);
        // Initialize speed tracker
        this.speedTracker.start(this.file.size);
        
         // Set up cancel button
        $('#cancelBtn').off('click').on('click', () => {
            this.aborted = true;
            this.speedTracker.stop();
            modernOverlay.hide();
            $('#submitBtn').prop('disabled', false);
            Swal.fire('Cancelled', 'Upload was cancelled', 'info');
        });
        
        // Set up pause button (for normal upload, pause is simulated)
        $('#pauseBtn').off('click').on('click', () => {
            this.paused = !this.paused;
            const $btn = $('#pauseBtn');
            if (this.paused) {
                $btn.addClass('paused');
                $btn.html('<i class="fas fa-play"></i><span>Resume</span>');
                this.speedTracker.pause();
                modernOverlay.updateProgress(this.progress, 'Upload paused', 'Click resume to continue');
            } else {
                $btn.removeClass('paused');
                $btn.html('<i class="fas fa-pause"></i><span>Pause</span>');
                this.speedTracker.resume();
                this.continueUpload();
            }
        });
        
        try {
            // Update file info
            modernOverlay.updateFileInfo(this.file.size);
            
            const response = await $.ajax({
                url: 'upload_payslip_handler.php',
                type: 'POST',
                data: this.formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                xhr: () => {
                    const xhr = new window.XMLHttpRequest();
                    
                    // Upload progress
                    xhr.upload.addEventListener('progress', (evt) => {
                        if (evt.lengthComputable) {
                            this.progress = (evt.loaded / evt.total) * 100;
                            
                            // Update speed tracker
                            this.speedTracker.update(evt.loaded);
                            
                            if (!this.paused) {
                                // Get speed and time left
                                const speed = this.speedTracker.getSpeed();
                                const timeLeft = this.speedTracker.getTimeLeft(evt.total - evt.loaded);
                                
                                modernOverlay.updateSpeed(speed);
                                modernOverlay.updateTimeLeft(timeLeft);
                                
                                modernOverlay.updateProgress(
                                    this.progress, 
                                    'Uploading file', 
                                    `${formatFileSize(evt.loaded)} of ${formatFileSize(evt.total)}`
                                );
                            }
                        }
                    }, false);
                    
                    return xhr;
                }
            });
            
            if (this.aborted) return;
            
            if (response.status === 'success') {
                modernOverlay.updateProgress(100, 'Upload complete!', 'Your file has been successfully uploaded');
                
                setTimeout(() => {
                    modernOverlay.hide();
                    this.speedTracker.stop();
                    $('#submitBtn').prop('disabled', false);
                    
                    Swal.fire({
                        title: 'Success!',
                        text: response.message,
                        icon: 'success',
                        showCancelButton: true,
                        confirmButtonText: 'Upload Another',
                        cancelButtonText: 'View Payslips',
                    }).then((result) => {
                        if (result.isConfirmed) {
                            $('#uploadForm')[0].reset();
                            $('.file-upload-preview').addClass('d-none');
                            $('.file-upload-wrapper').removeClass('has-file');
                            $('#subCategory').prop('disabled', true).empty()
                                .append('<option value="">Select Sub-Category</option>');
                        } else if (result.dismiss === Swal.DismissReason.cancel) {
                            window.location.href = 'manage_payslips.php';
                        }
                    });
                }, 1000);
            } else {
                throw new Error(response.message);
            }
        } catch (error) {
            if (this.aborted) return;
            
            this.speedTracker.stop();
            modernOverlay.hide();
            $('#submitBtn').prop('disabled', false);
            
            let errorMessage = error.message || 'An unexpected error occurred';
            
            if (error.status === 413) {
                errorMessage = 'File too large. The server rejected the upload.';
            } else if (error.status === 500) {
                errorMessage = 'Server error. Please try again or contact administrator.';
            }
            
            Swal.fire('Error', errorMessage, 'error');
        }
    }
    
    continueUpload() {
        modernOverlay.updateProgress(this.progress, 'Uploading file', 'Resuming upload...');
    }
}

// Chunked Upload Implementation with Pause/Resume
class ChunkedUploader {
    constructor(file, formData, options = {}) {
        this.file = file;
        this.formData = formData;
        this.chunkSize = options.chunkSize || 5 * 1024 * 1024;
        this.retries = options.retries || 3;
        this.chunks = Math.ceil(file.size / this.chunkSize);
        this.uploadId = 'upload_' + Date.now() + '_' + Math.random().toString(36).substr(2);
        
        // State management
        this.aborted = false;
        this.paused = false;
        this.currentChunk = 0;
        this.chunkQueue = [];
        this.completedChunks = new Set();
        this.failedChunks = new Set();
        
        // Progress tracking
        this.totalBytes = file.size;
        this.uploadedBytes = 0;
        this.speedTracker = new SpeedTracker();
        
        // Request management
        this.currentRequest = null;
        this.isUploading = false;
        
        // Initialize all chunks to upload
        for (let i = 0; i < this.chunks; i++) {
            this.chunkQueue.push(i);
        }
    }
    
    async upload() {
        modernOverlay.show();
        $('#submitBtn').prop('disabled', true);
        
        // Initial progress update
        modernOverlay.updateProgress(0, 'Initializing upload', 'Preparing your file for secure upload');
        
        // Show chunk info if needed
        if (this.chunks > 1) {
            modernOverlay.showChunkInfo(this.chunks, this.chunkSize, this.file.size);
        }
        
        // Set up cancel button
        $('#cancelBtn').off('click').on('click', () => {
            this.abortUpload();
        });
        
        // Set up pause button
        $('#pauseBtn').off('click').on('click', () => {
            this.togglePause();
        });
        
        try {
            console.log(`Starting chunked upload: ${this.chunks} chunks of ${formatFileSize(this.chunkSize)} each`);
            
            this.speedTracker.start(this.totalBytes);
            
            // Process chunks
            await this.processChunks();
            
            if (this.aborted) {
                console.log('Upload aborted by user');
                return;
            }
            
            console.log('All chunks uploaded, finalizing...');
            
            // Update progress for finalization
            modernOverlay.updateProgress(99, 'Finalizing upload', 'Completing file processing');
            
            // Finalize upload
            await this.finalizeUpload();
            
        } catch (error) {
            console.error('Upload failed:', error);
            this.handleUploadError(error);
        } finally {
            this.speedTracker.stop();
        }
    }
    
    async processChunks() {
        // Process all chunks that haven't been completed
        while (this.completedChunks.size < this.chunks && !this.aborted) {
            
            // Check if we're paused
            if (this.paused) {
                await this.handlePause();
                continue;
            }
            
            // Find next chunk to upload
            let chunkIndex = -1;
            for (let i = 0; i < this.chunks; i++) {
                if (!this.completedChunks.has(i) && !this.failedChunks.has(i)) {
                    chunkIndex = i;
                    break;
                }
            }
            
            if (chunkIndex === -1) {
                // Try failed chunks
                if (this.failedChunks.size > 0) {
                    const failed = Array.from(this.failedChunks)[0];
                    chunkIndex = failed;
                    this.failedChunks.delete(failed);
                } else {
                    break; // All chunks are completed
                }
            }
            
            await this.uploadChunk(chunkIndex);
        }
    }
    
    async uploadChunk(chunkIndex) {
        this.currentChunk = chunkIndex;
        
        const start = chunkIndex * this.chunkSize;
        const end = Math.min(start + this.chunkSize, this.file.size);
        const chunk = this.file.slice(start, end);
        
        // Update progress display
        const completedCount = this.completedChunks.size;
        const totalCompletedBytes = completedCount * this.chunkSize;
        const overallPercent = ((completedCount + 1) / this.chunks) * 100;
        
        // Update speed
        this.speedTracker.update(totalCompletedBytes);
        const speed = this.speedTracker.getSpeed();
        const timeLeft = this.speedTracker.getTimeLeft(this.totalBytes - totalCompletedBytes);
        
        modernOverlay.updateProgress(
            overallPercent,
            `Uploading chunk ${chunkIndex + 1}/${this.chunks}`,
            `${formatFileSize(totalCompletedBytes)} of ${formatFileSize(this.totalBytes)}`
        );
        
        modernOverlay.updateSpeed(speed);
        modernOverlay.updateTimeLeft(timeLeft);
        
        if (this.chunks > 1) {
            modernOverlay.updateChunkProgress(
                chunkIndex + 1,
                this.chunks,
                totalCompletedBytes,
                this.totalBytes
            );
        }
        
        // Upload the chunk
        try {
            await this.uploadSingleChunk(chunk, chunkIndex);
            this.completedChunks.add(chunkIndex);
            this.uploadedBytes += chunk.size;
            
            // Remove from failed chunks if it was there
            this.failedChunks.delete(chunkIndex);
            
        } catch (error) {
            console.error(`Chunk ${chunkIndex + 1} failed:`, error);
            this.failedChunks.add(chunkIndex);
            
            // If we have retries left, we'll try again in the next iteration
            if (this.failedChunks.size >= this.retries) {
                throw new Error(`Failed to upload chunk ${chunkIndex + 1} after ${this.retries} attempts`);
            }
        }
    }
    
    async uploadSingleChunk(chunk, chunkIndex, attempt = 1) {
        return new Promise((resolve, reject) => {
            const formData = new FormData();
            
            // Add chunk data
            formData.append('chunk', chunk);
            formData.append('chunkIndex', chunkIndex.toString());
            formData.append('totalChunks', this.chunks.toString());
            formData.append('uploadId', this.uploadId);
            formData.append('originalName', this.file.name);
            formData.append('fileSize', this.file.size.toString());
            
            // Add original form data
            this.formData.forEach((value, key) => {
                if (key !== 'payslipFile') {
                    formData.append(key, value);
                }
            });
            
            const xhr = new XMLHttpRequest();
            this.currentRequest = xhr;
            
            xhr.open('POST', 'upload_chunked_fixed.php');
            
            xhr.upload.addEventListener('progress', (evt) => {
                if (evt.lengthComputable && !this.paused) {
                    const chunkPercent = (evt.loaded / evt.total) * 100;
                    const completedCount = this.completedChunks.size;
                    const totalProgress = (completedCount / this.chunks) * 100 + (chunkPercent / this.chunks);
                    
                    modernOverlay.updateProgress(
                        totalProgress,
                        `Uploading chunk ${chunkIndex + 1}/${this.chunks}`,
                        `${formatFileSize(evt.loaded)} of ${formatFileSize(chunk.size)}`
                    );
                }
            });
            
            xhr.onload = () => {
                this.currentRequest = null;
                
                if (xhr.status === 200) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (response.status === 'success') {
                            resolve(response);
                        } else {
                            reject(new Error(response.message || 'Chunk upload failed'));
                        }
                    } catch (e) {
                        reject(new Error('Invalid server response'));
                    }
                } else {
                    reject(new Error(`HTTP ${xhr.status}: ${xhr.statusText}`));
                }
            };
            
            xhr.onerror = () => {
                this.currentRequest = null;
                reject(new Error('Network error'));
            };
            
            xhr.ontimeout = () => {
                this.currentRequest = null;
                reject(new Error('Request timeout'));
            };
            
            xhr.onabort = () => {
                this.currentRequest = null;
                reject(new Error('Upload aborted'));
            };
            
            xhr.send(formData);
            
            // Set timeout for the request
            setTimeout(() => {
                if (xhr.readyState < 4) {
                    xhr.abort();
                    reject(new Error('Request timeout'));
                }
            }, 30000); // 30 second timeout
        });
    }
    
    async handlePause() {
        // Abort current request if any
        if (this.currentRequest) {
            this.currentRequest.abort();
            this.currentRequest = null;
        }
        
        // Pause speed tracking
        this.speedTracker.pause();
        
        // Update UI to show paused state
        const completedCount = this.completedChunks.size;
        const percent = (completedCount / this.chunks) * 100;
        
        modernOverlay.updateProgress(
            percent,
            'Upload Paused',
            'Click resume to continue'
        );
        
        modernOverlay.updateSpeed('0 KB/s');
        modernOverlay.updateTimeLeft('Paused');
        
        // Wait until resume
        while (this.paused && !this.aborted) {
            await new Promise(resolve => setTimeout(resolve, 100));
        }
        
        // Resume speed tracking
        if (!this.aborted) {
            this.speedTracker.resume();
            
            modernOverlay.updateProgress(
                percent,
                'Resuming Upload',
                'Continuing from where you left off'
            );
        }
    }
    
    togglePause() {
        this.paused = !this.paused;
        const $btn = $('#pauseBtn');
        
        if (this.paused) {
            $btn.addClass('paused');
            $btn.html('<i class="fas fa-play"></i><span>Resume</span>');
            
            // Show paused state
            const completedCount = this.completedChunks.size;
            const percent = (completedCount / this.chunks) * 100;
            
            modernOverlay.updateProgress(
                percent,
                'Upload Paused',
                'Click resume to continue'
            );
            
        } else {
            $btn.removeClass('paused');
            $btn.html('<i class="fas fa-pause"></i><span>Pause</span>');
            
            // Show resuming state
            const completedCount = this.completedChunks.size;
            const percent = (completedCount / this.chunks) * 100;
            
            modernOverlay.updateProgress(
                percent,
                'Resuming Upload',
                'Continuing from where you left off'
            );
        }
    }
    
    abortUpload() {
        this.aborted = true;
        this.paused = false;
        
        // Abort current request if any
        if (this.currentRequest) {
            this.currentRequest.abort();
            this.currentRequest = null;
        }
        
        // Stop speed tracking
        this.speedTracker.stop();
        
        // Clean up uploaded chunks on server
        this.cleanupChunks();
        
        modernOverlay.hide();
        $('#submitBtn').prop('disabled', false);
        
        Swal.fire('Cancelled', 'Upload was cancelled and chunks cleaned up', 'info');
    }
    
    async cleanupChunks() {
        try {
            const response = await $.ajax({
                url: 'upload_chunked_fixed.php',
                type: 'POST',
                data: {
                    action: 'abort',
                    uploadId: this.uploadId
                },
                dataType: 'json'
            });
            console.log('Cleaned up chunks for upload:', this.uploadId, response);
        } catch (error) {
            console.warn('Could not clean up chunks:', error);
        }
    }

    async handleUploadError(error) {
        // Clean up chunks on any error
        await this.cleanupChunks();
        
        modernOverlay.hide();
        $('#submitBtn').prop('disabled', false);
        
        let errorMessage = error.message || 'An unexpected error occurred';
        
        if (error.status === 413) {
            errorMessage = 'File too large. The server rejected the upload.';
        } else if (error.status === 500) {
            errorMessage = 'Server error. Please try again or contact administrator.';
        }
        
        Swal.fire({
            title: 'Upload Failed',
            html: `<div>${errorMessage}</div>
                   <div class="mt-3 text-start">
                       <strong>Note:</strong> Temporary chunks have been cleaned up.
                   </div>`,
            icon: 'error',
            confirmButtonText: 'Try Again',
            width: 600
        });
    }
      
    async finalizeUpload() {
        modernOverlay.updateProgress(99, 'Finalizing upload', 'Completing file processing');
        
        console.log('Finalizing upload with ID:', this.uploadId);
        
        const response = await $.ajax({
            url: 'upload_chunked_fixed.php',
            type: 'POST',
            data: {
                action: 'finalize',
                uploadId: this.uploadId,
                originalName: this.file.name,
                totalChunks: this.chunks,
                year: this.formData.get('year'),
                month: this.formData.get('month'),
                category: this.formData.get('category'),
                subCategory: this.formData.get('subCategory')
            },
            dataType: 'json'
        });
        
        if (response.status === 'success') {
            // Show 100% progress briefly
            modernOverlay.updateProgress(100, 'Upload complete!', 'Your file has been successfully uploaded');
            console.log('Upload finalized successfully:', response);
            
            // Show success message after a brief delay
            setTimeout(() => {
                modernOverlay.hide();
                $('#submitBtn').prop('disabled', false);
                
                Swal.fire({
                    title: 'Success!',
                    html: `${response.message}<br><small>Reference: <strong>${response.doc_name}</strong></small>`,
                    icon: 'success',
                    showCancelButton: true,
                    confirmButtonText: 'Upload Another',
                    cancelButtonText: 'View Payslips',
                }).then((result) => {
                    if (result.isConfirmed) {
                        $('#uploadForm')[0].reset();
                        $('.file-upload-preview').addClass('d-none');
                        $('.file-upload-wrapper').removeClass('has-file');
                        $('#subCategory').prop('disabled', true).empty()
                            .append('<option value="">Select Sub-Category</option>');
                    } else if (result.dismiss === Swal.DismissReason.cancel) {
                        window.location.href = 'manage_payslips.php';
                    }
                });
            }, 1000);
        } else {
            throw new Error(response.message || 'Finalization failed');
        }
    }
    
    handleUploadError(error) {
        modernOverlay.hide();
        $('#submitBtn').prop('disabled', false);
        
        let errorMessage = error.message || 'An unexpected error occurred';
        
        if (error.status === 413) {
            errorMessage = 'File too large. The server rejected the upload.';
        } else if (error.status === 500) {
            errorMessage = 'Server error. Please try again or contact administrator.';
        }
        
        Swal.fire({
            title: 'Upload Failed',
            html: `<div>${errorMessage}</div>
                   <div class="mt-3 text-start">
                       <strong>Chunked Upload Benefits:</strong><br>
                       • Bypasses server size limits<br>
                       • Resumes if interrupted<br>
                       • More reliable for large files
                   </div>`,
            icon: 'error',
            confirmButtonText: 'Try Again',
            width: 600
        });
    }
}

// Speed Tracker Class for accurate speed calculations
// Speed Tracker Class for accurate speed calculations
class SpeedTracker {
    constructor() {
        this.startTime = null;
        this.lastUpdateTime = null;
        this.lastBytes = 0;
        this.totalBytes = 0;
        this.speedHistory = [];
        this.paused = false;
        this.pauseStart = null;
        this.totalPausedTime = 0;
    }
    
    start(totalBytes) {
        const now = Date.now();
        this.startTime = now;
        this.lastUpdateTime = now;
        this.lastBytes = 0;
        this.totalBytes = totalBytes;
        this.speedHistory = [];
        this.paused = false;
        this.totalPausedTime = 0;
    }
    
    update(currentBytes) {
        if (this.paused || !this.startTime) return;
        
        const now = Date.now();
        
        // Adjust time for pauses
        const adjustedTime = now - this.totalPausedTime;
        const timeDiff = (adjustedTime - (this.lastUpdateTime - this.totalPausedTime)) / 1000;
        
        if (timeDiff <= 0 || currentBytes <= this.lastBytes) {
            this.lastUpdateTime = now;
            return;
        }
        
        const bytesDiff = currentBytes - this.lastBytes;
        const speed = bytesDiff / timeDiff; // bytes per second
        
        // Only update if we have a reasonable speed (avoid 0-speed readings)
        if (speed > 0) {
            this.speedHistory.push(speed);
            
            // Keep only last 10 readings for smoothing
            if (this.speedHistory.length > 10) {
                this.speedHistory.shift();
            }
        }
        
        this.lastBytes = currentBytes;
        this.lastUpdateTime = now;
    }
    
    getSpeed() {
        if (this.speedHistory.length === 0) return '0 KB/s';
        
        // Calculate weighted average (more recent speeds have higher weight)
        let totalWeight = 0;
        let weightedSum = 0;
        
        this.speedHistory.forEach((speed, index) => {
            const weight = (index + 1) / this.speedHistory.length; // Weight increases with recency
            weightedSum += speed * weight;
            totalWeight += weight;
        });
        
        const avgSpeed = weightedSum / totalWeight;
        return this.formatSpeed(avgSpeed);
    }
    
    getTimeLeft(remainingBytes) {
        const speedText = this.getSpeed();
        if (speedText === '0 KB/s' || remainingBytes <= 0) return 'Calculating...';
        
        // Parse speed from formatted string
        const speedMatch = speedText.match(/([\d.]+)\s+([KMG]?B)\/s/);
        if (!speedMatch) return 'Calculating...';
        
        let bytesPerSecond = parseFloat(speedMatch[1]);
        const unit = speedMatch[2];
        
        // Convert to bytes per second
        switch(unit) {
            case 'KB': bytesPerSecond *= 1024; break;
            case 'MB': bytesPerSecond *= 1024 * 1024; break;
            case 'GB': bytesPerSecond *= 1024 * 1024 * 1024; break;
        }
        
        if (bytesPerSecond === 0) return 'Calculating...';
        
        const secondsLeft = remainingBytes / bytesPerSecond;
        return this.formatTime(secondsLeft);
    }
    
    pause() {
        if (!this.paused) {
            this.pauseStart = Date.now();
            this.paused = true;
        }
    }
    
    resume() {
        if (this.paused && this.pauseStart) {
            const pauseDuration = Date.now() - this.pauseStart;
            this.totalPausedTime += pauseDuration;
            this.pauseStart = null;
            this.paused = false;
            
            // Reset last update time to account for pause
            this.lastUpdateTime = Date.now();
        }
    }
    
    stop() {
        this.startTime = null;
        this.lastUpdateTime = null;
    }
    
    formatSpeed(bytesPerSecond) {
        if (bytesPerSecond < 1024) {
            return `${Math.round(bytesPerSecond)} B/s`;
        } else if (bytesPerSecond < 1024 * 1024) {
            return `${(bytesPerSecond / 1024).toFixed(1)} KB/s`;
        } else {
            return `${(bytesPerSecond / (1024 * 1024)).toFixed(1)} MB/s`;
        }
    }
    
    formatTime(seconds) {
        if (seconds < 60) {
            return `${Math.ceil(seconds)} sec`;
        } else if (seconds < 3600) {
            const minutes = Math.floor(seconds / 60);
            const secs = Math.ceil(seconds % 60);
            if (secs === 0) {
                return `${minutes} min`;
            }
            return `${minutes} min ${secs} sec`;
        } else {
            const hours = Math.floor(seconds / 3600);
            const minutes = Math.ceil((seconds % 3600) / 60);
            if (minutes === 0) {
                return `${hours} hr`;
            }
            return `${hours} hr ${minutes} min`;
        }
    }
}

// Modern Loading Overlay Class
class ModernLoadingOverlay {
    constructor() {
        this.isMinimized = false;
        this.uploadStartTime = null;
        this.lastUploadedSize = 0;
        this.speedHistory = [];
        this.init();
    }

    init() {
        // Initialize event listeners
        $('#minimizeBtn').on('click', () => this.minimize());
        $('#restoreBtn').on('click', () => this.restore());
        
        // Initialize tips carousel
        this.initTipsCarousel();
    }

    show() {
        $('#loading-overlay').addClass('show');
        this.isMinimized = false;
        this.uploadStartTime = Date.now();
        this.lastUploadedSize = 0;
        this.speedHistory = [];
    }

    hide() {
        $('#loading-overlay').removeClass('show');
        $('#minimizedView').hide();
    }

    minimize() {
        this.isMinimized = true;
        $('.overlay-content').hide();
        $('#minimizedView').show();
    }

    restore() {
        this.isMinimized = false;
        $('.overlay-content').show();
        $('#minimizedView').hide();
    }

    initTipsCarousel() {
        const tips = $('.tip');
        let currentTip = 0;
        
        setInterval(() => {
            tips.removeClass('active');
            tips.eq(currentTip).addClass('active');
            currentTip = (currentTip + 1) % tips.length;
        }, 5000);
    }

    updateSpeed(speed) {
        const speedElement = document.getElementById('uploadSpeed');
        if (speedElement) {
            speedElement.textContent = speed;
        }
    }

    updateTimeLeft(time) {
        const timeElement = document.getElementById('timeLeft');
        if (timeElement) {
            timeElement.textContent = time;
        }
    }

    updateFileInfo(fileSize) {
    const fileSizeElement = document.getElementById('fileSize');
    if (fileSizeElement) {
        fileSizeElement.textContent = this.formatFileSize(fileSize);
    }
}

    updateProgress(percent, status, subStatus = '') {
        // Update circular progress
        const circumference = 2 * Math.PI * 36; // 2πr where r=36
    const offset = circumference - (percent / 100 * circumference);
    document.querySelector('.progress-fill').style.strokeDashoffset = offset;
    document.getElementById('progressPercent').textContent = `${Math.round(percent)}%`;
        
        // Update minimized progress
         document.getElementById('progressBar').style.width = `${percent}%`;
        
        // Update status text
        document.getElementById('status-text').textContent = status;
    document.getElementById('status-subtext').textContent = subStatus;
        // Update steps
        // $('.step').removeClass('active');
        // if (percent < 25) {
        //     $('.step[data-step="1"]').addClass('active');
        // } else if (percent < 50) {
        //     $('.step[data-step="2"]').addClass('active');
        // } else if (percent < 75) {
        //     $('.step[data-step="3"]').addClass('active');
        // } else {
        //     $('.step[data-step="4"]').addClass('active');
        // }
    }

    showChunkInfo(totalChunks, chunkSize, fileSize) {
    const chunkInfo = document.getElementById('chunkInfo');
    if (chunkInfo) {
        chunkInfo.style.display = 'block';
        const chunkText = chunkInfo.querySelector('.chunk-text');
        if (chunkText) {
            chunkText.textContent = `Chunk 0/${totalChunks}`;
        }
    }
}

   updateChunkProgress(currentChunk, totalChunks, uploadedBytes, totalBytes) {
    const percent = (currentChunk / totalChunks) * 100;
    document.getElementById('chunkFill').style.width = `${percent}%`;
    document.getElementById('chunkText').textContent = `Chunk ${currentChunk}/${totalChunks}`;
    
    // Update file info
    document.getElementById('fileSize').textContent = this.formatFileSize(totalBytes);
}

updateSpeed(speed) {
    document.getElementById('uploadSpeed').textContent = speed;
}

updateTimeLeft(time) {
    document.getElementById('timeLeft').textContent = time;
}


     formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
}

// Global helper function for file size formatting
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}