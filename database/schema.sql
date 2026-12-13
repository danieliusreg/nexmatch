-- =====================================================================
-- NexMatch duomenų bazė (MySQL / MariaDB, XAMPP)
-- Pagal "3. Sistemos projektavimo dokumentas" (8 lentelės, 12 išorinių raktų).
-- Tipai pritaikyti MySQL: NUMBER(n) -> INT/TINYINT, VARCHAR2 -> VARCHAR,
-- Oracle DATE (su laiku) -> DATETIME ten, kur reikia laiko.
-- Importavimas: phpMyAdmin -> Import -> pasirinkti šį failą, po to seed.sql
-- =====================================================================

CREATE DATABASE IF NOT EXISTS nexmatch
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nexmatch;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS Rezultatai;
DROP TABLE IF EXISTS Rezultatu_pateikimai;
DROP TABLE IF EXISTS Rungtynes;
DROP TABLE IF EXISTS Registracijos;
DROP TABLE IF EXISTS Turnyrai;
DROP TABLE IF EXISTS Komandu_nariai;
DROP TABLE IF EXISTS Komandos;
DROP TABLE IF EXISTS Vartotojai;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE Vartotojai (
  vartotojo_ID       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  vardas             VARCHAR(50)  NOT NULL,
  pavarde            VARCHAR(50)  NOT NULL,
  el_pastas          VARCHAR(100) NOT NULL,
  slaptazodis        VARCHAR(100) NOT NULL,           -- saugomas tik password_hash() rezultatas
  tipas              VARCHAR(20)  NOT NULL,
  aktyvus            TINYINT(1)   NOT NULL DEFAULT 1,
  nesek_bandymai     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  blokuota_iki       DATETIME     NULL,                -- blokavimas 15 min. po 5 nesekmingu bandymu
  registracijos_data DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (vartotojo_ID),
  UNIQUE KEY uq_vartotojai_el_pastas (el_pastas),
  CONSTRAINT ck_vartotojai_tipas CHECK (tipas IN ('zaidejas', 'organizatorius', 'administratorius')),
  CONSTRAINT ck_vartotojai_aktyvus CHECK (aktyvus IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Komandos (
  komandos_ID  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pavadinimas  VARCHAR(100) NOT NULL,
  logotipas    VARCHAR(255) NULL,                      -- kelias iki paveikslelio
  kapitono_ID  INT UNSIGNED NOT NULL,
  PRIMARY KEY (komandos_ID),
  UNIQUE KEY uq_komandos_pavadinimas (pavadinimas),
  CONSTRAINT fk_komandos_kapitonas FOREIGN KEY (kapitono_ID) REFERENCES Vartotojai (vartotojo_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Komandu_nariai (
  narystes_ID   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  komandos_ID   INT UNSIGNED NOT NULL,
  vartotojo_ID  INT UNSIGNED NOT NULL,
  PRIMARY KEY (narystes_ID),
  UNIQUE KEY uq_nariai_komanda_vartotojas (komandos_ID, vartotojo_ID),
  CONSTRAINT fk_nariai_komanda   FOREIGN KEY (komandos_ID)  REFERENCES Komandos (komandos_ID),
  CONSTRAINT fk_nariai_vartotojas FOREIGN KEY (vartotojo_ID) REFERENCES Vartotojai (vartotojo_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Turnyrai (
  turnyro_ID          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pavadinimas         VARCHAR(100) NOT NULL,
  zaidimas            VARCHAR(50)  NOT NULL,
  pradzios_data       DATE         NOT NULL,
  pabaigos_data       DATE         NOT NULL,
  maks_komandu        SMALLINT UNSIGNED NOT NULL,
  busena              VARCHAR(20)  NOT NULL,
  organizatoriaus_ID  INT UNSIGNED NOT NULL,
  PRIMARY KEY (turnyro_ID),
  CONSTRAINT ck_turnyrai_busena CHECK (busena IN ('registracija', 'vyksta', 'baigtas', 'atsauktas')),
  CONSTRAINT fk_turnyrai_organizatorius FOREIGN KEY (organizatoriaus_ID) REFERENCES Vartotojai (vartotojo_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Registracijos (
  registracijos_ID  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  komandos_ID       INT UNSIGNED NOT NULL,
  turnyro_ID        INT UNSIGNED NOT NULL,
  busena            VARCHAR(20)  NOT NULL DEFAULT 'laukiama',
  priezastis        VARCHAR(255) NULL,                 -- atmetimo / pasalinimo priezastis
  data              DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (registracijos_ID),
  CONSTRAINT ck_registracijos_busena CHECK (busena IN ('laukiama', 'patvirtinta', 'atmesta', 'pasalinta')),
  CONSTRAINT fk_registracijos_komanda FOREIGN KEY (komandos_ID) REFERENCES Komandos (komandos_ID),
  CONSTRAINT fk_registracijos_turnyras FOREIGN KEY (turnyro_ID) REFERENCES Turnyrai (turnyro_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Rungtynes (
  rungtynes_ID  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  turnyro_ID    INT UNSIGNED NOT NULL,
  komanda1_ID   INT UNSIGNED NOT NULL,
  komanda2_ID   INT UNSIGNED NOT NULL,
  laikas        DATETIME     NOT NULL,
  vieta         VARCHAR(100) NULL,
  busena        VARCHAR(30)  NOT NULL DEFAULT 'suplanuotos',
  PRIMARY KEY (rungtynes_ID),
  CONSTRAINT ck_rungtynes_busena CHECK (busena IN ('suplanuotos', 'laukiama_patvirtinimo', 'nesutampa', 'baigtos')),
  CONSTRAINT fk_rungtynes_turnyras FOREIGN KEY (turnyro_ID)  REFERENCES Turnyrai (turnyro_ID),
  CONSTRAINT fk_rungtynes_komanda1 FOREIGN KEY (komanda1_ID) REFERENCES Komandos (komandos_ID),
  CONSTRAINT fk_rungtynes_komanda2 FOREIGN KEY (komanda2_ID) REFERENCES Komandos (komandos_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Rezultatu_pateikimai (
  pateikimo_ID     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  rungtynes_ID     INT UNSIGNED NOT NULL,
  komandos_ID      INT UNSIGNED NOT NULL,              -- kuri komanda pateike
  komanda1_taskai  SMALLINT UNSIGNED NOT NULL,
  komanda2_taskai  SMALLINT UNSIGNED NOT NULL,
  irodymas         VARCHAR(255) NULL,                  -- ekrano nuotraukos kelias
  pateikimo_data   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (pateikimo_ID),
  UNIQUE KEY uq_pateikimai_rungtynes_komanda (rungtynes_ID, komandos_ID),
  CONSTRAINT fk_pateikimai_rungtynes FOREIGN KEY (rungtynes_ID) REFERENCES Rungtynes (rungtynes_ID),
  CONSTRAINT fk_pateikimai_komanda   FOREIGN KEY (komandos_ID)  REFERENCES Komandos (komandos_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Rezultatai (
  rezultato_ID     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  rungtynes_ID     INT UNSIGNED NOT NULL,
  komanda1_taskai  SMALLINT UNSIGNED NOT NULL,
  komanda2_taskai  SMALLINT UNSIGNED NOT NULL,
  patvirtintas     TINYINT(1)   NOT NULL DEFAULT 0,
  PRIMARY KEY (rezultato_ID),
  -- Pasirinktinai (nera dokumente): vienos rungtyniu - vienas rezultatas:
  -- UNIQUE KEY uq_rezultatai_rungtynes (rungtynes_ID),
  CONSTRAINT ck_rezultatai_patvirtintas CHECK (patvirtintas IN (0, 1)),
  CONSTRAINT fk_rezultatai_rungtynes FOREIGN KEY (rungtynes_ID) REFERENCES Rungtynes (rungtynes_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
