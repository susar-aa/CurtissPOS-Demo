/**
 * Curtiss POS - Offline synchronization module has been deprecated and removed.
 * The terminal operates strictly in online-first server synchronized mode.
 */
const CurtissOfflinePOS = {
    isOnline: () => true,
    getAllOfflineSales: () => Promise.resolve([]),
    syncAllPendingSales: () => Promise.resolve([]),
    saveOfflineSale: () => Promise.reject(new Error('Offline mode disabled.'))
};
