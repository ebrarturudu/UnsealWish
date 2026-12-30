# 2027 Tahmin Kapsülü — Claude Kuralları
- Yanıt dili: Türkçe.
- Çalışma sırası: Önce ilgili dosyaları incele, kısa plan ver, sonra uygula.
- Çıktı formatı: Değişiklikleri IntelliJ'de uygulanabilir unified diff / patch olarak ver.
- Git: Commit ve push yapma; kullanıcı ayrı terminalden yapacak. Başlık + açıklama öner.
- Kesin kural: `README.md` dosyasına ASLA dokunma.
- Stack: WordPress (LocalWP), özel tema (`kapsul-2027`), özel eklenti (`kapsul-core`), PHP, sade JS (`fetch`), custom DB tabloları.
- Güvenlik: `$wpdb->prepare`, sanitize/escape, nonce/capability kontrolü, 31.12.2027 öncesi not sızdırmama, repoda secret yok.
- Erişilebilirlik: Mobil öncelikli, `prefers-reduced-motion` desteği.
- Patch dosyalarını `patches/` klasörüne yaz; kaynak dosyaları doğrudan değiştirme.

@SPEC.md
@docs/PROJE.md
