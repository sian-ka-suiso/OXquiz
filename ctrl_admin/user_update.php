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
        header("location: user.php"); // ユーザー一覧に戻す
        exit();
    }
//**************************************************
// 変数取得
//**************************************************
    $id = isset($_POST['id']) ? $_POST['id'] : "";
    $email = isset($_POST['email']) ? $_POST['email'] : "";
    $user_name = isset($_POST['user_name']) ? $_POST['user_name'] : "";
    $is_admin = isset($_POST['is_admin']) ? $_POST['is_admin'] : "";
    $is_teacher = isset($_POST['is_teacher']) ? $_POST['is_teacher'] : "";
    $class_id = isset($_POST['class_id']) ? $_POST['class_id'] : "";
    $step = isset($_POST['step']) ? $_POST['step'] : "";

    // クラスの選択肢（0 は所属なし）
    $classOptions = ['0' => '所属なし'];
    foreach (getClasses() as $class) {
        $classOptions[(string)$class['id']] = $class['id'] . '：' . $class['class_name'];
    }
    // 古いデータの NULL（空）は所属なしとして扱う
    if ($class_id === "") { $class_id = "0"; }
    // 変更前の表示用クラス名（存在しないクラスIDの場合はIDのみ表示）
    $class_label = isset($classOptions[(string)$class_id]) ? $classOptions[(string)$class_id] : (string)$class_id;
//**************************************************
// 更新処理
//**************************************************
    if($step == 2){
        // 選択肢にないクラスIDでは更新しない
        if (!is_string($class_id) || !isset($classOptions[$class_id])) {
            header('Location: user.php');
            exit();
        }
        $update_check = updateUser($id, $is_admin, $is_teacher, (int)$class_id);
        if($update_check){
            $step = "3";
        }
    }
//**************************************************
// HTMLを出力
//**************************************************
    if($step == 1){
        require_once('../view_admin/user_update.php');
    }elseif($step == "3"){
        header('Location: user.php');
    }else{
        header('Location: user.php');
    }
    
?>