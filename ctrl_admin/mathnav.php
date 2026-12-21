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

    $pdo = db_connect();

    try {
        $pdo->beginTransaction();

        if ($_SESSION['is_new_link']) {
            $mathnav_id = insertMathnav(
                $pdo,
                $_SESSION['link_name'],
                $_SESSION['link_url']
            );

            if ($mathnav_id === false) {
                throw new RuntimeException("MathNaviの登録に失敗しました");
            }
        } else {
            $mathnav_id = $_SESSION['mathnav_id'];
        }

        $insert_check = insertQuestionMathnav(
            $pdo,
            $_SESSION['question_id'],
            $mathnav_id,
            $_SESSION['order_number']
        );

        if (!$insert_check) {
            throw new RuntimeException("紐づけ情報の登録に失敗しました");
        }

        $pdo->commit();

        unset(
            $_SESSION['question_id'],
            $_SESSION['mathnav_id'],
            $_SESSION['order_number'],
            $_SESSION['link_name'],
            $_SESSION['link_url'],
            $_SESSION['is_new_link']
        );

        header("Location:../ctrl_admin/mathnav.php");
        exit();

    } catch (Throwable $Exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log($Exception->getMessage());
        exit("登録処理に失敗しました" . $Exception->getMessage());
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