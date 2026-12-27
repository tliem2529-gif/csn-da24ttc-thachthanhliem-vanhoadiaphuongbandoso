
-- ============================================================
-- FILE: 20261212_add_more_tra_vinh_services.sql
-- THEM CO SO DICH VU MOI TAI TRA VINH
-- CSDL: local_service_map
-- ============================================================

SET NAMES utf8mb4;
USE local_service_map;

-- ------------------------------------------------------------
-- 1. TIM TAI KHOAN TAO DU LIEU
-- ------------------------------------------------------------

SET @created_by = COALESCE(
    (
        SELECT ur.user_id
        FROM user_roles ur
        INNER JOIN roles r ON r.id = ur.role_id
        WHERE r.role_code = 'ADMIN'
        ORDER BY ur.user_id
        LIMIT 1
    ),
    (SELECT id FROM users ORDER BY id LIMIT 1)
);

-- ------------------------------------------------------------
-- 2. BO SUNG DANH MUC
-- ------------------------------------------------------------

INSERT INTO service_categories (name, slug, description, status)
VALUES
(
    'Vận chuyển',
    'van-chuyen',
    'Dịch vụ vận chuyển, giao nhận hàng hóa.',
    'ACTIVE'
),
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    status = 'ACTIVE';

-- ------------------------------------------------------------
-- 3. DAM BAO CO KHU VUC TRA VINH
-- ------------------------------------------------------------

INSERT INTO areas (parent_id, area_name, area_type, status)
SELECT NULL, 'Trà Vinh', 'PROVINCE', 'ACTIVE'
WHERE NOT EXISTS (
    SELECT 1 FROM areas
    WHERE area_name = 'Trà Vinh'
      AND parent_id IS NULL
);

-- ------------------------------------------------------------
-- 4. TAO BANG TAM
-- ------------------------------------------------------------

DROP TEMPORARY TABLE IF EXISTS tmp_more_services;

CREATE TEMPORARY TABLE tmp_more_services (
    category_slug VARCHAR(180) NOT NULL,
    name VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL,
    summary TEXT,
    address VARCHAR(255) NOT NULL,
    latitude DECIMAL(10,7) NOT NULL,
    longitude DECIMAL(10,7) NOT NULL,
    phone VARCHAR(255),
    source_url VARCHAR(500),
    source_name VARCHAR(255),
    source_note TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- 5. DU LIEU CO SO MOI
-- ------------------------------------------------------------

INSERT INTO tmp_more_services
(
    category_slug,
    name,
    slug,
    summary,
    address,
    latitude,
    longitude,
    phone,
    source_url,
    source_name,
    source_note
)
VALUES

(
    'van-chuyen',
    'Viettel Post Trà Vinh',
    'viettel-post-tra-vinh-bo-sung',
    'Điểm giao dịch bưu chính và vận chuyển hàng hóa tại đường Nguyễn Đáng.',
    '156 Nguyễn Đáng, khu vực Nguyệt Hóa, Vĩnh Long',
    9.9247800,
    106.3368400,
    '+84 382 743 333',
    'https://www.google.com/maps/search/?api=1&query=Viettel+Post+156+Nguyen+Dang+Tra+Vinh',
    'Google Maps',
    'Địa chỉ và tọa độ tham khảo từ danh bạ Viettel Post Trà Vinh. Địa chỉ hành chính được chuẩn hóa theo khu vực hiện nay.'
);

-- ------------------------------------------------------------
-- 6. THEM CO SO VAO LOCAL_SERVICES
-- ------------------------------------------------------------

START TRANSACTION;


INSERT INTO local_services
(
    category_id,
    area_id,
    created_by,
    name,
    slug,
    summary,
    address,
    latitude,
    longitude,
    status,
    published_at
)
SELECT
    c.id,
    a.id,
    @created_by,
    t.name,
    t.slug,
    t.summary,
    t.address,
    t.latitude,
    t.longitude,
    'DRAFT',
    NULL
FROM tmp_more_services t
INNER JOIN service_categories c
    ON c.slug COLLATE utf8mb4_unicode_ci
     = t.category_slug COLLATE utf8mb4_unicode_ci
INNER JOIN areas a
    ON a.area_name COLLATE utf8mb4_unicode_ci
     = _utf8mb4'Trà Vinh' COLLATE utf8mb4_unicode_ci
   AND a.parent_id IS NULL
WHERE @created_by IS NOT NULL
  AND c.status = 'ACTIVE'
ON DUPLICATE KEY UPDATE
    category_id = VALUES(category_id),
    area_id = VALUES(area_id),
    name = VALUES(name),
    summary = VALUES(summary),
    address = VALUES(address),
    latitude = VALUES(latitude),
    longitude = VALUES(longitude);

)
SELECT
    c.id,
    a.id,
    @created_by,
    t.name,
    t.slug,
    t.summary,
    t.address,
    t.latitude,
    t.longitude,
    'DRAFT',
    NULL
