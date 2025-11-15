// Configuration
const CONFIG = {
    // Remplacez par votre clé de licence Dynamsoft
    // Obtenez une clé gratuite sur: https://www.dynamsoft.com/customer/license/trialLicense
    DYNAMSOFT_LICENSE: 'DLS2eyJoYW5kc2hha2VDb2RlIjoiMjAwMDAxLTE2NDk4Mjk3OTI2MzUiLCJvcmdhbml6YXRpb25JRCI6IjIwMDAwMSIsInNlc3Npb25QYXNzd29yZCI6IndTcGR6Vm05WDJrcEQ5YUoifQ==', // License d'essai
    BACKEND_URL: '../backend/api',
    MAX_FILE_SIZE: 10 * 1024 * 1024 // 10MB
};

// Global variables
let cameraEnhancer = null;
let router = null;
let currentImageBlob = null;

// Initialize application
document.addEventListener('DOMContentLoaded', async () => {
    initializeEventListeners();
    await initializeDynamsoft();
});

// Event Listeners
function initializeEventListeners() {
    // Mode switching
    document.getElementById('liveBtn').addEventListener('click', () => switchMode('live'));
    document.getElementById('uploadBtn').addEventListener('click', () => switchMode('upload'));

    // Live capture
    document.getElementById('captureBtn').addEventListener('click', captureDocument);
    document.getElementById('switchCameraBtn').addEventListener('click', switchCamera);

    // Upload
    const uploadZone = document.getElementById('uploadZone');
    const fileInput = document.getElementById('fileInput');

    uploadZone.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', handleFileSelect);

    // Drag and drop
    uploadZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        uploadZone.classList.add('dragover');
    });

    uploadZone.addEventListener('dragleave', () => {
        uploadZone.classList.remove('dragover');
    });

    uploadZone.addEventListener('drop', (e) => {
        e.preventDefault();
        uploadZone.classList.remove('dragover');
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            handleFile(files[0]);
        }
    });

    // OCR Processing
    document.getElementById('processBtn').addEventListener('click', processWithOCR);
    document.getElementById('downloadJsonBtn').addEventListener('click', downloadJSON);
    document.getElementById('copyBtn').addEventListener('click', copyToClipboard);
}

// Switch between live and upload modes
function switchMode(mode) {
    const liveBtn = document.getElementById('liveBtn');
    const uploadBtn = document.getElementById('uploadBtn');
    const liveMode = document.getElementById('liveMode');
    const uploadMode = document.getElementById('uploadMode');

    if (mode === 'live') {
        liveBtn.classList.add('active');
        uploadBtn.classList.remove('active');
        liveMode.classList.add('active');
        uploadMode.classList.remove('active');
        if (cameraEnhancer) {
            cameraEnhancer.open();
        }
    } else {
        uploadBtn.classList.add('active');
        liveBtn.classList.remove('active');
        uploadMode.classList.add('active');
        liveMode.classList.remove('active');
        if (cameraEnhancer) {
            cameraEnhancer.close();
        }
    }
}

// Initialize Dynamsoft SDK
async function initializeDynamsoft() {
    try {
        showStatus('Initialisation de Dynamsoft SDK...', 'info');

        // Set license
        Dynamsoft.License.LicenseManager.initLicense(CONFIG.DYNAMSOFT_LICENSE);

        // Initialize Camera Enhancer
        const cameraView = await Dynamsoft.DCE.CameraView.createInstance();
        cameraEnhancer = await Dynamsoft.DCE.CameraEnhancer.createInstance(cameraView);
        document.getElementById('cameraViewContainer').append(cameraView.getUIElement());

        // Initialize Capture Vision Router
        router = await Dynamsoft.CVR.CaptureVisionRouter.createInstance();
        router.setInput(cameraEnhancer);

        // Configure for document detection
        const settings = await router.getSimplifiedSettings('DetectDocumentBoundaries_Default');
        settings.roi = {
            x: 5,
            y: 5,
            width: 90,
            height: 90,
            measuredByPercentage: true
        };
        await router.updateSettings('DetectDocumentBoundaries_Default', settings);

        // Open camera
        await cameraEnhancer.open();

        showStatus('Caméra initialisée avec succès!', 'success');
    } catch (error) {
        console.error('Erreur d\'initialisation Dynamsoft:', error);
        showStatus('Erreur: Impossible d\'initialiser la caméra. ' + error.message, 'error');
    }
}

// Capture document from camera
async function captureDocument() {
    try {
        showLoading(true);
        showStatus('Capture du document...', 'info');

        // Capture current frame
        const result = await router.capture('', 'DetectDocumentBoundaries_Default');

        if (result.items && result.items.length > 0) {
            // Get normalized image
            const normalizedImage = result.items[0].toCanvas();

            // Convert to blob
            normalizedImage.toBlob(async (blob) => {
                currentImageBlob = blob;
                await displayPreview(blob);
                showStatus('Document capturé avec succès!', 'success');
                showLoading(false);
            }, 'image/jpeg', 0.95);
        } else {
            showStatus('Aucun document détecté. Veuillez réessayer.', 'error');
            showLoading(false);
        }
    } catch (error) {
        console.error('Erreur de capture:', error);
        showStatus('Erreur lors de la capture: ' + error.message, 'error');
        showLoading(false);
    }
}

