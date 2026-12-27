SET NAMES utf8mb4;
-- Remove legacy illustrative service images and their disclosure text.
USE local_service_map;

DELETE FROM hinh_anh_dich_vu
WHERE file_path LIKE '%/demo-categories/%'
   OR caption = 'Ảnh minh họa theo danh mục - dữ liệu thử nghiệm';

UPDATE co_so_dich_vu
SET description = REPLACE(
    description,
    ' Ảnh đang hiển thị là minh họa theo nhóm, không phải ảnh cơ sở.',
    ''
)
WHERE description LIKE '%Ảnh đang hiển thị là minh họa theo nhóm%';
