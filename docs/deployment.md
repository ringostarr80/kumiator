[← Zurück zur README](../README.md)

# Production-Deployment

Dieses Dokument beschreibt das Deployment in eine Produktionsumgebung.
`composer setup` ist **ausschließlich** für das lokale Dev-Setup gedacht (es
kopiert `.env.example`, generiert einen neuen `APP_KEY` und installiert
Dev-Abhängigkeiten) und darf in Produktion nicht verwendet werden.

Den **laufenden Betrieb** nach dem Deploy (Scheduler/Cron, Schedule-Healthcheck)
beschreibt separat [docs/operations.md](operations.md).

## Datenbank

Unterstützt werden SQLite, MariaDB und PostgreSQL, die Gründe stehen in
[ADR-0006](ADR/0006-datenbanken.md). Die CI testet je eine Version, welche, steht in
`docker/test-databases/compose.yml`. MySQL wird nicht getestet.

**MariaDB** braucht `DB_CONNECTION=mariadb`, mit `DB_URL` das Schema `mariadb://`. Mit dem
Treiber `mysql` bricht `php artisan migrate` ab, weil die Migrationen sonst E-Mail- und
Passkey-Spalten anlegen, die Groß- und Kleinschreibung nicht unterscheiden.

**PostgreSQL** braucht eine UTF-8-Locale, etwa `en_US.utf8` wie im Test-Image. Unter der
Locale `C` unterscheidet die Namenssuche im Aktivitätslog bei Umlauten Groß- und
Kleinschreibung: `özdemir` findet dann `Özdemir` nicht. Die Locale wird beim Anlegen der
Datenbank festgelegt und lässt sich danach nicht mehr ändern.

## Deployment mit `composer deploy`

Alle Deploy-Schritte sind im `deploy`-Script in `composer.json` zusammengefasst und
werden in der korrekten Reihenfolge ausgeführt. Vor dem Ausrollen des neuen
Release-Stands die Instanz in den Wartungsmodus versetzen:

```bash
php artisan down
# neuen Release-Stand auf den Zielserver ausrollen
composer deploy
```

Der neue Code passt erst nach den Migrationen zur Datenbank, und der Queue-Worker arbeitet bis zu
seinem Neustart mit dem alten Code. Ohne Wartungsmodus scheitern in dieser Zeit Seitenaufrufe und Mails.
Im Wartungsmodus antwortet die Instanz mit 503, und der Worker nimmt keine Jobs an (siehe
[docs/operations.md](operations.md#worker-als-systemd-service)). `php artisan down` steht nicht im
Script, weil es laufen muss, solange noch der alte Stand auf dem Server liegt. Den Wartungsmodus hebt
`composer deploy` als letzten Schritt auf. Bricht ein Schritt ab, bleibt die Instanz im Wartungsmodus,
bis `composer deploy` durchläuft oder jemand `php artisan up` aufruft.

Der Schritt `db:seed --class=RoleSeeder` gleicht Rollen und Rechte samt ihrer Bindung an Rollen
mit dem Code ab. Wer ohne `composer deploy` ausrollt, darf ihn nicht auslassen: Sonst fehlen neue
Rechte, und mit ihnen etwa die Kontenverwaltung im Admin-Bereich. Pro Person vergebene Rechte wie
`activity-log.view` fasst der Seeder nicht an.

Beim ersten Lauf legen die Migrationen den Datensatz mit den Vereinsstammdaten an. Der Verein heißt
dann wie die Instanz in `APP_NAME`, bis ein Admin Name und Anschrift unter `/admin/club` pflegt. Das
Recht dafür (`club.update`) bindet der Seeder an die Rolle `admin`. Eine spätere Änderung an
`APP_NAME` benennt den Verein nicht mehr um.

Auf dem Server muss Node.js in der Version aus `.nvmrc` laufen. Mit einer anderen
Version bricht `npm ci` ab. Der Asset-Build steht deshalb hinter Migrationen und Worker-Neustart: Ein
Abbruch dort hält die Datenbank nicht auf dem alten Stand fest und verlängert nicht die Zeit, in der
Code und Datenbank auseinanderliegen.

Composer bricht bei Fehler in einem Schritt automatisch ab, sodass **nachfolgende**
Schritte nicht mehr laufen. Das ist **kein** Atomic Deploy: Bereits ausgeführte
Schritte (teilweise überschriebene Assets unter `public/build/`, teilweise
angewendete Migrationen) sind damit nicht rückgängig gemacht und das Live-System
kann für kurze Zeit in inkonsistentem Zustand sein. Für echte Zero-Downtime- und
Rollback-Fähigkeit ist ein Tool wie [Laravel Envoy](https://laravel.com/docs/envoy)
oder [Deployer](https://deployer.org/) notwendig, das mit Symlink-Switch zwischen
Release-Verzeichnissen arbeitet.
