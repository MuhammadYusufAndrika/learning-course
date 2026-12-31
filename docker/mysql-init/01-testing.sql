-- Database terpisah untuk test, supaya data pengembangan tidak terhapus.
-- Pola nama mencakup database tambahan yang dibuat test paralel.
CREATE DATABASE IF NOT EXISTS german_course_test;
GRANT ALL PRIVILEGES ON `german\_course\_test%`.* TO 'german'@'%';
