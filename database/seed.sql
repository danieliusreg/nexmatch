-- Synthetic demo accounts; local development only. Never import into a public deployment.
-- VISŲ demo paskyrų slaptažodis: Test1234!   (saugomas kaip password_hash)
USE nexmatch;

INSERT INTO Vartotojai (vartotojo_ID, vardas, pavarde, el_pastas, slaptazodis, tipas, aktyvus, nesek_bandymai, blokuota_iki, registracijos_data) VALUES
(1, 'Demo', 'User 1', 'user1@example.invalid',      '$2y$10$LKbDtTDCrVOb1Sy9wkt0oOZfawpUM1wpaTOikHvN5RRes7jgA//D2', 'administratorius', 1, 0, NULL, '2026-09-01 10:00:00'),
(2, 'Demo', 'User 2', 'user2@example.invalid','$2y$10$LKbDtTDCrVOb1Sy9wkt0oOZfawpUM1wpaTOikHvN5RRes7jgA//D2','organizatorius',  1, 0, NULL, '2026-09-02 10:00:00'),
(3, 'Demo', 'User 3', 'user3@example.invalid','$2y$10$LKbDtTDCrVOb1Sy9wkt0oOZfawpUM1wpaTOikHvN5RRes7jgA//D2','zaidejas',       1, 0, NULL, '2026-09-10 12:00:00'),
(4, 'Demo', 'User 4', 'user4@example.invalid','$2y$10$LKbDtTDCrVOb1Sy9wkt0oOZfawpUM1wpaTOikHvN5RRes7jgA//D2','zaidejas',      1, 0, NULL, '2026-09-10 12:05:00'),
(5, 'Demo', 'User 5', 'user5@example.invalid','$2y$10$LKbDtTDCrVOb1Sy9wkt0oOZfawpUM1wpaTOikHvN5RRes7jgA//D2','zaidejas',        1, 0, NULL, '2026-09-11 09:00:00'),
(6, 'Demo', 'User 6', 'user6@example.invalid','$2y$10$LKbDtTDCrVOb1Sy9wkt0oOZfawpUM1wpaTOikHvN5RRes7jgA//D2','zaidejas',     1, 0, NULL, '2026-09-11 09:10:00'),
(7, 'Demo', 'User 7', 'user7@example.invalid','$2y$10$LKbDtTDCrVOb1Sy9wkt0oOZfawpUM1wpaTOikHvN5RRes7jgA//D2','zaidejas',        1, 0, NULL, '2026-09-12 18:00:00'),
(8, 'Demo', 'User 8', 'user8@example.invalid','$2y$10$LKbDtTDCrVOb1Sy9wkt0oOZfawpUM1wpaTOikHvN5RRes7jgA//D2','zaidejas',         1, 0, NULL, '2026-09-12 18:30:00'),
(9, 'Demo', 'User 9', 'user9@example.invalid','$2y$10$LKbDtTDCrVOb1Sy9wkt0oOZfawpUM1wpaTOikHvN5RRes7jgA//D2','zaidejas',           1, 0, NULL, '2026-09-13 20:00:00'),
(10, 'Demo', 'User 10', 'user10@example.invalid','$2y$10$LKbDtTDCrVOb1Sy9wkt0oOZfawpUM1wpaTOikHvN5RRes7jgA//D2','zaidejas',           1, 0, NULL, '2026-09-13 20:15:00'),
(11, 'Demo', 'User 11', 'user11@example.invalid','$2y$10$LKbDtTDCrVOb1Sy9wkt0oOZfawpUM1wpaTOikHvN5RRes7jgA//D2','zaidejas',      1, 0, NULL, '2026-09-14 08:00:00'),
(12, 'Demo', 'User 12', 'user12@example.invalid','$2y$10$LKbDtTDCrVOb1Sy9wkt0oOZfawpUM1wpaTOikHvN5RRes7jgA//D2','zaidejas',        0, 0, NULL, '2026-09-14 08:30:00');

INSERT INTO Komandos (komandos_ID, pavadinimas, logotipas, kapitono_ID) VALUES
(1, 'Wolves',   NULL, 3),
(2, 'Hawks',    NULL, 5),
(3, 'Dragons',  NULL, 7),
(4, 'Titans',   NULL, 9),
(5, 'Phoenix',  NULL, 11);

INSERT INTO Komandu_nariai (narystes_ID, komandos_ID, vartotojo_ID) VALUES
(1, 1, 3),  (2, 1, 4),
(3, 2, 5),  (4, 2, 6),
(5, 3, 7),  (6, 3, 8),
(7, 4, 9),  (8, 4, 10),
(9, 5, 11);