FROM tmp_more_services t
INNER JOIN service_categories c
    ON c.slug = t.category_slug
INNER JOIN areas a
    ON a.area_name = 'Trà Vinh'
   AND a.parent_id IS NULL
WHERE @created_by IS NOT NULL
  AND c.status = 'ACTIVE'
ON DUPLICATE KEY UPDATE
    category_id = VALUES(category_id),
    area_id = VALUES(area_id),
    name = VALUES(name),
    summary = VALUES(summary),
    address = VALUES(address),
    latitude = VALUES(latitude),
    longitude = VALUES(longitude);

-- ------------------------------------------------------------
-- 7. CAP NHAT THONG TIN LIEN HE
-- ------------------------------------------------------------

DELETE sc
FROM service_contacts sc
INNER JOIN local_services s
    ON s.id = sc.service_id
INNER JOIN tmp_more_services t
    ON t.slug = s.slug;

INSERT INTO service_contacts
(
    service_id,
    contact_type,
    contact_value,
    label,
    is_primary,
    sort_order
)
SELECT
    s.id,
    'PHONE',
    t.phone,
    'Số điện thoại',
    1,
    1
FROM tmp_more_services t
INNER JOIN local_services s
    ON s.slug = t.slug
WHERE t.phone IS NOT NULL;

-- ------------------------------------------------------------
-- 8. CAP NHAT NGUON THAM KHAO
-- ------------------------------------------------------------

DELETE ss
FROM service_sources ss
INNER JOIN local_services s
    ON s.id = ss.service_id
INNER JOIN tmp_more_services t
    ON t.slug = s.slug;

INSERT INTO service_sources
(
    service_id,
    source_type,
    source_url,
    source_name,
    checked_at,
    note
)
SELECT
    s.id,
    'ONLINE_DIRECTORY',
    t.source_url,
    t.source_name,
    CURRENT_TIMESTAMP,
    t.source_note
FROM tmp_more_services t
INNER JOIN local_services s
    ON s.slug = t.slug;

COMMIT;

-- ------------------------------------------------------------
-- 9. KIEM TRA DU LIEU SAU KHI THEM
-- ------------------------------------------------------------

SELECT
    s.id,
    s.name,
    c.name AS danh_muc,
    a.area_name AS khu_vuc,
    s.address,
    s.latitude,
    s.longitude,
    s.status
FROM local_services s
INNER JOIN service_categories c
    ON c.id = s.category_id
LEFT JOIN areas a
    ON a.id = s.area_id
WHERE s.slug IN (
    'mb-tra-vinh-bo-sung',
    'viettel-post-tra-vinh-bo-sung',
    'bkc-tra-vinh-bo-sung'
)
ORDER BY s.id;

DROP TEMPORARY TABLE IF EXISTS tmp_more_services;

-- ============================================================
-- KET THUC
-- ============================================================
