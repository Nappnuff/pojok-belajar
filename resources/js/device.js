// Kode acak per perangkat (tanpa nama/identitas) untuk mengelompokkan riwayat belajar secara anonim.
const KEY = 'pojok-belajar:device';
let memo = null;

const makeId = () => {
    const raw = globalThis.crypto?.randomUUID?.() ?? Date.now().toString(36) + Math.random().toString(36).slice(2, 12);
    return raw.replace(/[^A-Za-z0-9-]/g, '').padEnd(8, '0').slice(0, 64);
};

export function getDeviceId() {
    if (memo) return memo;
    try {
        let id = localStorage.getItem(KEY);
        if (!id || !/^[A-Za-z0-9-]{8,64}$/.test(id)) {
            id = makeId();
            localStorage.setItem(KEY, id);
        }
        memo = id;
    } catch {
        memo = makeId(); // penyimpanan diblokir: kode berlaku selama halaman terbuka
    }
    return memo;
}
