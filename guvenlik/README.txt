GUvenlik dosyalari buradadir. Iki katman vardir, ikisi de sunucuda durur:

1) SUNUCU KATMANI (siteyi komple korur)
   Dosya : public_html-icine-htaccess.txt
   Nereye: public_html KOKUNE, adi .htaccess olacak
           (wp-config.php ile ayni katman, yan yana)
   .htaccess yoksa bu dosyayi .htaccess adiyla koy.
   .htaccess varsa dosyanin tamaminin ustune yazma; icindeki
   "BASLA SUNUCU GUVENLIK - BITIR SUNUCU GUVENLIK" arasini kopyalayip
   mevcut .htaccess'in en ustune yapistir.

2) WORDPRESS KATMANI (giris kilidi + kayit matematigi)
   Dosya : rbarut33-guvenlik.php (v2.1.0)
   Nereye: wp-content/mu-plugins/ icine
   Kolay yol: Galaxy Bordo temasini v1.31.0'a guncelle, tema bu dosyayi
   kendi kendine mu-plugins klasorune koyar. Elle tasimana gerek yok.

Yetkili yapay zeka / API / Jetpack baglantilarina iki katman da karismaz.
