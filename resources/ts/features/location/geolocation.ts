// Membaca GPS sekali tidak memulai sesi berbagi lokasi. Fitur peta, rute,
// tempat, Momen, dan SOS bisa meminta posisi tanpa mendaftarkan penerima.
export const positionOptions = {
  enableHighAccuracy: true,
  maximumAge: 0,
  timeout: 12000,
};

export function readPosition(): Promise<GeolocationPosition> {
  if (!window.isSecureContext || !navigator.geolocation) {
    return Promise.reject(
      new Error(
        'Buka CIRCLE melalui HTTPS atau localhost untuk mengakses lokasi.',
      ),
    );
  }
  return new Promise((resolve, reject) =>
    navigator.geolocation.getCurrentPosition(resolve, reject, positionOptions),
  );
}

export function locationError(error: unknown): string {
  if (error instanceof Error) return error.message;
  const code = (error as GeolocationPositionError | undefined)?.code;
  if (code === 1)
    return 'Izin lokasi ditolak. Izinkan lokasi untuk CIRCLE dari pengaturan situs browser, lalu coba lagi.';
  if (code === 3)
    return 'Perangkat belum menemukan posisi. Aktifkan layanan lokasi dan coba lagi.';
  return 'Lokasi belum tersedia. Periksa layanan lokasi perangkat dan coba lagi.';
}
