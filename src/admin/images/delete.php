<?php
require_once __DIR__.'/../../includes/auth.php';if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}verify_csrf();$id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT)?:0;
$q=db()->prepare('SELECT file_path FROM hinh_anh_dich_vu WHERE id=:id');$q->execute([':id'=>$id]);$image=$q->fetch();
if($image){db()->prepare('DELETE FROM hinh_anh_dich_vu WHERE id=:id')->execute([':id'=>$id]);$file=__DIR__.'/../../'.$image['file_path'];if(is_file($file))unlink($file);$_SESSION['flash']=['type'=>'success','message'=>'Đã xóa hình ảnh.'];}else $_SESSION['flash']=['type'=>'warning','message'=>'Không tìm thấy hình ảnh.'];
header('Location: index.php');exit;