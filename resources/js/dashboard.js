/**
 * Dashboard entry: core + dashboard-only components (photo picker, PWA install) and service worker.
 */
import { startApp } from './core';
import { registerDashboardComponents, setupPwa } from './alpine/dashboard-components';

setupPwa();
startApp(registerDashboardComponents);