// Switch camera
async function switchCamera() {
    try {
        const cameras = await cameraEnhancer.getAllCameras();
        if (cameras.length > 1) {
            const currentCamera = await cameraEnhancer.getSelectedCamera();
            const currentIndex = cameras.findIndex(c => c.deviceId === currentCamera.deviceId);
            const nextIndex = (currentIndex + 1) % cameras.length;
            await cameraEnhancer.selectCamera(cameras[nextIndex]);
            showStatus('Caméra changée', 'success');
        } else {
            showStatus('Une seule caméra disponible', 'info');
        }
    } catch (error) {
        console.error('Erreur lors du changement de caméra:', error);
        showStatus('Erreur: ' + error.message, 'error');
    }
}

// Handle file selection
function handleFileSelect(event) {
    const file = event.target.files[0];
    if (file) {
        handleFile(file);
    }
}

// Handle file upload
async function handleFile(file) {
    // Validate file
    if (!file.type.match(/image\/(jpeg|jpg|png|gif|bmp|tiff)/)) {
        showStatus('Format de fichier non supporté. Utilisez JPG, PNG, GIF, BMP ou TIFF.', 'error');
        return;
    }

    if (file.size > CONFIG.MAX_FILE_SIZE) {
        showStatus('Fichier trop volumineux. Maximum: 10MB', 'error');
        return;
    }

    showLoading(true);
    showStatus('Chargement de l\'image...', 'info');

    try {
        currentImageBlob = file;
        await displayPreview(file);
        showStatus('Image chargée avec succès!', 'success');
    } catch (error) {
        console.error('Erreur de chargement:', error);
        showStatus('Erreur lors du chargement: ' + error.message, 'error');
    } finally {
        showLoading(false);
    }
}

// Display image preview
async function displayPreview(blob) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = (e) => {
            const img = new Image();
            img.onload = () => {
                const canvas = document.getElementById('previewCanvas');
                const ctx = canvas.getContext('2d');

                // Calculate dimensions to fit canvas
                const maxWidth = 800;
                const maxHeight = 600;
                let width = img.width;
                let height = img.height;

                if (width > maxWidth) {
                    height = (height * maxWidth) / width;
                    width = maxWidth;
                }
                if (height > maxHeight) {
                    width = (width * maxHeight) / height;
                    height = maxHeight;
                }

                canvas.width = width;
                canvas.height = height;
                ctx.drawImage(img, 0, 0, width, height);

                // Show results section
                document.getElementById('resultsSection').style.display = 'block';
                document.getElementById('resultsSection').scrollIntoView({ behavior: 'smooth' });

                resolve();
            };
            img.onerror = reject;
            img.src = e.target.result;
        };
        reader.onerror = reject;
        reader.readAsDataURL(blob);
    });
}

// Process with OCR
async function processWithOCR() {
    if (!currentImageBlob) {
        showStatus('Aucune image à traiter', 'error');
        return;
    }

    const ocrType = document.querySelector('input[name="ocrType"]:checked').value;

    showLoading(true);
    showStatus('Traitement OCR en cours...', 'info');

    try {
        const formData = new FormData();
        formData.append('image', currentImageBlob, 'document.jpg');
        formData.append('type', ocrType);

        const response = await fetch(`${CONFIG.BACKEND_URL}/process.php`, {
            method: 'POST',
            body: formData
        });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        const result = await response.json();

        if (result.success) {
            displayOCRResults(result.data);
            showStatus('Traitement terminé avec succès!', 'success');
        } else {
            throw new Error(result.error || 'Erreur de traitement');
        }
    } catch (error) {
        console.error('Erreur OCR:', error);
        showStatus('Erreur lors du traitement: ' + error.message, 'error');
    } finally {
        showLoading(false);
    }
}

// Display OCR results
function displayOCRResults(data) {
    const resultsDiv = document.getElementById('ocrResults');
    const dataElement = document.getElementById('ocrData');

    dataElement.textContent = JSON.stringify(data, null, 2);
    resultsDiv.style.display = 'block';
    resultsDiv.scrollIntoView({ behavior: 'smooth' });
}

// Download JSON results
function downloadJSON() {
    const dataText = document.getElementById('ocrData').textContent;
    const blob = new Blob([dataText], { type: 'application/json' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `ocr-results-${Date.now()}.json`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
    showStatus('Fichier téléchargé!', 'success');
}

// Copy to clipboard
async function copyToClipboard() {
    const dataText = document.getElementById('ocrData').textContent;
    try {
        await navigator.clipboard.writeText(dataText);
        showStatus('Copié dans le presse-papiers!', 'success');
    } catch (error) {
        console.error('Erreur de copie:', error);
        showStatus('Erreur lors de la copie', 'error');
    }
}

// Show loading spinner
function showLoading(show) {
    document.getElementById('loadingSpinner').style.display = show ? 'flex' : 'none';
}

// Show status message
function showStatus(message, type = 'info') {
    const statusElement = document.getElementById('statusMessage');
    statusElement.textContent = message;
    statusElement.className = `status-message ${type}`;
    statusElement.style.display = 'block';

    setTimeout(() => {
        statusElement.style.display = 'none';
    }, 5000);
}
