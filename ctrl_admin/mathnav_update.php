<?php
//**************************************************
// 初期処理
//**************************************************
    session_start();

    require_once('../model/dbconnect.php');

    require_once('../model/dbfunction_admin.php');
//**************************************************
// ログインチェック
//**************************************************
    if(!isset($_SESSION['admin_is_login']) || $_SESSION['admin_is_login'] !== true){
        header("location: adm_login.php"); // 管理者ログイン画面に戻す
        exit();
    }
//**************************************************
// 権限チェック（管理者のみ）
//**************************************************
    if(empty($_SESSION['admin_is_admin'])){
        header("location: explanation.php"); // チャプター一覧に戻す
        exit();
    }
//**************************************************
// 変数取得
//**************************************************
    $id = isset($_POST['id']) ? $_POST['id'] : "";
    $question_id = isset($_POST['question_id']) ? $_POST['question_id'] : "";
    $mathnav_id = isset($_POST['mathnav_id']) ? $_POST['mathnav_id'] : "";
    $order_number = isset($_POST['order_number']) ? $_POST['order_number'] : "";
    $link_name = isset($_POST['link_name']) ? $_POST['link_name'] : "";
    $link_url = isset($_POST['link_url']) ? $_POST['link_url'] : "";

    $step = isset($_POST['step']) ? $_POST['step'] : "";
//**************************************************
// 更新処理
//**************************************************
    if($step == 2){
        $update_check = updateMathnav($id,$link_name, $link_url);
        if($update_check){
            $step = "3";
        }
    }
//**************************************************
// HTMLを出力
//**************************************************
    if($step == 1){
        require_once('../view_admin/mathnav_update.php');
    }elseif($step == "3"){
        header('Location: mathnav.php');
    }else{
        header('Location: mathnav.php');
    }
    
?>