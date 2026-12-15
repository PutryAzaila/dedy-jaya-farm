/**
 * Dashboard entry: core + dashboard-only components (photo picker, PWA install) and service worker.
 */
import { startApp } from './core/boot';
import { registerDashboardComponents, setupPwa } from './components/dashboard';

setupPwa();
startApp(registerDashboardComponents);