INSERT INTO Turnyrai (turnyro_ID, pavadinimas, zaidimas, pradzios_data, pabaigos_data, maks_komandu, busena, organizatoriaus_ID) VALUES
(1, 'NexMatch Žiemos taurė',  'Counter-Strike 2', '2026-11-20', '2026-12-20', 8, 'vyksta',      2),
(2, 'Pavasario iššūkis',      'League of Legends','2027-03-01', '2027-03-31', 8, 'registracija',2);

INSERT INTO Registracijos (registracijos_ID, komandos_ID, turnyro_ID, busena, priezastis, data) VALUES
(1, 1, 1, 'patvirtinta', NULL, '2026-11-10 12:00:00'),
(2, 2, 1, 'patvirtinta', NULL, '2026-11-10 12:30:00'),
(3, 3, 1, 'patvirtinta', NULL, '2026-11-11 09:00:00'),
(4, 4, 1, 'patvirtinta', NULL, '2026-11-11 09:30:00'),
(5, 5, 1, 'atmesta', 'Per vėlai pateikta paraiška', '2026-11-18 20:00:00'),
(6, 1, 2, 'laukiama',    NULL, '2026-11-22 18:00:00');

-- 4 komandos, kiekviena su kiekviena = 6 rungtynes
INSERT INTO Rungtynes (rungtynes_ID, turnyro_ID, komanda1_ID, komanda2_ID, laikas, vieta, busena) VALUES
(1, 1, 1, 2, '2026-11-21 18:00:00', 'Online',     'baigtos'),
(2, 1, 3, 4, '2026-11-22 18:00:00', 'Online',     'baigtos'),
(3, 1, 1, 3, '2026-11-28 18:00:00', 'Online',     'laukiama_patvirtinimo'),
(4, 1, 2, 4, '2026-11-29 18:00:00', 'Online',     'nesutampa'),
(5, 1, 1, 4, '2026-12-05 18:00:00', 'Online',     'suplanuotos'),
(6, 1, 2, 3, '2026-12-06 18:00:00', 'Online',     'suplanuotos');

INSERT INTO Rezultatu_pateikimai (pateikimo_ID, rungtynes_ID, komandos_ID, komanda1_taskai, komanda2_taskai, irodymas, pateikimo_data) VALUES
(1, 1, 1, 16, 12, NULL, '2026-11-21 19:30:00'),
(2, 1, 2, 16, 12, NULL, '2026-11-21 19:35:00'),
(3, 2, 3, 10, 10, NULL, '2026-11-22 19:20:00'),
(4, 2, 4, 10, 10, NULL, '2026-11-22 19:25:00'),
(5, 3, 1, 14, 16, NULL, '2026-11-28 19:40:00'),
(6, 4, 2, 16, 8,  NULL, '2026-11-29 19:30:00'),
(7, 4, 4, 12, 16, NULL, '2026-11-29 19:45:00');

INSERT INTO Rezultatai (rezultato_ID, rungtynes_ID, komanda1_taskai, komanda2_taskai, patvirtintas) VALUES
(1, 1, 16, 12, 1),
(2, 2, 10, 10, 1);

-- Papildomi duomenys testavimui (8 ir 12 atvejai): turnyras „Mini Cup“ (maks. 2 komandos),
-- kuriame dvi komandos patvirtintos, o trečia laukia patvirtinimo.
INSERT INTO Komandos (komandos_ID, pavadinimas, logotipas, kapitono_ID) VALUES
(6, 'Lions', NULL, 6),
(7, 'Bears', NULL, 8),
(8, 'Foxes', NULL, 10);

INSERT INTO Komandu_nariai (narystes_ID, komandos_ID, vartotojo_ID) VALUES
(10, 6, 6), (11, 7, 8), (12, 8, 10);

INSERT INTO Turnyrai (turnyro_ID, pavadinimas, zaidimas, pradzios_data, pabaigos_data, maks_komandu, busena, organizatoriaus_ID) VALUES
(3, 'Mini Cup', 'Counter-Strike 2', '2027-01-10', '2027-01-15', 2, 'registracija', 2);

INSERT INTO Registracijos (registracijos_ID, komandos_ID, turnyro_ID, busena, priezastis, data) VALUES
(7, 6, 3, 'patvirtinta', NULL, '2026-12-01 10:00:00'),
(8, 7, 3, 'patvirtinta', NULL, '2026-12-01 10:10:00'),
(9, 8, 3, 'laukiama',    NULL, '2026-12-01 10:20:00');
