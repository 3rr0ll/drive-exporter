import Alpine from 'alpinejs';
import loginPage from './pages/login.js';
import dashboardPage from './pages/dashboard.js';
import settingsPage from './pages/settings.js';

Alpine.data('loginPage', loginPage);
Alpine.data('dashboardPage', dashboardPage);
Alpine.data('settingsPage', settingsPage);

window.Alpine = Alpine;
Alpine.start();
