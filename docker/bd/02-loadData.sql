USE `db_quotes`;
SET NAMES utf8mb4;

LOAD DATA INFILE '/docker-entrypoint-initdb.d/quotes.csv'
INTO TABLE quotes
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
OPTIONALLY ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(@num, quote, author)
SET id = NULL;

