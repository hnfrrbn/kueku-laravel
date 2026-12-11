import Alpine from 'alpinejs';
import { registerStorefrontComponent } from './storefront';
import { registerAdminComponent } from './admin';

window.Alpine = Alpine;

document.addEventListener('alpine:init', () => {
    registerStorefrontComponent(Alpine);
    registerAdminComponent(Alpine);
});

Alpine.start();
