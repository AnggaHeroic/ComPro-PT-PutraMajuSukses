/**
 * Skrip panel admin dan halaman masuk (layout app dan guest). Skrip situs publik ada di app.js.
 * Tiap fitur punya berkasnya sendiri; di sini hanya pendaftarannya.
 */
import Alpine from 'alpinejs';
import setupConfirm from './confirm';
import dateFilter from './date-filter';
import galleryOrder from './gallery-order';
import idleGuard from './idle-guard';
import { documentationLightbox } from './lightbox';
import loginLock from './login-lock';
import pageEditor from './page-editor';
import reorderList from './reorder-list';
import sectionPreview from './section-preview';
import { setupUnsavedGuard } from './unsaved-guard';

window.Alpine = Alpine;

Alpine.data('documentationLightbox', documentationLightbox);
Alpine.data('dateFilter', dateFilter);
Alpine.data('reorderList', reorderList(Alpine));
Alpine.data('pageEditor', pageEditor);
Alpine.data('sectionPreview', sectionPreview);
Alpine.data('loginLock', loginLock);
Alpine.data('idleGuard', idleGuard);
Alpine.data('galleryOrder', galleryOrder);

setupConfirm(Alpine);
setupUnsavedGuard(Alpine);

Alpine.start();
