-- Jalankan di phpMyAdmin (database quizku) HANYA jika tabel detail_hasil belum ada.
-- Aman dijalankan berulang: tidak akan menimpa tabel yang sudah ada.
USE quizku;

CREATE TABLE IF NOT EXISTS detail_hasil (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_hasil INT NOT NULL,
    id_soal INT NOT NULL,
    jawaban_peserta CHAR(1) NULL,
    is_benar TINYINT(1) DEFAULT 0,
    FOREIGN KEY (id_hasil)
        REFERENCES hasil(id_hasil)
        ON DELETE CASCADE,
    FOREIGN KEY (id_soal)
        REFERENCES soal(id_soal)
        ON DELETE CASCADE
);
