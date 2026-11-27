CREATE DATABASE IF NOT EXISTS movieseeker
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE movieseeker;

DROP TABLE IF EXISTS movies;
CREATE TABLE movies (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  production_year SMALLINT UNSIGNED NOT NULL,
  genre VARCHAR(120) NOT NULL,
  description TEXT NOT NULL,
  poster_url VARCHAR(500) DEFAULT NULL
) ENGINE=InnoDB;

INSERT INTO movies (title, production_year, genre, description, poster_url) VALUES
('The Lord of the Rings: The Fellowship of the Ring', 2001, 'Fantasy, Adventure', 'Drużyna wyrusza w niebezpieczną podróż, aby zniszczyć potężny pierścień.', NULL),
('Harry Potter and the Philosopher''s Stone', 2001, 'Fantasy, Adventure', 'Młody czarodziej odkrywa niezwykły świat magii i tajemnic.', NULL),
('The Hobbit: An Unexpected Journey', 2012, 'Fantasy, Adventure', 'Nieoczekiwana wyprawa prowadzi grupę bohaterów ku wielkiej przygodzie.', NULL),
('Inception', 2010, 'Science Fiction, Thriller', 'Złodziej potrafi wkradać się do snów i wykradać sekrety z ludzkich umysłów.', NULL),
('Interstellar', 2014, 'Science Fiction, Drama', 'Grupa astronautów wyrusza poza granice znanego kosmosu w poszukiwaniu przyszłości ludzkości.', NULL),
('The Matrix', 1999, 'Science Fiction, Action', 'Programista odkrywa, że rzeczywistość, którą zna, jest skomplikowaną symulacją.', NULL),
('Knives Out', 2019, 'Thriller, Comedy', 'Detektyw bada tajemniczą śmierć znanego autora powieści kryminalnych.', NULL),
('Se7en', 1995, 'Thriller, Drama', 'Dwóch detektywów ściga seryjnego mordercę kierującego się makabrycznym wzorem.', NULL),
('The Hangover', 2009, 'Comedy', 'Trzech przyjaciół próbuje odtworzyć wydarzenia szalonej nocy w Las Vegas.', NULL),
('Groundhog Day', 1993, 'Comedy, Drama', 'Prezenter pogody przeżywa wciąż ten sam dzień i próbuje odmienić swoje życie.', NULL),
('Toy Story', 1995, 'Animation, Comedy, Adventure', 'Zabawki ożywają, gdy ludzie nie patrzą, a ich świat pełen jest przygód.', NULL),
('Coco', 2017, 'Animation, Drama, Adventure', 'Chłopiec trafia do niezwykłej krainy zmarłych, by odkryć historię swojej rodziny.', NULL),
('The Shawshank Redemption', 1994, 'Drama', 'Historia przyjaźni, nadziei i wytrwałości w murach więzienia.', NULL),
('Mad Max: Fury Road', 2015, 'Action, Adventure', 'Bohaterowie walczą o przetrwanie podczas niebezpiecznej ucieczki przez pustynię.', NULL),
('The Grand Budapest Hotel', 2014, 'Comedy, Drama', 'Pracownicy niezwykłego hotelu zostają uwikłani w serię zabawnych i zaskakujących wydarzeń.', NULL),
('Shutter Island', 2010, 'Thriller, Drama', 'Detektyw bada zaginięcie pacjentki ze szpitala psychiatrycznego na odizolowanej wyspie.', NULL),
('Jumanji: Welcome to the Jungle', 2017, 'Fantasy, Adventure, Comedy', 'Grupa nastolatków zostaje przeniesiona do świata niebezpiecznej gry przygodowej.', NULL);
