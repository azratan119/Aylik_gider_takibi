# Abonelik ve Düzenli Gider Takip ve Uyarı Sistemi

İzmir Ekonomi Üniversitesi - İnternet Programcılığı II dönem projesi.
Saf PHP, HTML, Bootstrap 5 (CDN) ve JavaScript. Veritabanı yok, veriler JSON dosyasında.

## Dersten kullanılan konular
Bootstrap giriş formu · Cookie (son kullanıcı adı) · Session (oturum) · PHP ile JSON · Şifreleme (`password_hash`) · Regular Expression (ad kontrolü) · Web uygulama güvenliği (`htmlspecialchars`, oturum kontrolü)

## Özellikler
1. Abonelik/gider ekleme, düzenleme, silme, duraklatma/aktif yapma, "Ödendi" (+1 ay / +1 yıl).
2. Yaklaşan veya geçmiş ödemeler uyarı olarak gösterilir; aylık/yıllık toplam ve kalan gün hesaplanır.
3. Para birimi (TRY/USD/EUR) ve kart/liste görünümü seçimi `localStorage` içinde saklanır.

## Dosyalar
```
abonelik-basit/
├── index.php        Ana panel
├── form.php         Ekle / düzenle
├── actions.php      Sil, duraklat, ödendi
├── login.php        Giriş
├── logout.php       Çıkış
├── functions.php    Ortak fonksiyonlar (JSON, doğrulama, tarih)
├── header.php, footer.php
├── css/style.css    Özel görünüm (renkler, kartlar)
├── js/script.js     Para birimi + görünüm + localStorage
├── data/
│   ├── subscriptions.json   Abonelik kayıtları
│   ├── users.json           Kullanıcı ve password_hash
│   └── .htaccess            data klasörünü web'den kapatır
├── .gitignore
└── README.md
```

## XAMPP / MAMP ile çalıştırma
1. Klasörü `htdocs` içine kopyalayın (XAMPP: `C:\xampp\htdocs\`, MAMP: `/Applications/MAMP/htdocs/`).
2. Apache'yi başlatın.
3. Tarayıcıda `http://localhost/abonelik-basit/` adresini açın (MAMP'ta gerekirse `:8888`).
4. Bootstrap CDN'den yüklendiği için internet bağlantısı gerekir.

## Demo giriş (sadece bu proje için)
Kullanıcı adı: `demo` · Parola: `Demo1234!`

## JSON dosyaları
- `data/subscriptions.json`: `id, name, category, amount, currency, period, next_payment_date, remind_days, status, created_at`
- `data/users.json`: `id, username, display_name, password_hash` (parola düz metin saklanmaz)
- Her kaydın `id` değeri (`sub_...`) benzersizdir ve değişmez.
- Örnek tarihler Aralık 2026 civarındadır; uyarıları görmek için tarihleri düzenleyebilirsiniz.
- Kurlar demo değerdir: 1 USD = 40 TRY, 1 EUR = 44 TRY (`functions.php` içinde `RATES`).

## localStorage tercihi
Anahtar: `abonelik_tercih`, örnek: `{"currency":"USD","view":"list"}`.
Sadece arayüz tercihi saklanır; parola, hash veya giriş bilgisi localStorage'a yazılmaz.

## Doğrulama ve güvenlik
- HTML tarafı: `required`, `min`, `type="date"`; PHP tarafı: `validate_subscription()` (regex, pozitif tutar, geçerli tarih/periyot/para birimi).
- JSON bozuksa veya dosya yoksa hata mesajı gösterilir, veri boş listeyle ezilmez. Yazmada `LOCK_EX` kullanılır.
- Kayıt bulunamazsa hiçbir veri değiştirilmez.
- Sayfalar ve `actions.php` sunucuda `$_SESSION` ile korunur; `actions.php` sadece POST kabul eder.
- `data/.htaccess` JSON dosyalarına tarayıcıdan erişimi engeller (`http://localhost/abonelik-basit/data/users.json` adresini deneyip kontrol edin).
