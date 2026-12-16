import './bootstrap';
import { initAdminDashboard } from './modules/admin-dashboard';
import { initAiDrawer } from './modules/ai-drawer';
import { initBedBoard } from './modules/bed-board';
import { initDepartmentShowcase } from './modules/department-showcase';
import { initDirectoryFilter } from './modules/directory-filter';
import { initInvoiceCalc } from './modules/invoice-calc';
import { initScrollMotion } from './modules/scroll-motion';
import { initSlotChecker } from './modules/slot-checker';

document.addEventListener('DOMContentLoaded', () => {
    initScrollMotion();
    initDepartmentShowcase();
    initDirectoryFilter();
    initSlotChecker();
    initBedBoard();
    initInvoiceCalc();
    initAiDrawer();
    initAdminDashboard();

    document.querySelectorAll('[data-mc-modal-open]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const modal = document.getElementById(btn.dataset.mcModalOpen);
            if (modal) modal.classList.remove('hidden');
        });
    });

    document.querySelectorAll('[data-mc-modal-close]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const modal = document.getElementById(btn.dataset.mcModalClose);
            if (modal) modal.classList.add('hidden');
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            document.querySelectorAll('[role="dialog"]').forEach((modal) => {
                modal.classList.add('hidden');
            });
        }
    });
});
