-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Nov 11, 2026 at 06:20 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ql-su-kien`
--

-- --------------------------------------------------------

--
-- Table structure for table `bantochuc`
--

CREATE TABLE `bantochuc` (
  `MaBanToChuc` int(11) NOT NULL,
  `TenBanToChuc` varchar(150) NOT NULL,
  `Email` varchar(150) NOT NULL,
  `SoDienThoai` varchar(20) DEFAULT NULL,
  `MaTaiKhoan` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dangky`
--

CREATE TABLE `dangky` (
  `MaDangKy` int(11) NOT NULL,
  `ThoiGianDangKy` datetime NOT NULL DEFAULT current_timestamp(),
  `MaNguoiThamGia` int(11) NOT NULL,
  `MaSuKien` int(11) NOT NULL,
  `MaVe` int(11) NOT NULL,
  `MaHoaDon` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hoadon`
--

CREATE TABLE `hoadon` (
  `MaHoaDon` int(11) NOT NULL,
  `TongTien` decimal(12,2) DEFAULT NULL,
  `TrangThaiThanhToan` enum('CHO_THANH_TOAN','DA_THANH_TOAN') NOT NULL DEFAULT 'CHO_THANH_TOAN',
  `NgayLap` datetime NOT NULL DEFAULT current_timestamp(),
  `MaGiaoDich` varchar(100) DEFAULT NULL,
  `ThoiGianThanhToan` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `loaisukien`
--

CREATE TABLE `loaisukien` (
  `MaLoaiSuKien` int(11) NOT NULL,
  `TenLoaiSuKien` varchar(150) NOT NULL,
  `MoTa` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `loaive`
--

CREATE TABLE `loaive` (
  `MaLoaiVe` int(11) NOT NULL,
  `TenLoaiVe` varchar(100) NOT NULL,
  `MoTa` text DEFAULT NULL,
  `GiaVe` decimal(12,2) NOT NULL DEFAULT 0.00,
  `SoLuongVe` int(11) DEFAULT NULL,
  `MaSuKien` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `nguoithamgia`
--

CREATE TABLE `nguoithamgia` (
  `MaNguoiThamGia` int(11) NOT NULL,
  `TenNguoiThamGia` varchar(150) NOT NULL,
  `NgaySinh` date DEFAULT NULL,
  `Email` varchar(150) NOT NULL,
  `SoDienThoai` varchar(20) DEFAULT NULL,
  `MaTaiKhoan` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quantrivien`
--

CREATE TABLE `quantrivien` (
  `MaQuanTriVien` int(11) NOT NULL,
  `MaTaiKhoan` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sukien`
--

CREATE TABLE `sukien` (
  `MaSuKien` int(11) NOT NULL,
  `TenSuKien` varchar(200) NOT NULL,
  `NoiDungMoTa` text DEFAULT NULL,
  `ThoiGianBatDau` datetime NOT NULL,
  `ThoiGianKetThuc` datetime NOT NULL,
  `SoVeToiDa` int(11) DEFAULT NULL,
  `CoMienPhi` tinyint(1) NOT NULL DEFAULT 0,
  `AnhSuKien` varchar(255) DEFAULT NULL,
  `AnhSoDoChonNgoi` varchar(255) DEFAULT NULL,
  `DiaDiemToChuc` varchar(255) DEFAULT NULL,
  `TrangThaiSuKien` tinyint(4) NOT NULL DEFAULT 0 COMMENT '0: Sap dien ra, 1: Dang dien ra, 2: Da ket thuc',
  `DaDang` tinyint(1) NOT NULL DEFAULT 0,
  `MaLoaiSuKien` int(11) NOT NULL,
  `MaBanToChuc` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `taikhoandangnhap`
--

CREATE TABLE `taikhoandangnhap` (
  `MaTaiKhoan` int(11) NOT NULL,
  `TenDangNhap` varchar(100) NOT NULL,
  `MatKhau` varchar(255) NOT NULL,
  `VaiTro` enum('QUAN_TRI_VIEN','BAN_TO_CHUC','NGUOI_THAM_GIA') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ve`
--

CREATE TABLE `ve` (
  `MaVe` int(11) NOT NULL,
  `TenVe` varchar(150) NOT NULL,
  `MaLoaiVe` int(11) NOT NULL,
  `MaSuKien` int(11) NOT NULL,
  `MaQR` varchar(255) DEFAULT NULL,
  `MaGiaoDich` varchar(100) DEFAULT NULL,
  `TrangThaiCheckin` tinyint(4) NOT NULL DEFAULT 0 COMMENT '0: Chua checkin, 1: Da checkin',
  `ThoiGianCheckin` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bantochuc`
--
ALTER TABLE `bantochuc`
  ADD PRIMARY KEY (`MaBanToChuc`),
  ADD UNIQUE KEY `Email` (`Email`),
  ADD UNIQUE KEY `MaTaiKhoan` (`MaTaiKhoan`);

--
-- Indexes for table `dangky`
--
ALTER TABLE `dangky`
  ADD PRIMARY KEY (`MaDangKy`),
  ADD KEY `FK_DK_NTG` (`MaNguoiThamGia`),
  ADD KEY `FK_DK_SK` (`MaSuKien`),
  ADD KEY `FK_DK_VE` (`MaVe`),
  ADD KEY `FK_DK_HOADON` (`MaHoaDon`);

--
-- Indexes for table `hoadon`
--
ALTER TABLE `hoadon`
  ADD PRIMARY KEY (`MaHoaDon`);

--
-- Indexes for table `loaisukien`
--
ALTER TABLE `loaisukien`
  ADD PRIMARY KEY (`MaLoaiSuKien`);

--
-- Indexes for table `loaive`
--
ALTER TABLE `loaive`
  ADD PRIMARY KEY (`MaLoaiVe`),
  ADD KEY `idx_loaive_masukien` (`MaSuKien`);

--
-- Indexes for table `nguoithamgia`
--
ALTER TABLE `nguoithamgia`
  ADD PRIMARY KEY (`MaNguoiThamGia`),
  ADD UNIQUE KEY `Email` (`Email`),
  ADD UNIQUE KEY `MaTaiKhoan` (`MaTaiKhoan`);

--
-- Indexes for table `quantrivien`
--
ALTER TABLE `quantrivien`
  ADD PRIMARY KEY (`MaQuanTriVien`),
  ADD UNIQUE KEY `MaTaiKhoan` (`MaTaiKhoan`);

--
-- Indexes for table `sukien`
--
ALTER TABLE `sukien`
  ADD PRIMARY KEY (`MaSuKien`),
  ADD KEY `FK_SK_LOAISK` (`MaLoaiSuKien`),
  ADD KEY `FK_SK_BTC` (`MaBanToChuc`);

--
-- Indexes for table `taikhoandangnhap`
--
ALTER TABLE `taikhoandangnhap`
  ADD PRIMARY KEY (`MaTaiKhoan`),
  ADD UNIQUE KEY `TenDangNhap` (`TenDangNhap`);

--
-- Indexes for table `ve`
--
ALTER TABLE `ve`
  ADD PRIMARY KEY (`MaVe`),
  ADD KEY `FK_VE_LOAIVE` (`MaLoaiVe`),
  ADD KEY `FK_VE_SUKIEN` (`MaSuKien`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bantochuc`
--
ALTER TABLE `bantochuc`
  MODIFY `MaBanToChuc` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dangky`
--
ALTER TABLE `dangky`
  MODIFY `MaDangKy` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hoadon`
--
ALTER TABLE `hoadon`
  MODIFY `MaHoaDon` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `loaisukien`
--
ALTER TABLE `loaisukien`
  MODIFY `MaLoaiSuKien` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `loaive`
--
ALTER TABLE `loaive`
  MODIFY `MaLoaiVe` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `nguoithamgia`
--
ALTER TABLE `nguoithamgia`
  MODIFY `MaNguoiThamGia` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `quantrivien`
--
ALTER TABLE `quantrivien`
  MODIFY `MaQuanTriVien` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sukien`
--
ALTER TABLE `sukien`
  MODIFY `MaSuKien` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `taikhoandangnhap`
--
ALTER TABLE `taikhoandangnhap`
  MODIFY `MaTaiKhoan` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ve`
--
ALTER TABLE `ve`
  MODIFY `MaVe` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bantochuc`
--
ALTER TABLE `bantochuc`
  ADD CONSTRAINT `FK_BTC_TAIKHOAN` FOREIGN KEY (`MaTaiKhoan`) REFERENCES `taikhoandangnhap` (`MaTaiKhoan`) ON UPDATE CASCADE;

--
-- Constraints for table `dangky`
--
ALTER TABLE `dangky`
  ADD CONSTRAINT `FK_DK_HOADON` FOREIGN KEY (`MaHoaDon`) REFERENCES `hoadon` (`MaHoaDon`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `FK_DK_NTG` FOREIGN KEY (`MaNguoiThamGia`) REFERENCES `nguoithamgia` (`MaNguoiThamGia`) ON UPDATE CASCADE,
  ADD CONSTRAINT `FK_DK_SK` FOREIGN KEY (`MaSuKien`) REFERENCES `sukien` (`MaSuKien`) ON UPDATE CASCADE,
  ADD CONSTRAINT `FK_DK_VE` FOREIGN KEY (`MaVe`) REFERENCES `ve` (`MaVe`) ON UPDATE CASCADE;

--
-- Constraints for table `loaive`
--
ALTER TABLE `loaive`
  ADD CONSTRAINT `FK_LOAIVE_SUKIEN` FOREIGN KEY (`MaSuKien`) REFERENCES `sukien` (`MaSuKien`) ON UPDATE CASCADE;

--
-- Constraints for table `nguoithamgia`
--
ALTER TABLE `nguoithamgia`
  ADD CONSTRAINT `FK_NTG_TAIKHOAN` FOREIGN KEY (`MaTaiKhoan`) REFERENCES `taikhoandangnhap` (`MaTaiKhoan`) ON UPDATE CASCADE;

--
-- Constraints for table `quantrivien`
--
ALTER TABLE `quantrivien`
  ADD CONSTRAINT `FK_QTV_TAIKHOAN` FOREIGN KEY (`MaTaiKhoan`) REFERENCES `taikhoandangnhap` (`MaTaiKhoan`) ON UPDATE CASCADE;

--
-- Constraints for table `sukien`
--
ALTER TABLE `sukien`
  ADD CONSTRAINT `FK_SK_BTC` FOREIGN KEY (`MaBanToChuc`) REFERENCES `bantochuc` (`MaBanToChuc`) ON UPDATE CASCADE,
  ADD CONSTRAINT `FK_SK_LOAISK` FOREIGN KEY (`MaLoaiSuKien`) REFERENCES `loaisukien` (`MaLoaiSuKien`) ON UPDATE CASCADE;

--
-- Constraints for table `ve`
--
ALTER TABLE `ve`
  ADD CONSTRAINT `FK_VE_LOAIVE` FOREIGN KEY (`MaLoaiVe`) REFERENCES `loaive` (`MaLoaiVe`) ON UPDATE CASCADE,
  ADD CONSTRAINT `FK_VE_SUKIEN` FOREIGN KEY (`MaSuKien`) REFERENCES `sukien` (`MaSuKien`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
