# Tic-Tac-Toe (1v1) mit Benutzerkonten

Diese Web-App ist ein klassisches 3×3 Tic-Tac-Toe Spiel für zwei eingeloggte Nutzer. Sie beinhaltet Registrierung, Login, E-Mail-Verifizierung per 6-stelligem Code sowie Statistiken.

## Features
- Registrierung/Login (Benutzername oder E-Mail)
- Passwort-Hashing mit `password_hash()` / `password_verify()`
- E-Mail-Verifizierung per 6-stelligem Code (gehasht gespeichert, 10 Minuten gültig)
- 1v1 Spiele mit AJAX-Polling (ca. alle 1,5s)
- Statistiken pro Nutzer und globale Übersicht

## Architektur (Kurz)
- **public/**: öffentlich erreichbare PHP-Seiten und AJAX-APIs
- **src/**: PHP-Logik (DB, Auth, Game-Logik)
- **config/**: Konfiguration (mit `config.example.php` als Vorlage)
- **sql/**: Datenbankschema (schema.sql)

## Voraussetzungen
- PHP 8+
- MariaDB/MySQL
- Apache oder kompatibler Webserver

## Installation / Lokal starten
1. Datenbank anlegen:
   ```sql
   CREATE DATABASE tictactoe CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'tictactoe_user'@'localhost' IDENTIFIED BY 'change-me';
   GRANT ALL PRIVILEGES ON tictactoe.* TO 'tictactoe_user'@'localhost';
   FLUSH PRIVILEGES;
   ```
2. Schema importieren:
   ```bash
   mysql -u tictactoe_user -p tictactoe < sql/schema.sql
   ```
3. `config/config.example.php` nach `config/config.php` kopieren und Zugangsdaten eintragen.
4. Webserver so konfigurieren, dass **/public** das Document Root ist.
5. Im Browser `http://localhost` öffnen.

## E-Mail-Versand
Die Datei `src/mailer.php` enthält einen einfachen Platzhalter per `mail()`. Für Produktion solltest du **PHPMailer** oder einen SMTP-Client verwenden. Trage die SMTP-Daten in `config/config.php` ein und setze `mail.enabled` auf `true`.

## Einstiegspunkt
Öffne zuerst `public/index.php` (über den Webserver). Dort findest du Links zur Registrierung und Lobby.

## Projektstruktur
```
config/
  config.example.php
public/
  api/
    game_state.php
    make_move.php
  assets/
    styles.css
  game.php
  index.php
  lobby.php
  login.php
  logout.php
  register.php
  stats.php
  verify.php
sql/
  schema.sql
src/
  auth.php
  db.php
  game.php
  layout.php
  mailer.php
README.md
.gitignore
```
