export const buildGoogleMapsRouteUrl = (customer) => {
    if (!customer) return null;
    if (customer.latitude && customer.longitude) {
        return `https://www.google.com/maps/dir/?api=1&destination=${customer.latitude},${customer.longitude}`;
    }
    if (customer.maps_url && customer.maps_url.trim() !== '') {
        return customer.maps_url.trim();
    }
    return null;
};

export const parseCoordinatesFromText = (input) => {
    if (!input || typeof input !== 'string') return null;
    const text = input.trim();

    // Format: "@-7.257472,112.752088" atau "?q=-7.257472,112.752088" atau "-7.257472, 112.752088"
    const match = text.match(/(-?\d{1,2}\.\d{3,})\s*,\s*(-?\d{1,3}\.\d{3,})/);
    if (!match) return null;

    const lat = Number(match[1]);
    const lng = Number(match[2]);
    if (Number.isNaN(lat) || Number.isNaN(lng) || lat < -90 || lat > 90 || lng < -180 || lng > 180) {
        return null;
    }

    return {
        latitude: Number(lat.toFixed(7)),
        longitude: Number(lng.toFixed(7)),
    };
};

export const captureCurrentGps = () => {
    return new Promise((resolve, reject) => {
        if (typeof navigator === 'undefined' || !navigator.geolocation) {
            reject(new Error('Browser/perangkat tidak mendukung fitur GPS.'));
            return;
        }

        navigator.geolocation.getCurrentPosition(
            (pos) => {
                resolve({
                    latitude: Number(pos.coords.latitude.toFixed(7)),
                    longitude: Number(pos.coords.longitude.toFixed(7)),
                });
            },
            (err) => {
                if (err.code === 1) {
                    reject(new Error('Izin akses lokasi GPS ditolak. Aktifkan izin lokasi di browser Anda.'));
                } else {
                    reject(new Error('Gagal mengambil titik GPS. Pastikan GPS aktif dan akses menggunakan HTTPS.'));
                }
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );
    });
};

