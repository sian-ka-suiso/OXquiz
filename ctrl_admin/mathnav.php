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
// 変数取得
//**************************************************
    $mathnav_insert = isset($_POST['mathnav_insert']) ? $_POST['mathnav_insert'] : "";
    // 検索・並び替えの条件（GETで受け取る）
    $search_link_url = isset($_GET['search_link_url']) ? trim($_GET['search_link_url']) : ""; 
    $arrErr = array();
//**************************************************
// 挿入処理
//**************************************************
if ($mathnav_insert && !empty($_SESSION['admin_is_admin'])) {

    $insert_check = insertMathnavTransation(
        $_SESSION['question_id'],
        $_SESSION['link_name'],
        $_SESSION['link_url']
    );

    if ($insert_check) {

        unset(
            $_SESSION['question_id'],
            $_SESSION['mathnav_id'],
            $_SESSION['link_name'],
            $_SESSION['link_url'],
            $_SESSION['is_new_link']
        );

        header("Location:../ctrl_admin/mathnav.php");
        exit();

    } else {
        exit("登録処理に失敗しました");
    }
}
//**************************************************
// データ取得
//**************************************************
    // チャプターテーブルの情報を取得
    $mathnav_data = getMathnavList($search_link_url);
    // 権限を取得
    $is_admin   = isset($_SESSION['admin_is_admin']) ? $_SESSION['admin_is_admin'] : 0;
    $is_teacher = isset($_SESSION['admin_is_teacher']) ? $_SESSION['admin_is_teacher'] : 0;
//**************************************************
// HTMLを出力
//**************************************************
    require_once('../view_admin/mathnav.php');
?>