import Alpine from 'alpinejs';
import loginPage from './pages/login.js';
import dashboardPage from './pages/dashboard.js';

Alpine.data('loginPage', loginPage);
Alpine.data('dashboardPage', dashboardPage);

window.Alpine = Alpine;
Alpine.start();
