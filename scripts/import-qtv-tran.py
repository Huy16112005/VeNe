#!/usr/bin/env python3
"""Integrate the QTV contribution from VeNeTran.zip into the existing VeNe repository.

Preserves the shared AuthService.php, bootstrap.php, database.php and all NTG/BTC
files. Can be rerun safely: only the dedicated QTV files are overwritten.
Usage: python3 scripts/import-qtv-tran.py /path/to/VeNeTran.zip
"""
from __future__ import annotations

import pathlib
import re
import sys
import zipfile

ROOT = pathlib.Path(__file__).resolve().parent.parent

MAPPINGS = {
    "app/core/AdminService.php": "app/core/QtvTranAdminService.php",
    "app/core/auth.php": "app/core/QtvTranAuth.php",
    "app/views/partials/qtv/header.php": "app/views/partials/qtv/header.php",
    "app/views/partials/qtv/sidebar.php": "app/views/partials/qtv/sidebar.php",
    "public/qtv/tong-quan.php": "public/qtv/tong-quan.php",
    "public/qtv/thong-ke.php": "public/qtv/thong-ke.php",
    "public/qtv/quan-ly-tai-khoan.php": "public/qtv/quan-ly-tai-khoan.php",
    "public/qtv/quan-ly-loai-su-kien.php": "public/qtv/quan-ly-loai-su-kien.php",
    "public/assets/css/common/global.css": "public/assets/css/common/global.css",
    "public/assets/css/qtv/tong-quan.css": "public/assets/css/qtv/tong-quan.css",
    "public/assets/css/qtv/thong-ke.css": "public/assets/css/qtv/thong-ke.css",
    "public/assets/css/qtv/quan-ly-tai-khoan.css": "public/assets/css/qtv/quan-ly-tai-khoan.css",
    "public/assets/js/common/app.js": "public/assets/js/common/app.js",
    "public/assets/js/qtv/quan-ly-tai-khoan.js": "public/assets/js/qtv/quan-ly-tai-khoan.js",
}

BRIDGE = """<?php
declare(strict_types=1);
/** QTV contribution bridge; keeps the integrated NTG/BTC login untouched. */
require_once __DIR__.'/bootstrap.php';
require_once __DIR__.'/QtvTranAuth.php';
require_once __DIR__.'/QtvTranAdminService.php';
"""


def modify(path: str, source: str) -> str:
    if path.startswith("public/qtv/"):
        old = "require_once __DIR__ . '/../../app/core/bootstrap.php';"
        if old not in source:
            raise ValueError("Không tìm thấy phần nạp bootstrap cần tích hợp: " + path)
        return source.replace(
            old,
            "require_once __DIR__ . '/../../app/core/QtvTranBridge.php';",
            1,
        )
    if path == "app/core/AdminService.php":
        source = source.replace(
            "'registrations' => $this->scalar('SELECT COUNT(*) FROM dangky'),",
            "'registrations' => $this->scalar(\"SELECT COUNT(*) FROM dangky d JOIN hoadon h ON h.MaHoaDon=d.MaHoaDon WHERE h.TrangThaiThanhToan<>'DA_HUY'\"),",
        )
        old = (
            "FROM sukien s LEFT JOIN dangky d ON d.MaSuKien = s.MaSuKien\n"
            "                 GROUP BY"
        )
        new = (
            "FROM sukien s LEFT JOIN dangky d ON d.MaSuKien = s.MaSuKien\n"
            "                     AND EXISTS (SELECT 1 FROM hoadon h WHERE h.MaHoaDon=d.MaHoaDon AND h.TrangThaiThanhToan<>\\'DA_HUY\\')\n"
            "                 GROUP BY"
        )
        if old not in source:
            raise ValueError("Không tìm thấy truy vấn xếp hạng sự kiện.")
        source = source.replace(old, new)
        source = source.replace(
            "'tickets' => $this->scalar('SELECT COUNT(*) FROM ve'),",
            "'tickets' => $this->scalar(\"SELECT COUNT(*) FROM ve v JOIN dangky d ON d.MaVe=v.MaVe JOIN hoadon h ON h.MaHoaDon=d.MaHoaDon WHERE h.TrangThaiThanhToan<>'DA_HUY'\"),",
        )
    return source


def main() -> int:
    if len(sys.argv) != 2:
        print("Cách chạy: python3 scripts/import-qtv-tran.py /đường/dẫn/VeNeTran.zip")
        return 2
    filename = pathlib.Path(sys.argv[1])
    if not filename.is_file():
        print("Không tìm thấy ZIP:", filename)
        return 2

    # Read and validate everything before changing the project.
    updates = {}
    with zipfile.ZipFile(filename) as archive:
        names = {name for name in archive.namelist() if not name.endswith("/")}
        for source, dest in MAPPINGS.items():
            match = next(
                (name for name in names if name.replace("\\", "/").endswith("/" + source)),
                None,
            )
            if not match:
                raise ValueError("ZIP thiếu file: " + source)
            text = archive.read(match).decode("utf-8-sig")
            updates[dest] = modify(source, text)
    updates["app/core/QtvTranBridge.php"] = BRIDGE

    for name, content in updates.items():
        target = ROOT / name
        target.parent.mkdir(parents=True, exist_ok=True)
        target.write_text(content, encoding="utf-8")
        print("QTV:", name)
    print("Đã ghép", len(updates), "file QTV. Các file NTG, BTC và AuthService.php giữ nguyên.")
    print("Tiếp theo: chạy php -l cho các file PHP và kiểm tra giao diện QTV.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
