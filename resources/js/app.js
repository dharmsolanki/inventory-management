import './bootstrap';

import Alpine from 'alpinejs';

import '@fontsource-variable/inter';

window.Alpine = Alpine;

Alpine.start();

// camera scanner sirf tab load hota hai jab "Camera se scan karo" dabao
window.loadScanner = () => import('./scanner');