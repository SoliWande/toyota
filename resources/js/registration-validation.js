export function normalizePhone(phone) {
    return phone.replace(/[\s().-]+/g, '').replace(/^(?:\+84|0084)/, '0');
}

export function isRegistrationPhone(value) {
    return /^0[1-9][0-9]{8,9}$/.test(normalizePhone(value));
}

export const plateError = 'Biển số xe không đúng định dạng. Vui lòng nhập biển số thực tế, ví dụ: 51D-123.45.';
export const facebookError = 'Vui lòng nhập đường dẫn trang Facebook cá nhân hợp lệ.';

export function isCustomerPlate(value) {
    const plate = value.trim();
    return plate.length <= 20 && /^[1-9][0-9] *(?:- *)?(?:[a-z]|LD|DA|KT|HC|CD|RM|MK|TD) *(?:- *)?(?:[0-9]{4}|[0-9]{3} *\.? *[0-9]{2})$/i.test(plate);
}

export function isPersonalFacebook(value) {
    value = value.trim();
    try {
        const absolute = /^https?:\/\//i.test(value) ? value : `https://${value}`;
        if (absolute.length > 2048 || /[^\x21-\x7e]/.test(absolute)) return false;
        const url = new URL(absolute);
        // Compare the raw authority too: URL strips credentials, default ports and normalizes paths.
        const raw = absolute.slice(absolute.indexOf('://') + 3).split(/[?#]/, 1)[0];
        const slash = raw.indexOf('/');
        if (slash < 0 || raw.slice(0, slash).toLowerCase() !== url.hostname) return false;
        if (!['facebook.com', 'www.facebook.com', 'm.facebook.com', 'web.facebook.com'].includes(url.hostname.toLowerCase())) return false;
        const rawPath = raw.slice(slash);
        if (rawPath.includes('//')) return false;
        if (/^\/share\/[A-Za-z0-9]{1,223}\/?$/.test(rawPath)) return true;
        const path = rawPath.replace(/^\/+|\/+$/g, '');
        if (path.toLowerCase() === 'profile.php') {
            const ids = [...url.searchParams].filter(([key]) => key.toLowerCase() === 'id');
            return ![...url.searchParams.keys()].some((key) => key.toLowerCase().startsWith('id['))
                && ids.length === 1 && /^[0-9]{1,30}$/.test(ids[0][1]) && /[1-9]/.test(ids[0][1]);
        }
        const name = path.toLowerCase();
        const reserved = ['groups', 'pages', 'people', 'watch', 'reel', 'reels', 'photo', 'photos', 'videos',
            'events', 'marketplace', 'gaming', 'share', 'login', 'plugins', 'settings', 'help', 'search', 'stories',
            'posts', 'video', 'friends', 'messages', 'notifications', 'bookmarks', 'saved', 'business', 'privacy',
            'policies', 'terms', 'about', 'public', 'recover', 'signup', 'logout', 'dialog', 'sharer', 'permalink', 'directory'];
        return /^[a-z0-9][a-z0-9.]{0,99}$/.test(name) && name.replaceAll('.', '').length >= 5
            && !name.endsWith('.php') && !name.endsWith('.') && !name.includes('..') && !reserved.includes(name);
    } catch { return false; }
}
