@include('errors.khalifa-page', [
    'errorCode' => '403',
    'errorHeading' => 'Sesi staf sedang aktif',
    'errorDescription' => 'Portal pelanggan menggunakan sesi terpisah. Buka portal melalui jendela Incognito / Private atau keluar dari akun staf terlebih dahulu.',
    'staffSessionError' => true,
])
