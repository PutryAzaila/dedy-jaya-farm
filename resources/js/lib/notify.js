/**
 * Decoupled toast bus. Anything (api client, components, page modules) can call
 * notify() without importing Alpine; the toast store listens for the event.
 *
 * @param {string|{message:string,title?:string,tone?:'success'|'error'|'warn'|'info',timeout?:number,action?:{label:string,handler:Function}}} input
 * @param {'success'|'error'|'warn'|'info'} [tone]
 */
export function notify(input, tone = 'info') {
    const detail = typeof input === 'string' ? { message: input, tone } : { tone, ...input };

    window.dispatchEvent(new CustomEvent('app:toast', { detail }));
}

notify.success = (message, options = {}) => notify({ ...options, message, tone: 'success' });
notify.error = (message, options = {}) => notify({ ...options, message, tone: 'error' });
notify.warn = (message, options = {}) => notify({ ...options, message, tone: 'warn' });
notify.info = (message, options = {}) => notify({ ...options, message, tone: 'info' });
