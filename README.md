# Slinko Skrējiens

PHP un MySQL lietotne, kurā draugu grupa var izveidot skriešanas izaicinājumu. Katrs
dalībnieks piesaka savus skrējienus, un tas, kurš izaicinājuma beigās ir noskrējis
vismazāk, saņem sodu, kas pirms izaicinājuma sākuma tiek izlozēts no dalībnieku
iesniegtajiem priekšlikumiem.

## Uzstādīšana

1. Uzstādi XAMPP (Apache un MySQL).
2. Ieliec projektu mapē `c:\xampp\htdocs\slinku-skrejiens`.
3. Izveido datubāzi, importējot `schema.sql`:
   - phpMyAdmin sadaļā **Import** izvēlies `schema.sql`, vai
   - komandrindā: `mysql -u root < schema.sql`

   `schema.sql` veido datubāzi no nulles. Ja `slinku_skrejiens` jau pastāv, imports
   apstāsies ar kļūdu un neko nemainīs — vispirms jāizdzēš vecā datubāze.
4. Ja MySQL lietotājvārds vai parole atšķiras, izlabo tos failā `config/database.php`.
5. Atver `http://localhost/slinku-skrejiens/public/` un reģistrējies.

Pirmajam lietotājam lapas admina tiesības jāpiešķir manuāli:

```sql
UPDATE users SET is_admin = 1 WHERE email = 'tavs@epasts.lv';
```

Pēc tam pārējos adminus var pievienot lapā `public/admin.php`.

## Kā tas strādā

1. Lietotājs izveido grupu un kļūst par tās adminu. Pārējie pievienojas ar uzaicinājuma kodu.
   Admins var izmest dalībniekus un nodot admina tiesības; dalībnieks var izstāties pats.
2. Grupas admins izveido izaicinājumu, norādot sākuma un beigu datumu. Izaicinājums
   sākumā ir statusā `pending`, un uz vienu stundu atveras soda priekšlikumu logs.
3. Katrs dalībnieks var iesniegt vienu soda priekšlikumu.
4. Grupas admins sāk izaicinājumu. No iesniegtajiem priekšlikumiem tiek izlozēts viens —
   tas būs sods, ko pildīs zaudētājs. Izaicinājums pāriet statusā `active`.
5. Dalībnieki pievieno skrējienus ar distanci, datumu un pierādījuma attēlu. Datumam
   jābūt izaicinājuma laikā. Savus skrējienus var apskatīt, labot un dzēst lapā
   `add_run.php`, kamēr izaicinājums vēl ir aktīvs. Līderu saraksts rāda kopējo
   noskrieto distanci.
6. Kad beigu datums ir pagājis, izaicinājums automātiski pāriet statusā `finished`,
   un dalībniekam ar mazāko distanci tiek piešķirts izlozētais sods. Sodi ir redzami
   grupas lapā, un grupas admins var tos atzīmēt kā `Nokārtots`.

## Mapju struktūra

| Mape       | Saturs                                                        |
|------------|---------------------------------------------------------------|
| `config`   | Datubāzes savienojums                                          |
| `includes` | Sesijas, pieslēgšanās pārbaude, CSRF tokeni un kļūdu apstrāde   |
| `models`   | Funkcijas darbam ar datubāzi                                    |
| `public`   | Lapas, uz kurām piekļūst pārlūks, kā arī CSS un JS              |
| `public/uploads` | Lietotāju augšupielādētie pierādījumu attēli              |

## Drošība

- Paroles glabājas kā `password_hash` jaucējvērtības.
- Visas SQL vaicājumu vērtības tiek padotas ar sagatavotiem vaicājumiem.
- Visas formas ir aizsargātas ar CSRF tokenu (`includes/functions.php`).
- Izvade tiek filtrēta ar `htmlspecialchars`.
- Augšupielādētajiem attēliem tips tiek noteikts pēc faila satura, nosaukumu izdomā
  sistēma, un mapē `public/uploads` skriptu izpilde ir aizliegta ar `.htaccess`.
- Pēc pieciem neveiksmīgiem pieslēgšanās mēģinājumiem konts uz 15 minūtēm tiek bloķēts,
  lai paroli nevarētu izmēģināt bezgalīgi.
- Grupas datus redz tikai tās dalībnieki, izaicinājumus veido tikai grupas admins.
- Pēc pieslēgšanās un paroles maiņas sesijai tiek piešķirts jauns ID, lai novērstu
  sesijas fiksācijas uzbrukumu.
- Kļūdu gadījumā lietotājs redz vispārīgu paziņojumu, bet detaļas nonāk servera žurnālā.

## Kas vēl būtu jāizdara

- Attēlu automātiska samazināšana, lai taupītu vietu uz servera (nepieciešams GD paplašinājums).
- Izvietošana publiskā serverī ar HTTPS savienojumu.
- Automātiskas datubāzes rezerves kopijas.
