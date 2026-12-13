# NexMatch

[English](#nexmatch) | [Lietuviškai](#lietuviškai)

University team project (VILNIUS TECH, 2026): an esports tournament management prototype built with PHP, MySQL/MariaDB, HTML, CSS and JavaScript. The team jointly discussed the concept, planned functionality and implemented the system with AI-assisted development. Danielius contributed to the concept, planning, technical discussions and implementation; individual module ownership is not asserted.

## Features

- Player, organizer and administrator roles
- Registration, authentication and profiles
- Team management and tournament registration
- Round-robin scheduling, match result submission and confirmation, standings
- Responsive Lithuanian interface

## Local setup (XAMPP)

1. Use PHP 8.1+ with PDO MySQL and mbstring, Apache and MySQL/MariaDB.
2. Put the project in `htdocs/nexmatch`.
3. Copy `config.example.php` to `config.php`; configure your local DB credentials. Do not commit this file.
4. Import `database/schema.sql` into a **fresh disposable local database**. The script drops existing NexMatch tables.
5. Optionally import `database/seed.sql` for synthetic demo records. Accounts use `user1@example.invalid` (administrator), `user2@example.invalid` (organizer), and `user3@example.invalid` onward (players). The shared demo password is documented in the seed file. Never deploy these accounts publicly.
6. Open `http://localhost/nexmatch/`.

The prototype is not production-ready. Review authorization, upload handling, cookie/TLS settings and database permissions before any deployment. The Inter font license is included. This review package excludes the original database dump and university report. Publication requires team approval. PHP syntax was checked, but database integration and end-to-end flows have not been retested in the review environment.

## Lietuviškai

VILNIUS TECH komandinis universitetinis projektas (2026 m.) – e. sporto turnyrų valdymo sistemos prototipas. PHP, MySQL/MariaDB, HTML, CSS ir JavaScript. Danielius prisidėjo prie koncepcijos, funkcionalumo planavimo, techninių sprendimų aptarimo ir įgyvendinimo. Projektas kurtas kartu, pasitelkiant DI įrankius. Individualių modulių autorystė nepriskiriama.

Pagrindinės funkcijos: vartotojų rolės, komandos, turnyrų registracija, tvarkaraščiai, rezultatų pateikimas ir tvirtinimas, turnyrų lentelės.

Paleidimas: XAMPP, PHP 8.1+, PDO MySQL ir mbstring; nukopijuoti `config.example.php` į `config.php`, nustatyti vietinius DB duomenis, importuoti `database/schema.sql` į naują testavimo DB (skriptas pašalina esamas lenteles), prireikus importuoti `database/seed.sql`. Atidaryti `http://localhost/nexmatch/`. Demonstracinės paskyros skirtos tik vietiniam naudojimui. Prieš viešinimą būtinas komandos sutikimas; tai nėra produkcijai parengta sistema.
