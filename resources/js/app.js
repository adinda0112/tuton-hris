import './bootstrap';

import Alpine from 'alpinejs';

import cameraPreview from './camera';
Alpine.data('cameraPreview', cameraPreview);
import kioskDemo from './kiosk';
Alpine.data('kioskDemo', kioskDemo);
window.Alpine = Alpine;

Alpine.start();
import './pwa';
