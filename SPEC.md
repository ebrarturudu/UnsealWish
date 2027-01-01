# SPEC: 2027 Tahmin Kapsülü
Ürün özeti docs/PROJE.md'de. Çelişki olursa bu dosya geçerli.
Hedef: en geç 3 Ocak 2027'de canlı demo.
Repo: GitHub'da `UnsealWish`.

## Barındırma kısıtları
Canlı ortam ücretsiz InfinityFree'dir. `mail()`, cron, SSH ve Composer yoktur; kod bunlara dayanmaz.
- Dosyalar FTP ile yüklenir; derleme adımı ve Composer paketi kullanılmaz.
- Tarih kilidi zamanlanmış görevle açılmaz; her istekte sunucu saatine göre kontrol edilir.

## Sayfalar (kısa kodlarla)
Ana sayfa temadaki `front-page.php` dosyasıdır; `/olustur/` ve `/pasta/` sayfalarına götürür.
- `[kapsul_pasta]`: madde ekle, mod seç (başardıklarım / başaramadıklarım), mumlara dokunarak söndür, görsel indir. En fazla 12 madde, madde başına 80 karakter. İlk sürüm veritabanı ve mikrofon kullanmaz.
- `[kapsul_olustur]`: takma ad, 10 cevap; paylaşım linki ve sahip anahtarı verir.
- `[kapsul_oyna]`: `?k=<slug>` ile tahmin, sıralama, tahminden sonra not bırakma, sahibine not sayısı ve kalan gün, "sen de kapsül aç" butonu.

## Sorular (her biri Evet / Hayır)
Her kapsülde 10 soru vardır. `includes/sorular.php` içindeki 30 soruluk havuzdan seçilir; sahibi en fazla 3 soruyu kendisi yazabilir (en çok 80 karakter, arkadaşının göreceği biçimde). Kapsül kendi sorularını saklar.

Hazır seçili gelenler, 2027'de: 1) yeni bir işe başlar mıyım? 2) taşınır mıyım? 3) yurt dışına çıkar mıyım? 4) yeni bir hobi edinir miyim? 5) spora düzenli gider miyim? 6) saçımda büyük değişiklik yapar mıyım? 7) ehliyet ya da sertifika alır mıyım? 8) evcil hayvan sahiplenir miyim? 9) 10 kitap okur muyum? 10) bir konsere gider miyim?

Arkadaş tahmin ederken havuz soruları üçüncü kişiyle sorulur: "Yeni bir işe başlar mı?"

## Tablolar (`{$wpdb->prefix}kapsul_*`, `dbDelta` ile)
- `kapsul`: id, slug (benzersiz, rastgele), sahip_anahtari_hash, takma_ad, sorular (JSON; boşsa hazır 10 soru), cevaplar (JSON), created_at
- `tahmin`: id, kapsul_id, takma_ad, cevaplar (JSON), puan, created_at
- `not`: id, kapsul_id, yazan, metin, created_at

## REST API (`/wp-json/kapsul/v1`)
- `POST /kapsul`: oluştur
- `GET /kapsul/{slug}`: takma ad, sorular ve sıralama (cevaplar dönmez)
- `POST /kapsul/{slug}/tahmin`: puanı sunucu hesaplar (eşleşen cevap sayısı)
- `POST /kapsul/{slug}/not`: not bırak (en çok 500 karakter, kapsül başına 200 not; notlar açıldıktan sonra kapanır)
- `GET /kapsul/{slug}/notlar`: sahip anahtarını `X-Kapsul-Anahtar` başlığında ister, sayı ve kalan günü döner; 2027-12-31 00:00 (Europe/Istanbul) öncesinde hiçbir zaman metin dönmez

Yönetim panelindeki "Kapsüller" ekranından uygunsuz kapsüller notlarıyla birlikte silinebilir; ekran not metinlerini göstermez.

Girişsiz uçlarda güvenlik: uzunluk sınırı, sanitize, honeypot, IP bazlı istek sınırlama.

## Arayüz
Mobil öncelikli, sevimli pastel tasarım, sade CSS/JS, dış kütüphane yok. Türkçe metin. Mumlar dokunarak (klavyeyle de) söner; ilk sürümde mikrofon yok.

Animasyonlar: kapsül kapağı ve kilidi, sayan puan, 8 ve üstünde konfeti, hafif kar, düğme zıplaması. Hepsi `prefers-reduced-motion` açıkken kapanır.

## Aşamalar
1. Tema iskeleti + pasta
2. Kapsül, tahmin, sıralama
3. Notlar, animasyon, güvenlik kontrolü, canlı demo

E-posta bu sürümün kapsamı dışında.

## Bitti sayılması için
Her aşama LocalWP'de telefon genişliğinde hatasız çalışır ve PHP uyarısı vermez.
