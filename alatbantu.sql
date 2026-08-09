/*
 Navicat Premium Data Transfer

 Source Server         : lokal
 Source Server Type    : MySQL
 Source Server Version : 100420
 Source Host           : localhost:3306
 Source Schema         : sikbaru

 Target Server Type    : MySQL
 Target Server Version : 100420
 File Encoding         : 65001

 Date: 18/07/2026 05:48:01
*/

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------
-- Table structure for hak_akses
-- ----------------------------
CREATE TABLE `hak_akses`  (
  `nik` varchar(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `dashboard` enum('1','0') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '1',
  `manajemen` enum('1','0') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '0',
  `dokter` enum('1','0') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '0',
  `pegawai` enum('1','0') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '0',
  `kasir` enum('0','1') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '0',
  `keuangan` enum('0','1') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '0',
  `surat_masuk` enum('0','1') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '0',
  `surat_keluar` enum('0','1') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '0',
  PRIMARY KEY (`nik`) USING BTREE,
  CONSTRAINT `hak_akses_ibfk_1` FOREIGN KEY (`nik`) REFERENCES `pegawai` (`nik`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci ROW_FORMAT = Dynamic;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------
-- Table structure for atasan_pegawai
-- ----------------------------
CREATE TABLE `atasan_pegawai`  (
  `nik` varchar(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `nik_atasan` varchar(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  PRIMARY KEY (`nik`) USING BTREE,
  INDEX `nik_atasan`(`nik_atasan`) USING BTREE,
  CONSTRAINT `atasan_pegawai_ibfk_1` FOREIGN KEY (`nik`) REFERENCES `pegawai` (`nik`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `atasan_pegawai_ibfk_2` FOREIGN KEY (`nik_atasan`) REFERENCES `pegawai` (`nik`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB CHARACTER SET = latin1 COLLATE = latin1_swedish_ci ROW_FORMAT = Dynamic;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------
-- Table structure for persetujuan_cuti
-- ----------------------------
CREATE TABLE `persetujuan_cuti`  (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_pengajuan` varchar(17) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `level` int(11) NOT NULL,
  `nik_approver` varchar(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `status` enum('Pending','Disetujui','Ditolak') CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT 'Pending',
  `tanggal_keputusan` datetime(0) NULL DEFAULT NULL,
  `catatan` varchar(150) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `no_pengajuan`(`no_pengajuan`) USING BTREE,
  INDEX `nik_approver`(`nik_approver`) USING BTREE,
  CONSTRAINT `persetujuan_cuti_ibfk_1` FOREIGN KEY (`no_pengajuan`) REFERENCES `pengajuan_cuti` (`no_pengajuan`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `persetujuan_cuti_ibfk_2` FOREIGN KEY (`nik_approver`) REFERENCES `pegawai` (`nik`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = latin1 COLLATE = latin1_swedish_ci ROW_FORMAT = Dynamic;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------
-- Table structure for kontrak_pegawai
-- ----------------------------
CREATE TABLE `kontrak_pegawai`  (
  `nik` varchar(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `tipe` enum('Kontrak Pegawai','SIP Dokter') CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `nomor_dokumen` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT NULL,
  `tanggal_mulai` date NULL DEFAULT NULL,
  `tanggal_habis` date NULL DEFAULT NULL,
  `keterangan` varchar(200) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT NULL,
  PRIMARY KEY (`nik`, `tipe`) USING BTREE,
  CONSTRAINT `kontrak_pegawai_ibfk_1` FOREIGN KEY (`nik`) REFERENCES `pegawai` (`nik`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB CHARACTER SET = latin1 COLLATE = latin1_swedish_ci ROW_FORMAT = Dynamic;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------
-- Table structure for face_vector
-- ----------------------------
CREATE TABLE `face_vector`  (
  `nik` varchar(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `vector` longtext CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `created_at` timestamp(0) NOT NULL DEFAULT current_timestamp(0),
  PRIMARY KEY (`nik`) USING BTREE,
  CONSTRAINT `fk_face_vector_pegawai` FOREIGN KEY (`nik`) REFERENCES `pegawai` (`nik`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB CHARACTER SET = latin1 COLLATE = latin1_swedish_ci ROW_FORMAT = Dynamic;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------
-- Table structure for master_komponen_gaji
-- ----------------------------
CREATE TABLE `master_komponen_gaji`  (
  `kode` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `nama_komponen` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `jenis` enum('Penerimaan','Potongan') CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  PRIMARY KEY (`kode`) USING BTREE
) ENGINE = InnoDB CHARACTER SET = latin1 COLLATE = latin1_swedish_ci ROW_FORMAT = Dynamic;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------
-- Table structure for gajidantunjangan
-- ----------------------------
CREATE TABLE `gajidantunjangan`  (
  `nik` varchar(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `periode_gaji` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `total_penerimaan` decimal(15, 2) NULL DEFAULT 0,
  `total_potongan` decimal(15, 2) NULL DEFAULT 0,
  `gaji_diterima` decimal(15, 2) NULL DEFAULT 0,
  `tanggal_cetak` date NULL DEFAULT NULL,
  PRIMARY KEY (`nik`, `periode_gaji`) USING BTREE,
  CONSTRAINT `fk_gaji_pegawai` FOREIGN KEY (`nik`) REFERENCES `pegawai` (`nik`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE = InnoDB CHARACTER SET = latin1 COLLATE = latin1_swedish_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Table structure for gajidantunjangan_detail
-- ----------------------------
CREATE TABLE `gajidantunjangan_detail`  (
  `nik` varchar(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `periode_gaji` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `kode_komponen` varchar(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `nominal` decimal(15, 2) NULL DEFAULT 0,
  PRIMARY KEY (`nik`, `periode_gaji`, `kode_komponen`) USING BTREE,
  INDEX `fk_detail_master`(`kode_komponen`) USING BTREE,
  CONSTRAINT `fk_detail_gaji` FOREIGN KEY (`nik`, `periode_gaji`) REFERENCES `gajidantunjangan` (`nik`, `periode_gaji`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_master` FOREIGN KEY (`kode_komponen`) REFERENCES `master_komponen_gaji` (`kode`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_pegawai` FOREIGN KEY (`nik`) REFERENCES `pegawai` (`nik`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE = InnoDB CHARACTER SET = latin1 COLLATE = latin1_swedish_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Table structure for mapping_absensi
-- ----------------------------
CREATE TABLE `mapping_absensi`  (
  `nik` varchar(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `id` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '0',
  PRIMARY KEY (`nik`) USING BTREE,
  INDEX `id`(`id`) USING BTREE,
  CONSTRAINT `mapping_absensi_ibfk_1` FOREIGN KEY (`nik`) REFERENCES `pegawai` (`nik`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci ROW_FORMAT = Dynamic;

SET FOREIGN_KEY_CHECKS = 1;


-- ----------------------------
-- Table structure for detail_absensi
-- ----------------------------
CREATE TABLE `detail_absensi`  (
  `id` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '0',
  `tanggal` datetime(0) NOT NULL,
  INDEX `detail_absensi_ibfk_1`(`id`) USING BTREE,
  CONSTRAINT `detail_absensi_ibfk_1` FOREIGN KEY (`id`) REFERENCES `mapping_absensi` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci ROW_FORMAT = Dynamic;


-- ----------------------------
-- Table structure for surat_masuk_disposisi_level
-- ----------------------------
CREATE TABLE `surat_masuk_disposisi_level`  (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_urut` varchar(15) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `level` tinyint(4) NOT NULL,
  `nik` varchar(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `jabatan_label` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT NULL,
  `status_disposisi` enum('Menunggu','Sudah Disposisi') CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT 'Menunggu',
  `tgl_disposisi` datetime(0) NULL DEFAULT NULL,
  `isi_disposisi` text CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL,
  `harap` varchar(300) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT NULL,
  `catatan` varchar(300) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT NULL,
  `pengesahan` enum('true','false') CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT 'false',
  `user_input` varchar(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `no_urut`(`no_urut`) USING BTREE,
  INDEX `nik`(`nik`) USING BTREE,
  INDEX `level`(`level`) USING BTREE,
  INDEX `fk_sm_disposisi_user_input`(`user_input`) USING BTREE,
  CONSTRAINT `fk_disposisi_level_pegawai` FOREIGN KEY (`nik`) REFERENCES `pegawai` (`nik`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_disposisi_level_surat` FOREIGN KEY (`no_urut`) REFERENCES `surat_masuk` (`no_urut`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_sm_disposisi_user_input` FOREIGN KEY (`user_input`) REFERENCES `pegawai` (`nik`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB AUTO_INCREMENT = 13 CHARACTER SET = latin1 COLLATE = latin1_swedish_ci ROW_FORMAT = Dynamic;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------
-- Table structure for surat_keluar_disposisi_level
-- ----------------------------

CREATE TABLE `surat_keluar_disposisi_level`  (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_urut` varchar(15) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `level` tinyint(4) NOT NULL,
  `nik` varchar(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `jabatan_label` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT NULL,
  `status_disposisi` enum('Menunggu','Sudah Disposisi') CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT 'Menunggu',
  `tgl_disposisi` datetime(0) NULL DEFAULT NULL,
  `isi_disposisi` text CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL,
  `harap` varchar(300) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT NULL,
  `catatan` varchar(300) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT NULL,
  `pengesahan` enum('true','false') CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT 'false',
  `user_input` varchar(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `no_urut`(`no_urut`) USING BTREE,
  INDEX `nik`(`nik`) USING BTREE,
  INDEX `level`(`level`) USING BTREE,
  INDEX `fk_sk_disposisi_user_input`(`user_input`) USING BTREE,
  CONSTRAINT `fk_sk_disposisi_level_pegawai` FOREIGN KEY (`nik`) REFERENCES `pegawai` (`nik`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_sk_disposisi_level_surat` FOREIGN KEY (`no_urut`) REFERENCES `surat_keluar` (`no_urut`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_sk_disposisi_user_input` FOREIGN KEY (`user_input`) REFERENCES `pegawai` (`nik`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB AUTO_INCREMENT = 10 CHARACTER SET = latin1 COLLATE = latin1_swedish_ci ROW_FORMAT = Dynamic;

SET FOREIGN_KEY_CHECKS = 1;


-- ----------------------------
-- Table structure for reqruitment_akun
-- ----------------------------
CREATE TABLE `reqruitment_akun`  (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `no_hp` varchar(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `password` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `nama_lengkap` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `status_aktif` enum('AKTIF','NONAKTIF') CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT 'AKTIF',
  `created_at` datetime(0) NULL DEFAULT current_timestamp(0),
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `email_unique`(`email`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 3 CHARACTER SET = latin1 COLLATE = latin1_swedish_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Table structure for reqruitment_berkas
-- ----------------------------
CREATE TABLE `reqruitment_berkas`  (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_recruitment` int(11) NOT NULL,
  `jenis_berkas` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `nama_berkas` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `file_path` varchar(500) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `ukuran_kb` int(11) NULL DEFAULT 0,
  `uploaded_at` datetime(0) NULL DEFAULT current_timestamp(0),
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `id_recruitment`(`id_recruitment`) USING BTREE,
  CONSTRAINT `fk_reqruitment_berkas` FOREIGN KEY (`id_recruitment`) REFERENCES `reqruitment_pegawai` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB AUTO_INCREMENT = 5 CHARACTER SET = latin1 COLLATE = latin1_swedish_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Table structure for reqruitment_pegawai
-- ----------------------------
CREATE TABLE `reqruitment_pegawai`  (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_akun` int(11) NOT NULL,
  `posisi_dilamar` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `stts_recruitment` enum('PENDAFTARAN','SELEKSI_BERKAS','WAWANCARA','LOLOS','DITOLAK') CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT 'PENDAFTARAN',
  `tgl_daftar` datetime(0) NULL DEFAULT current_timestamp(0),
  `no_ktp` varchar(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '',
  `nama` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `jk` enum('Pria','Wanita') CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT 'Pria',
  `agama` varchar(25) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT NULL,
  `tinggi_badan` int(3) NULL DEFAULT NULL,
  `berat_badan` int(3) NULL DEFAULT NULL,
  `tmp_lahir` varchar(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '',
  `tgl_lahir` date NULL DEFAULT NULL,
  `alamat` varchar(200) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '',
  `kota` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '',
  `pendidikan` varchar(80) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '',
  `npwp` varchar(25) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '',
  `bpd` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '',
  `rekening` varchar(25) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '',
  `photo` varchar(500) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT NULL,
  `nik` varchar(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT NULL,
  `jbtn` varchar(25) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT '-',
  `jnj_jabatan` varchar(5) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT '-',
  `kode_kelompok` varchar(3) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT '-',
  `kode_resiko` varchar(3) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT '-',
  `kode_emergency` varchar(3) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT '-',
  `departemen` char(4) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT '-',
  `bidang` varchar(15) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT '-',
  `stts_wp` char(5) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT '-',
  `stts_kerja` char(3) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT '-',
  `gapok` double NULL DEFAULT 0,
  `mulai_kerja` date NULL DEFAULT NULL,
  `ms_kerja` enum('<1','PT','FT>1') CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT '<1',
  `indexins` char(4) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT '-',
  `stts_aktif` enum('AKTIF','CUTI','KELUAR','TENAGA LUAR','NON AKTIF') CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT 'AKTIF',
  `wajibmasuk` tinyint(2) NULL DEFAULT 0,
  `pengurang` double NULL DEFAULT 0,
  `indek` tinyint(4) NULL DEFAULT 0,
  `mulai_kontrak` date NULL DEFAULT NULL,
  `cuti_diambil` int(11) NULL DEFAULT 0,
  `dankes` double NULL DEFAULT 0,
  `catatan_hrd` text CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `id_akun`(`id_akun`) USING BTREE,
  INDEX `stts_recruitment`(`stts_recruitment`) USING BTREE,
  CONSTRAINT `fk_reqruitment_akun` FOREIGN KEY (`id_akun`) REFERENCES `reqruitment_akun` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB AUTO_INCREMENT = 2 CHARACTER SET = latin1 COLLATE = latin1_swedish_ci ROW_FORMAT = Dynamic;

SET FOREIGN_KEY_CHECKS = 1;