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
        header("location: mathnav.php"); // チャプター一覧に戻す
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

    $arrErr = array();
    $step = isset($_POST['step']) ? $_POST['step'] : "";
    $mathnav_insert = isset($_POST['mathnav_insert']) ? $_POST['mathnav_insert'] : "";
    // 検索・並び替えの条件（GETで受け取る）
    $search_id = isset($_GET['search_id']) ? trim($_GET['search_id']) : "";
    $search_link_name = isset($_GET['search_link_name']) ? trim($_GET['search_link_name']) : "";
    $search_link_url = isset($_GET['search_link_url']) ? trim($_GET['search_link_url']) : "";
    $sort              = isset($_GET['sort']) ? $_GET['sort'] : "question_asc";    
    $arrErr = array();

    // プルダウンの選択肢（キーはgetChapters()に渡す値）
    $sortOptions = [
        'question_asc'  => 'クエスチョンID順（昇順）',
        'question_desc' => 'クエスチョンID順（降順）',
        'id_asc'     => 'ID順（昇順）',
        'id_desc'    => 'ID順（降順）',
    ];
//**************************************************
// データ取得
//**************************************************
    // チャプターテーブルの情報を取得
    $mathnav_data = getMathnavList($search_id, $search_link_name, $search_link_url, $sort);
    // 権限を取得
    $is_admin   = isset($_SESSION['admin_is_admin']) ? $_SESSION['admin_is_admin'] : 0;
    $is_teacher = isset($_SESSION['admin_is_teacher']) ? $_SESSION['admin_is_teacher'] : 0;
//**************************************************
// STEP1（入力）
//**************************************************
if ($step == 1) {
    if ($question_id == "") {
        $arrErr['question_id'] = "クエスチョンIDを入力してください";
    } elseif (!checkMathnavQue($question_id)) {
        // checkMathnavQue()は、問題テーブルに指定のIDが存在するときに true を返す
        $arrErr['question_id'] = "このクエスチョンIDは存在しません";
    }

    if ($mathnav_id !== "") {
        if ($link_name !== "" || $link_url !== "") {
            $arrErr['mathnav_id'] = "MathNavi IDとURL名・URLは同時に入力できません";
        } elseif (!checkMathnavId($mathnav_id)) {
            $arrErr['mathnav_id'] = "このMathNavi IDは存在しません";
        }
    }

    if ($order_number === "") {
        $arrErr['order_number'] = "表示順を入力してください";
    } elseif (!isset($arrErr['question_id'])) {
        if (existsQuestionMathnavOrder($question_id, $order_number)) {
            $arrErr['order_number'] = "この問題には、同じ表示順がすでに登録されています";
        }
    }

    $is_new_link = ($mathnav_id === "");

    if ($is_new_link) {
        if ($link_name === "") {
            $arrErr['link_name'] = "新しいリンクのURL名を入力してください";
        }

        if ($link_url === "") {
            $arrErr['link_url'] = "新しいリンクのURLを入力してください";
        }
    } else {
        if ($link_name !== "") {
            $arrErr['link_name'] = "既存リンクを使う場合は、URL名を空欄にしてください";
        }

        if ($link_url !== "") {
            $arrErr['link_url'] = "既存リンクを使う場合は、URLを空欄にしてください";
        }
    }

    // エラーがなければセッションにデータを保存し、ステップ2へ
    if (empty($arrErr)) {
        $_SESSION['id'] = $id;
        $_SESSION['question_id'] = $question_id;
        $_SESSION['mathnav_id'] = $mathnav_id;
        $_SESSION['order_number'] = $order_number;
        $_SESSION['link_name'] = $link_name;
        $_SESSION['link_url'] = $link_url;

        $_SESSION['is_new_link'] = $is_new_link;
        header("Location: mathnav_insert_confirm.php");
        exit();
    }
}
//**************************************************
// HTMLを出力
//**************************************************
    require_once('../view_admin/mathnav_insert.php');
?>