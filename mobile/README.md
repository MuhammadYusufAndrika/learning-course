# Aplikasi mobile

Aplikasi Flutter untuk siswa. Penjelasan lengkapnya ada di [docs/mobile-application.md](../docs/mobile-application.md).

## Menjalankan

Backend harus menyala lebih dulu (lihat [README utama](../README.md)). Dengan emulator Android:

```powershell
flutter run
```

Versi debug memakai `http://10.0.2.2:8000`, yaitu komputer Anda dilihat dari emulator. Untuk ponsel lewat kabel USB, teruskan port-nya:

```powershell
adb reverse tcp:8000 tcp:8000
```

```powershell
flutter run --dart-define=API_URL=http://127.0.0.1:8000
```

## Memeriksa

```powershell
flutter analyze
```

```powershell
flutter test
```

## Versi rilis

Salin `android/key.properties.example` menjadi `android/key.properties`, isi dengan kunci rilis Anda, lalu:

```powershell
flutter build appbundle --release --dart-define=API_URL=https://domain-anda
```

Alamat HTTPS wajib untuk versi rilis. Tanpa `key.properties`, hasilnya memakai kunci debug dan ditolak Play Console.

## Push notification

Simpan `google-services.json` dari Firebase Console di `android/app/`. Tanpa file itu aplikasi tetap berjalan, tetapi pemberitahuan di ponsel ditandai belum dikonfigurasi.
