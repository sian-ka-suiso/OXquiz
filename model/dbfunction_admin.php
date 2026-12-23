<?php
require_once __DIR__ . '/dbfunction.php';

####################################################################################
// 管理画面（ctrl_admin配下）専用の関数
####################################################################################

####################################################################################
### 認証
####################################################################################
//**************************************************
// 管理画面ログインチェック（管理者・教員共通）
// 成功時は id と権限フラグ（is_admin / is_teacher）を返す
//**************************************************
function staffLoginCheck($email = "", $login_pass = ""){
    $pdo = db_connect();

    try {
        $sSql = "SELECT id, login_pass, is_admin, is_teacher FROM user_table WHERE email = :email AND (is_admin = 1 OR is_teacher = 1)";
        $stmh = $pdo->prepare($sSql);
        $stmh->bindValue(':email', $email, PDO::PARAM_STR);
        $stmh->execute();
        $user = $stmh->fetch(PDO::FETCH_ASSOC);

        if ($user !== false) {
            $staff = [
                'id'         => $user['id'],
                'is_admin'   => (int)$user['is_admin'],
                'is_teacher' => (int)$user['is_teacher'],
            ];

            if (password_verify($login_pass, $user['login_pass'])) {
                return $staff;
            }

            // 移行期間中の平文パスワードとの一致も許可し、一致した場合はハッシュ化して保存し直す
            if ($login_pass === $user['login_pass']) {
                $newHash = password_hash($login_pass, PASSWORD_DEFAULT);
                $updateSql = "UPDATE user_table SET login_pass = :new_pass WHERE id = :id";
                $updateStmh = $pdo->prepare($updateSql);
                $updateStmh->bindValue(':new_pass', $newHash, PDO::PARAM_STR);
                $updateStmh->bindValue(':id', $user['id'], PDO::PARAM_INT);
                $updateStmh->execute();
                return $staff;
            }
        }
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
    }

    return false; // ユーザーがいない、権限がない、またはパスワード不一致
}

####################################################################################
### 権限表示
####################################################################################
//**************************************************
// 権限フラグから表示用のロール（ラベルとバッジのクラス）を作る
// $user には is_admin / is_teacher が含まれていること
//**************************************************
function getRoleLabels(array $user): array {
    $roles = [];
    if ($user['is_admin'] == 1) { $roles[] = ['label' => '管理者', 'class' => 'badge-admin']; }
    if ($user['is_teacher'] == 1) { $roles[] = ['label' => '教員', 'class' => 'badge-teacher']; }
    if (empty($roles)) { $roles[] = ['label' => '一般', 'class' => 'badge-user']; }
    return $roles;
}

####################################################################################
### ユーザー管理
####################################################################################
//**************************************************
// 全ユーザーの情報取得（検索・並び替え対応）
// $search_id : ID検索（空なら条件なし）
// $role      : ロール検索 'admin' / 'teacher' / 'general'（空なら条件なし）
// $sort      : 並び順 'id_asc' / 'id_desc'
// $class_id  : クラスID検索（空なら条件なし／'none' なら所属なし）
// $email     : メールアドレスの部分一致検索（空なら条件なし）
// $class_id  : クラスID検索（空なら条件なし／'none' なら所属なし）
// $email     : メールアドレスの部分一致検索（空なら条件なし）
//**************************************************
function getUsers($search_id = "", $role = "", $sort = "id_asc", $class_id = "", $email = ""){
function getUsers($search_id = "", $role = "", $sort = "id_asc", $class_id = "", $email = ""){
    $pdo = db_connect();
    try {
        $where = [];
        $params = [];

        if ($search_id !== "") {
            $where[] = "id = :id";
            $params[':id'] = [(int)$search_id, PDO::PARAM_INT];
        }

        if ($class_id === "none") {
            // 所属なしは 0 で登録されるが、古いデータの NULL も対象にする
            $where[] = "(class_id = 0 OR class_id IS NULL)";
        } elseif ($class_id !== "") {
            $where[] = "class_id = :class_id";
            $params[':class_id'] = [(int)$class_id, PDO::PARAM_INT];
        }

        if ($email !== "") {
            // LIKE の特殊文字（% _ \）は文字そのものとして扱う
            $where[] = "email LIKE :email";
            $params[':email'] = ['%' . addcslashes($email, '%_\\') . '%', PDO::PARAM_STR];
            $params[':id'] = [(int)$search_id, PDO::PARAM_INT];
        }

        if ($class_id === "none") {
            // 所属なしは 0 で登録されるが、古いデータの NULL も対象にする
            $where[] = "(class_id = 0 OR class_id IS NULL)";
        } elseif ($class_id !== "") {
            $where[] = "class_id = :class_id";
            $params[':class_id'] = [(int)$class_id, PDO::PARAM_INT];
        }

        if ($email !== "") {
            // LIKE の特殊文字（% _ \）は文字そのものとして扱う
            $where[] = "email LIKE :email";
            $params[':email'] = ['%' . addcslashes($email, '%_\\') . '%', PDO::PARAM_STR];
        }

        if ($role === "admin") {
            $where[] = "is_admin = 1";
        } elseif ($role === "teacher") {
            $where[] = "is_teacher = 1";
        } elseif ($role === "general") {
            $where[] = "is_admin = 0 AND is_teacher = 0";
        }

        // ORDER BY にはプレースホルダーが使えないため、決められた候補からのみ選ぶ
        // （候補にない値が来た場合はID昇順にする）
        $sortList = [
            'id_asc'          => 'id ASC',
            'id_desc'         => 'id DESC',
        ];
        $orderBy = isset($sortList[$sort]) ? $sortList[$sort] : $sortList['id_asc'];

        $sSql = "SELECT id, email, login_pass, user_name, created_at, update_at, is_admin, is_teacher, class_id FROM user_table";
        if (!empty($where)) {
            $sSql .= " WHERE " . implode(" AND ", $where);
        }
        $sSql .= " ORDER BY " . $orderBy;

        $stmh = $pdo->prepare($sSql);
        foreach ($params as $key => [$value, $type]) {
            $stmh->bindValue($key, $value, $type);
        foreach ($params as $key => [$value, $type]) {
            $stmh->bindValue($key, $value, $type);
        }
        $stmh->execute();
        return $stmh->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $Exception) {
        error_log("PDO Error in " . __FUNCTION__ . ": " . $Exception->getMessage());
        return [];
    }
}
//**************************************************
// ユーザー更新（管理ページ用）
// $class_id : 所属クラスID（所属なしは 0）
// $class_id : 所属クラスID（所属なしは 0）
//**************************************************
function updateUser(int $id, int $is_admin, int $is_teacher, int $class_id) {
function updateUser(int $id, int $is_admin, int $is_teacher, int $class_id) {
    $pdo = db_connect();
    try {
        $sql = "UPDATE user_table SET is_admin = :is_admin, is_teacher = :is_teacher, class_id = :class_id WHERE id = :id";
        $sql = "UPDATE user_table SET is_admin = :is_admin, is_teacher = :is_teacher, class_id = :class_id WHERE id = :id";
        $stmh = $pdo->prepare($sql);
        $stmh->bindValue(':id', $id, PDO::PARAM_STR);
        $stmh->bindValue(':is_admin', $is_admin, PDO::PARAM_STR);
        $stmh->bindValue(':is_teacher', $is_teacher, PDO::PARAM_STR);
        $stmh->bindValue(':class_id', $class_id, PDO::PARAM_INT);
        $stmh->bindValue(':class_id', $class_id, PDO::PARAM_INT);
        $stmh->execute();
        return true;
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return false;
    }
}
//**************************************************
// ユーザー削除（管理ページ用）
//**************************************************
function deleteUser(int $id){
    $pdo = db_connect();
    try {
        $sql = "DELETE FROM user_table WHERE id = :id";
        $stmh = $pdo->prepare($sql);
        $stmh->bindValue(':id', $id,  PDO::PARAM_INT);
        $stmh->execute();
        return true;
    } catch (PDOException $Exception) {
        error_log("PDO Error in " . __FUNCTION__ . ": " . $Exception->getMessage());
        return false;
    }
}

####################################################################################
### チャプター管理
####################################################################################
//**************************************************
// チャプター名重複確認
//**************************************************
function checkChapterName($name) {
    $pdo = db_connect();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM chapter_table WHERE name = :name");
    $stmt->bindValue(':name', $name, PDO::PARAM_STR);
    $stmt->execute();
    $count = $stmt->fetchColumn();
    return $count > 0; // true = 存在する
}
//**************************************************
// フォルダーー名重複確認
//**************************************************
function checkFolder($folder_name) {
    $pdo = db_connect();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM chapter_table WHERE folder_name = :folder_name");
    $stmt->bindValue(':folder_name', $folder_name, PDO::PARAM_STR);
    $stmt->execute();
    $count = $stmt->fetchColumn();
    return $count > 0; // true = 存在する
}
//**************************************************
// オーダー番号重複確認
//**************************************************
function checkOrder($order_number) {
    $pdo = db_connect();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM chapter_table WHERE order_number = :order_number");
    $stmt->bindValue(':order_number', $order_number, PDO::PARAM_STR);
    $stmt->execute();
    $count = $stmt->fetchColumn();
    return $count > 0; // true = 存在する
}
//**************************************************
// チャプター追加
//**************************************************
function insertChapter($name, $folder_name, $order_number, $is_published) {
    $pdo = db_connect();
    try {
        $sql = "INSERT INTO chapter_table (name, folder_name, order_number, is_published) VALUES (:name, :folder_name, :order_number, :is_published)";
        $stmh = $pdo->prepare($sql);
        $stmh->bindValue(':name',  $name,  PDO::PARAM_STR);
        $stmh->bindValue(':folder_name',  $folder_name,  PDO::PARAM_STR);
        $stmh->bindValue(':order_number',  $order_number,  PDO::PARAM_STR);
        $stmh->bindValue(':is_published',  $is_published,  PDO::PARAM_STR);
        $stmh->execute();
        return true;
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return false;
    }
}
//**************************************************
// チャプターテーブルの全情報を取り出す
//**************************************************
function getChapterAll(){
    $pdo = db_connect();
    try {
        $sSql = "SELECT * FROM chapter_table";
        $stmh = $pdo->prepare($sSql);
        $stmh->execute();
        return $stmh->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return [];
    }
}
//**************************************************
// チャプター一覧取得（検索・並び替え付き、管理ページ用）
//**************************************************
function getChapters($search_id = "", $sort = "order_asc"){
    $pdo = db_connect();
    try {
        $where = [];
        $params = [];

        if ($search_id !== "") {
            $where[] = "id = :id";
            $params[':id'] = (int)$search_id;
        }

        // ORDER BY にはプレースホルダーが使えないため、決められた候補からのみ選ぶ
        // （候補にない値が来た場合は表示順の昇順にする）
        $sortList = [
            'order_asc'  => 'order_number ASC, id ASC',
            'order_desc' => 'order_number DESC, id DESC',
            'id_asc'     => 'id ASC',
            'id_desc'    => 'id DESC',
        ];
        $orderBy = isset($sortList[$sort]) ? $sortList[$sort] : $sortList['order_asc'];

        $sSql = "SELECT * FROM chapter_table";
        if (!empty($where)) {
            $sSql .= " WHERE " . implode(" AND ", $where);
        }
        $sSql .= " ORDER BY " . $orderBy;

        $stmh = $pdo->prepare($sSql);
        foreach ($params as $key => $value) {
            $stmh->bindValue($key, $value, PDO::PARAM_INT);
        }
        $stmh->execute();
        return $stmh->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return [];
    }
}
//**************************************************
// チャプター更新（管理ページ用）
//**************************************************
function updateChapter($id, $name, $folder_name, $order_number, $is_published) {
    $pdo = db_connect();
    try {
        $sql = "UPDATE chapter_table SET name = :name, folder_name = :folder_name, order_number = :order_number, is_published = :is_published WHERE id = :id";
        $stmh = $pdo->prepare($sql);
        $stmh->bindValue(':id', $id, PDO::PARAM_STR);
        $stmh->bindValue(':name', $name, PDO::PARAM_STR);
        $stmh->bindValue(':folder_name', $folder_name, PDO::PARAM_STR);
        $stmh->bindValue(':order_number', $order_number, PDO::PARAM_STR);
        $stmh->bindValue(':is_published', $is_published, PDO::PARAM_STR);
        $stmh->execute();
        return true;
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return false;
    }
}
//**************************************************
// チャプター削除（管理ページ用）
//**************************************************
function deleteChapter($id){
    $pdo = db_connect();
    try {
        $sql = "DELETE FROM chapter_table WHERE id = :id";
        $stmh = $pdo->prepare($sql);
        $stmh->bindValue(':id', $id,  PDO::PARAM_INT);
        $stmh->execute();
        return true;
    } catch (PDOException $Exception) {
        error_log("PDO Error in " . __FUNCTION__ . ": " . $Exception->getMessage());
        return false;
    }
}
####################################################################################
### セクション管理
####################################################################################
//**************************************************
// チャプターID重複確認
//**************************************************
function checkSectionChap($chapter_id) {
    $pdo = db_connect();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM chapter_table WHERE id = :chapter_id");
    $stmt->bindValue(':chapter_id', $chapter_id, PDO::PARAM_STR);
    $stmt->execute();
    $count = $stmt->fetchColumn();
    return $count > 0; // true = 存在する
}
//**************************************************
// チャプター名重複確認
//**************************************************
function checkSectionName($name) {
    $pdo = db_connect();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM section_table WHERE name = :name");
    $stmt->bindValue(':name', $name, PDO::PARAM_STR);
    $stmt->execute();
    $count = $stmt->fetchColumn();
    return $count > 0; // true = 存在する
}
//**************************************************
// フォルダーー名重複確認
//**************************************************
function checkSectionFolder($folder_name) {
    $pdo = db_connect();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM section_table WHERE folder_name = :folder_name");
    $stmt->bindValue(':folder_name', $folder_name, PDO::PARAM_STR);
    $stmt->execute();
    $count = $stmt->fetchColumn();
    return $count > 0; // true = 存在する
}
//**************************************************
// オーダー番号重複確認
//**************************************************
function checkSectionOrder($order_number, $chapter_id) {
    $pdo = db_connect();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM section_table WHERE order_number = :order_number AND chapter_id = :chapter_id");
    $stmt->bindValue(':order_number', $order_number, PDO::PARAM_STR);
    $stmt->bindValue(':chapter_id', $chapter_id, PDO::PARAM_STR);
    $stmt->execute();
    $count = $stmt->fetchColumn();
    return $count > 0; // true = 存在する
}
//**************************************************
// セクション追加
//**************************************************
function insertSection($chapter_id, $name, $folder_name, $order_number, $is_published) {
    $pdo = db_connect();
    try {
        $sql = "INSERT INTO section_table (chapter_id, name, folder_name, order_number, is_published) VALUES (:chapter_id, :name, :folder_name, :order_number, :is_published)";
        $stmh = $pdo->prepare($sql);
        $stmh->bindValue(':chapter_id', $chapter_id, PDO::PARAM_STR);
        $stmh->bindValue(':name',  $name,  PDO::PARAM_STR);
        $stmh->bindValue(':folder_name',  $folder_name,  PDO::PARAM_STR);
        $stmh->bindValue(':order_number',  $order_number,  PDO::PARAM_STR);
        $stmh->bindValue(':is_published',  $is_published,  PDO::PARAM_STR);
        $stmh->execute();
        return true;
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return false;
    }
}
//**************************************************
// セクションテーブルの全情報を取り出す
//**************************************************
function getSectionAll(){
    $pdo = db_connect();
    try {
        $sSql = "SELECT * FROM section_table";
        $stmh = $pdo->prepare($sSql);
        $stmh->execute();
        return $stmh->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return [];
    }
}
//**************************************************
// セクション一覧取得（検索・並び替え付き、管理ページ用）
//**************************************************
function getSections($search_id = "", $search_chapter_id = "", $sort = "chapter_asc"){
    $pdo = db_connect();
    try {
        $where = [];
        $params = [];

        if ($search_id !== "") {
            $where[] = "id = :id";
            $params[':id'] = (int)$search_id;
        }
        if ($search_chapter_id !== "") {
            $where[] = "chapter_id = :chapter_id";
            $params[':chapter_id'] = (int)$search_chapter_id;
        }

        // ORDER BY にはプレースホルダーが使えないため、決められた候補からのみ選ぶ
        // （候補にない値が来た場合はチャプターIDの昇順にする）
        // チャプターID順では、同じチャプター内を表示順で並べる
        $sortList = [
            'chapter_asc'  => 'chapter_id ASC, order_number ASC, id ASC',
            'chapter_desc' => 'chapter_id DESC, order_number ASC, id ASC',
            'id_asc'       => 'id ASC',
            'id_desc'      => 'id DESC',
        ];
        $orderBy = isset($sortList[$sort]) ? $sortList[$sort] : $sortList['chapter_asc'];

        $sSql = "SELECT * FROM section_table";
        if (!empty($where)) {
            $sSql .= " WHERE " . implode(" AND ", $where);
        }
        $sSql .= " ORDER BY " . $orderBy;

        $stmh = $pdo->prepare($sSql);
        foreach ($params as $key => $value) {
            $stmh->bindValue($key, $value, PDO::PARAM_INT);
        }
        $stmh->execute();
        return $stmh->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return [];
    }
}
//**************************************************
// セクション更新（管理ページ用）
//**************************************************
function updateSection($id, $chapter_id, $name, $folder_name, $order_number, $is_published) {
    $pdo = db_connect();
    try {
        $sql = "UPDATE section_table SET chapter_id = :chapter_id, name = :name, folder_name = :folder_name, order_number = :order_number, is_published = :is_published WHERE id = :id";
        $stmh = $pdo->prepare($sql);
        $stmh->bindValue(':id', $id, PDO::PARAM_STR);
        $stmh->bindValue(':chapter_id', $chapter_id, PDO::PARAM_STR);
        $stmh->bindValue(':name', $name, PDO::PARAM_STR);
        $stmh->bindValue(':folder_name', $folder_name, PDO::PARAM_STR);
        $stmh->bindValue(':order_number', $order_number, PDO::PARAM_STR);
        $stmh->bindValue(':is_published', $is_published, PDO::PARAM_STR);
        $stmh->execute();
        return true;
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return false;
    }
}
//**************************************************
// セクションの数理カテゴリー更新（管理ページ用）
//**************************************************
// 一度すべて削除してから、チェックされたものを登録し直す
function updateSectionCategories($section_id, array $categories) {
    $pdo = db_connect();
    try {
        $pdo->beginTransaction();

        $stmh = $pdo->prepare("DELETE FROM section_category WHERE section_id = :section_id");
        $stmh->bindValue(':section_id', $section_id, PDO::PARAM_INT);
        $stmh->execute();

        $stmh = $pdo->prepare("INSERT INTO section_category (section_id, suuri) VALUES (:section_id, :suuri)");
        foreach ($categories as $suuri) {
            $stmh->bindValue(':section_id', $section_id, PDO::PARAM_INT);
            $stmh->bindValue(':suuri', $suuri, PDO::PARAM_STR);
            $stmh->execute();
        }

        $pdo->commit();
        return true;
    } catch (PDOException $Exception) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        dbError(__FUNCTION__, $Exception);
        return false;
    }
}
//**************************************************
// セクション削除（管理ページ用）
//**************************************************
// 数理カテゴリーも一緒に削除する
function deleteSection($id){
    $pdo = db_connect();
    try {
        $pdo->beginTransaction();

        $stmh = $pdo->prepare("DELETE FROM section_category WHERE section_id = :id");
        $stmh->bindValue(':id', $id,  PDO::PARAM_INT);
        $stmh->execute();

        $sql = "DELETE FROM section_table WHERE id = :id";
        $stmh = $pdo->prepare($sql);
        $stmh->bindValue(':id', $id,  PDO::PARAM_INT);
        $stmh->execute();

        $pdo->commit();
        return true;
    } catch (PDOException $Exception) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log("PDO Error in " . __FUNCTION__ . ": " . $Exception->getMessage());
        return false;
    }
}
####################################################################################
### 問題管理
####################################################################################
//**************************************************
// セクションID重複確認
//**************************************************
function checkQuestionSec($section_id) {
    $pdo = db_connect();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM section_table WHERE id = :section_id");
    $stmt->bindValue(':section_id', $section_id, PDO::PARAM_STR);
    $stmt->execute();
    $count = $stmt->fetchColumn();
    return $count > 0; // true = 存在する
}
//**************************************************
// オーダー番号重複確認
//**************************************************
function checkQuestionOrder($order_number, $section_id) {
    $pdo = db_connect();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM question_table WHERE order_number = :order_number AND section_id = :section_id");
    $stmt->bindValue(':order_number', $order_number, PDO::PARAM_STR);
    $stmt->bindValue(':section_id', $section_id, PDO::PARAM_STR);
    $stmt->execute();
    $count = $stmt->fetchColumn();
    return $count > 0; // true = 存在する
}
//**************************************************
// 問題追加
//**************************************************
function insertQuestion($section_id, $order_number, $options, $correct_answer) {
    $pdo = db_connect();
    try {
        $sql = "INSERT INTO question_table (section_id, order_number, options, correct_answer) VALUES (:section_id, :order_number, :options, :correct_answer)";
        $stmh = $pdo->prepare($sql);
        $stmh->bindValue(':section_id', $section_id, PDO::PARAM_STR);
        $stmh->bindValue(':order_number',  $order_number,  PDO::PARAM_STR);
        $stmh->bindValue(':options',  $options,  PDO::PARAM_STR);
        $stmh->bindValue(':correct_answer',  $correct_answer,  PDO::PARAM_STR);
        $stmh->execute();
        return true;
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return false;
    }
}
//**************************************************
// 問題一覧取得（検索・並び替え付き、管理ページ用）
//**************************************************
function getQuestionList($search_id = "", $search_section_id = "", $sort = "section_asc"){
    $pdo = db_connect();
    try {
        $where = [];
        $params = [];

        if ($search_id !== "") {
            $where[] = "id = :id";
            $params[':id'] = (int)$search_id;
        }
        if ($search_section_id !== "") {
            $where[] = "section_id = :section_id";
            $params[':section_id'] = (int)$search_section_id;
        }

        // ORDER BY にはプレースホルダーが使えないため、決められた候補からのみ選ぶ
        // （候補にない値が来た場合はセクションIDの昇順にする）
        // セクションID順では、同じセクション内を表示順で並べる
        $sortList = [
            'section_asc'  => 'section_id ASC, order_number ASC, id ASC',
            'section_desc' => 'section_id DESC, order_number ASC, id ASC',
            'id_asc'       => 'id ASC',
            'id_desc'      => 'id DESC',
        ];
        $orderBy = isset($sortList[$sort]) ? $sortList[$sort] : $sortList['section_asc'];

        $sSql = "SELECT * FROM question_table";
        if (!empty($where)) {
            $sSql .= " WHERE " . implode(" AND ", $where);
        }
        $sSql .= " ORDER BY " . $orderBy;

        $stmh = $pdo->prepare($sSql);
        foreach ($params as $key => $value) {
            $stmh->bindValue($key, $value, PDO::PARAM_INT);
        }
        $stmh->execute();
        return $stmh->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return [];
    }
}
//**************************************************
// 問題更新（管理ページ用）
//**************************************************
function updateQuestion($id, $section_id, $order_number, $options, $correct_answer) {
    $pdo = db_connect();
    try {
        $sql = "UPDATE question_table SET section_id = :section_id, order_number = :order_number, options = :options, correct_answer = :correct_answer WHERE id = :id";
        $stmh = $pdo->prepare($sql);
        $stmh->bindValue(':id', $id, PDO::PARAM_STR);
        $stmh->bindValue(':section_id', $section_id, PDO::PARAM_STR);
        $stmh->bindValue(':order_number', $order_number, PDO::PARAM_STR);
        $stmh->bindValue(':options', $options, PDO::PARAM_STR);
        $stmh->bindValue(':correct_answer', $correct_answer, PDO::PARAM_STR);
        $stmh->execute();
        return true;
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return false;
    }
}
//**************************************************
// 問題削除（管理ページ用）
//**************************************************
function deleteQuestion($id){
    $pdo = db_connect();
    try {
        $sql = "DELETE FROM question_table WHERE id = :id";
        $stmh = $pdo->prepare($sql);
        $stmh->bindValue(':id', $id,  PDO::PARAM_INT);
        $stmh->execute();
        return true;
    } catch (PDOException $Exception) {
        error_log("PDO Error in " . __FUNCTION__ . ": " . $Exception->getMessage());
        return false;
    }
}
####################################################################################
### 解説管理
####################################################################################
//**************************************************
// 問題ID重複確認
//**************************************************
function checkExplanationQue($question_id) {
    $pdo = db_connect();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM question_table WHERE id = :question_id");
    $stmt->bindValue(':question_id', $question_id, PDO::PARAM_STR);
    $stmt->execute();
    $count = $stmt->fetchColumn();
    return $count > 0; // true = 存在する
}
//**************************************************
// 解説追加
//**************************************************
function insertExplanation($question_id) {
    $pdo = db_connect();
    try {
        $sql = "INSERT INTO explanation_table (question_id) VALUES (:question_id)";
        $stmh = $pdo->prepare($sql);
        $stmh->bindValue(':question_id', $question_id, PDO::PARAM_STR);
        $stmh->execute();
        return true;
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return false;
    }
}
//**************************************************
// 解説テーブルの全情報を取り出す
//**************************************************
//**************************************************
// チャプター一覧取得（検索・並び替え付き、管理ページ用）
//**************************************************
function getExplanationList($search_id = "", $search_question_id = "", $sort = "question_asc"){
    $pdo = db_connect();
    try {
        $where = [];
        $params = [];

        if ($search_id !== "") {
            $where[] = "id = :id";
            $params[':id'] = (int)$search_id;
        }
        if ($search_question_id !== "") {
            $where[] = "question_id = :question_id";
            $params[':question_id'] = (int)$search_question_id;
        }

        // ORDER BY にはプレースホルダーが使えないため、決められた候補からのみ選ぶ
        // （候補にない値が来た場合はセクションIDの昇順にする）
        // セクションID順では、同じセクション内を表示順で並べる
        $sortList = [
            'question_asc'  => 'question_id ASC, id ASC',
            'question_desc' => 'question_id DESC, id ASC',
            'id_asc'       => 'id ASC',
            'id_desc'      => 'id DESC',
        ];
        $orderBy = isset($sortList[$sort]) ? $sortList[$sort] : $sortList['question_asc'];

        $sSql = "SELECT * FROM explanation_table";
        if (!empty($where)) {
            $sSql .= " WHERE " . implode(" AND ", $where);
        }
        $sSql .= " ORDER BY " . $orderBy;

        $stmh = $pdo->prepare($sSql);
        foreach ($params as $key => $value) {
            $stmh->bindValue($key, $value, PDO::PARAM_INT);
        }
        $stmh->execute();
        return $stmh->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return [];
    }
}
//**************************************************
// 解説更新（管理ページ用）
//**************************************************
function updateExplanation($id, $question_id) {
    $pdo = db_connect();
    try {
        $sql = "UPDATE explanation_table SET question_id = :question_id WHERE id = :id";
        $stmh = $pdo->prepare($sql);
        $stmh->bindValue(':id', $id, PDO::PARAM_STR);
        $stmh->bindValue(':question_id', $question_id, PDO::PARAM_STR);
        $stmh->execute();
        return true;
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return false;
    }
}
//**************************************************
// 解説削除（管理ページ用）
//**************************************************
function deleteExplanation($id){
    $pdo = db_connect();
    try {
        $sql = "DELETE FROM explanation_table WHERE id = :id";
        $stmh = $pdo->prepare($sql);
        $stmh->bindValue(':id', $id,  PDO::PARAM_INT);
        $stmh->execute();
        return true;
    } catch (PDOException $Exception) {
        error_log("PDO Error in " . __FUNCTION__ . ": " . $Exception->getMessage());
        return false;
    }
}
####################################################################################
### マスナビ管理
####################################################################################
//**************************************************
// チャプター一覧取得（検索・並び替え付き、管理ページ用）
//**************************************************
function getMathnavList($search_link_url = "") {
    $pdo = db_connect();

    try {
        $sSql = "SELECT * FROM mathnav_table";

        if ($search_link_url !== "") {
            $sSql .= " WHERE link_url = :link_url";
        }

        $stmh = $pdo->prepare($sSql);

        if ($search_link_url !== "") {
            $stmh->bindValue(':link_url', $search_link_url, PDO::PARAM_STR);
        }

        $stmh->execute();
        return $stmh->fetchAll(PDO::FETCH_ASSOC);

    
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return [];
    }
}
//**************************************************
// クエスチョンID存在確認
//**************************************************
function checkMathnavQue($question_id) {
    $pdo = db_connect();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM question_table WHERE id = :question_id");
    $stmt->bindValue(':question_id', $question_id, PDO::PARAM_STR);
    $stmt->execute();
    $count = $stmt->fetchColumn();
    return $count > 0; // true = 存在する
}
//**************************************************
// MathNavi ID存在確認
//**************************************************
function checkMathnavId($mathnav_id) {
    $pdo = db_connect();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM mathnav_table WHERE id = :mathnav_id");
    $stmt->bindValue(':mathnav_id', $mathnav_id, PDO::PARAM_STR);
    $stmt->execute();
    $count = $stmt->fetchColumn();
    return $count > 0; // true = 存在する
}
//**************************************************
// 表示順重複確認
//**************************************************
function existsQuestionMathnavOrder($question_id, $order_number) {
    $pdo = db_connect();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM question_mathnav WHERE question_id = :question_id AND order_number = :order_number");
    $stmt->bindValue(':question_id', $question_id, PDO::PARAM_STR);
    $stmt->bindValue(':order_number', $order_number, PDO::PARAM_STR);
    $stmt->execute();
    $count = $stmt->fetchColumn();
    return $count > 0; // true = 重複している
}
//**************************************************
// MathNavi新規登録
//**************************************************
function insertMathnav($pdo, $link_name, $link_url) {
    try {
        // 最大ID＋1を取得
        $sql = "SELECT COALESCE(MAX(id), 0) + 1 FROM mathnav_table";
        $stmh = $pdo->prepare($sql);
        $stmh->execute();
        $new_id = $stmh->fetchColumn();

        // 新しいIDを指定して登録
        $sql = "INSERT INTO mathnav_table (id, link_name, link_url)
                VALUES (:id, :link_name, :link_url)";
        $stmh = $pdo->prepare($sql);
        $stmh->bindValue(':id', $new_id, PDO::PARAM_INT);
        $stmh->bindValue(':link_name', $link_name, PDO::PARAM_STR);
        $stmh->bindValue(':link_url', $link_url, PDO::PARAM_STR);
        $stmh->execute();

        return $new_id;

    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return false;
    }
}
//**************************************************
// QuestionとMathNaviの紐づけ登録
//**************************************************
function insertQuestionMathnav($pdo, $question_id, $mathnav_id) {
    try {
        // order_numberの最大値＋1を取得
        $sql = "SELECT COALESCE(MAX(order_number), 0) + 10
                FROM question_mathnav
                WHERE question_id = :question_id";

        $stmh = $pdo->prepare($sql);
        $stmh->bindValue(':question_id', $question_id, PDO::PARAM_INT);
        $stmh->execute();

        $order_number = $stmh->fetchColumn();

        // 紐づけ情報の登録
        $sql = "INSERT INTO question_mathnav
                (question_id, mathnav_id, order_number)
                VALUES (:question_id, :mathnav_id, :order_number)";

        $stmh = $pdo->prepare($sql);
        $stmh->bindValue(':question_id', $question_id, PDO::PARAM_INT);
        $stmh->bindValue(':mathnav_id', $mathnav_id, PDO::PARAM_INT);
        $stmh->bindValue(':order_number', $order_number, PDO::PARAM_INT);
        $stmh->execute();

        return true;

    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return false;
    }
}
//**************************************************
// トランザクション処理
//**************************************************
function insertMathnavTransaction($question_id, $link_name, $link_url) {
    $pdo = db_connect();

    try {
        $pdo->beginTransaction();

        // MathNaviを新規登録し、発行されたIDを取得
        $mathnav_id = insertMathnav($pdo, $link_name, $link_url);

        if ($mathnav_id === false) {
            throw new RuntimeException("MathNaviの登録に失敗しました");
        }

        // 取得したIDを使用して紐づけ情報を登録
        $insert_check = insertQuestionMathnav(
            $pdo,
            $question_id,
            $mathnav_id
        );

        if (!$insert_check) {
            throw new RuntimeException("紐づけ情報の登録に失敗しました");
        }

        $pdo->commit();

        return true;

    } catch (Throwable $Exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log($Exception->getMessage());
        return false;
    }
}
//**************************************************
// 問題更新（管理ページ用）
//**************************************************
function updateMathnav($id, $link_name, $link_url) {
    $pdo = db_connect();
    try {
        $sql = "UPDATE Mathnav_table SET link_name = :link_name, link_url = :link_url WHERE id = :id";
        $stmh = $pdo->prepare($sql);
        $stmh->bindValue(':id', $id, PDO::PARAM_STR);
        $stmh->bindValue(':link_name', $link_name, PDO::PARAM_STR);
        $stmh->bindValue(':link_url', $link_url, PDO::PARAM_STR);
        $stmh->execute();
        return true;
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return false;
    }
}
//**************************************************
// 問題削除（管理ページ用）
//**************************************************
function deleteMathnav($id){
    $pdo = db_connect();
    try {
        $sql = "DELETE FROM Mathnav_table WHERE id = :id";
        $stmh = $pdo->prepare($sql);
        $stmh->bindValue(':id', $id,  PDO::PARAM_INT);
        $stmh->execute();
        return true;
    } catch (PDOException $Exception) {
        error_log("PDO Error in " . __FUNCTION__ . ": " . $Exception->getMessage());
        return false;
    }
}
####################################################################################
### Excel出力
####################################################################################
//**************************************************
// クラス一覧取得（Excel出力のクラス選択用）
// $teacher_id : 担当教員のユーザーID（空なら全クラス）
//**************************************************
function getClasses($teacher_id = ""){
    $pdo = db_connect();
    try {
        $sSql = "SELECT c.id, c.class_name, c.year, c.semester, c.date, c.is_active FROM class_table c";
        // 教員の場合のみ、担当クラスに絞り込む（管理者は全クラス）
        if ($teacher_id !== "") {
            $sSql .= " JOIN class_teacher ct ON ct.class_id = c.id WHERE ct.teacher_id = :teacher_id";
        }
        $sSql .= " ORDER BY c.id ASC";

        $stmh = $pdo->prepare($sSql);
        if ($teacher_id !== "") {
            $stmh->bindValue(':teacher_id', (int)$teacher_id, PDO::PARAM_INT);
        }
        $stmh->execute();
        return $stmh->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return [];
    }
}
//**************************************************
// 現在の回答状況取得（Excel出力 2枚目のシート用）
// クラスの学生 × チャプター内の全問を組み合わせ、回答状況を付ける
// 未回答の問は status などが NULL になる（LEFT JOIN）
// 並び順：アカウントID → 節の表示順 → 問の表示順
//**************************************************
function getChapterAnswerStatus(int $class_id, int $chapter_id){
    $pdo = db_connect();
    try {
        $sSql  = "SELECT u.id AS user_id, u.email, u.user_name, ";
        $sSql .= "s.id AS section_id, s.name AS section_name, q.id AS question_id, ";
        $sSql .= "uqs.status, uqs.attempt_count, uqs.last_answered_at ";
        $sSql .= "FROM user_table u ";
        $sSql .= "CROSS JOIN question_table q ";
        $sSql .= "JOIN section_table s ON s.id = q.section_id ";
        $sSql .= "LEFT JOIN user_question_status uqs ON uqs.user_id = u.id AND uqs.question_id = q.id ";
        $sSql .= "WHERE u.class_id = :class_id AND u.is_admin = 0 AND u.is_teacher = 0 ";
        $sSql .= "AND s.chapter_id = :chapter_id ";
        $sSql .= "ORDER BY u.id ASC, s.order_number ASC, s.id ASC, q.order_number ASC, q.id ASC";

        $stmh = $pdo->prepare($sSql);
        $stmh->bindValue(':class_id',   $class_id,   PDO::PARAM_INT);
        $stmh->bindValue(':chapter_id', $chapter_id, PDO::PARAM_INT);
        $stmh->execute();
        return $stmh->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return [];
    }
}
//**************************************************
// 初回の解答取得（Excel出力 3枚目のシート用）
// 組み合わせ方・並び順は getChapterAnswerStatus と同じ
// 未回答の問は is_correct などが NULL になる（LEFT JOIN）
//**************************************************
function getChapterFirstAnswers(int $class_id, int $chapter_id){
    $pdo = db_connect();
    try {
        $sSql  = "SELECT u.id AS user_id, u.email, u.user_name, ";
        $sSql .= "s.id AS section_id, s.name AS section_name, q.id AS question_id, ";
        $sSql .= "fa.is_correct, fa.answered_at ";
        $sSql .= "FROM user_table u ";
        $sSql .= "CROSS JOIN question_table q ";
        $sSql .= "JOIN section_table s ON s.id = q.section_id ";
        $sSql .= "LEFT JOIN first_answers fa ON fa.user_id = u.id AND fa.question_id = q.id ";
        $sSql .= "WHERE u.class_id = :class_id AND u.is_admin = 0 AND u.is_teacher = 0 ";
        $sSql .= "AND s.chapter_id = :chapter_id ";
        $sSql .= "ORDER BY u.id ASC, s.order_number ASC, s.id ASC, q.order_number ASC, q.id ASC";

        $stmh = $pdo->prepare($sSql);
        $stmh->bindValue(':class_id',   $class_id,   PDO::PARAM_INT);
        $stmh->bindValue(':chapter_id', $chapter_id, PDO::PARAM_INT);
        $stmh->execute();
        return $stmh->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return [];
    }
}

//**************************************************
// クラスに所属する一般ユーザー（学生）の一覧取得
// 管理者・教員アカウントは集計対象外のため除く
//**************************************************
function getClassUsers(int $class_id){
    $pdo = db_connect();
    try {
        $sSql = "SELECT id, email, user_name, created_at FROM user_table WHERE class_id = :class_id AND is_admin = 0 AND is_teacher = 0 ORDER BY id ASC";
        $stmh = $pdo->prepare($sSql);
        $stmh->bindValue(':class_id', $class_id, PDO::PARAM_INT);
        $stmh->execute();
        return $stmh->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return [];
    }
}
}
####################################################################################
### Excel出力
####################################################################################
//**************************************************
// クラス一覧取得（Excel出力のクラス選択用）
// $teacher_id : 担当教員のユーザーID（空なら全クラス）
//**************************************************
function getClasses($teacher_id = ""){
    $pdo = db_connect();
    try {
        $sSql = "SELECT c.id, c.class_name, c.year, c.semester, c.date, c.is_active FROM class_table c";
        // 教員の場合のみ、担当クラスに絞り込む（管理者は全クラス）
        if ($teacher_id !== "") {
            $sSql .= " JOIN class_teacher ct ON ct.class_id = c.id WHERE ct.teacher_id = :teacher_id";
        }
        $sSql .= " ORDER BY c.id ASC";

        $stmh = $pdo->prepare($sSql);
        if ($teacher_id !== "") {
            $stmh->bindValue(':teacher_id', (int)$teacher_id, PDO::PARAM_INT);
        }
        $stmh->execute();
        return $stmh->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return [];
    }
}
//**************************************************
// 現在の回答状況取得（Excel出力 2枚目のシート用）
// クラスの学生 × チャプター内の全問を組み合わせ、回答状況を付ける
// 未回答の問は status などが NULL になる（LEFT JOIN）
// 並び順：アカウントID → 節の表示順 → 問の表示順
//**************************************************
function getChapterAnswerStatus(int $class_id, int $chapter_id){
    $pdo = db_connect();
    try {
        $sSql  = "SELECT u.id AS user_id, u.email, u.user_name, ";
        $sSql .= "s.id AS section_id, s.name AS section_name, q.id AS question_id, ";
        $sSql .= "uqs.status, uqs.attempt_count, uqs.last_answered_at ";
        $sSql .= "FROM user_table u ";
        $sSql .= "CROSS JOIN question_table q ";
        $sSql .= "JOIN section_table s ON s.id = q.section_id ";
        $sSql .= "LEFT JOIN user_question_status uqs ON uqs.user_id = u.id AND uqs.question_id = q.id ";
        $sSql .= "WHERE u.class_id = :class_id AND u.is_admin = 0 AND u.is_teacher = 0 ";
        $sSql .= "AND s.chapter_id = :chapter_id ";
        $sSql .= "ORDER BY u.id ASC, s.order_number ASC, s.id ASC, q.order_number ASC, q.id ASC";

        $stmh = $pdo->prepare($sSql);
        $stmh->bindValue(':class_id',   $class_id,   PDO::PARAM_INT);
        $stmh->bindValue(':chapter_id', $chapter_id, PDO::PARAM_INT);
        $stmh->execute();
        return $stmh->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return [];
    }
}
//**************************************************
// 初回の解答取得（Excel出力 3枚目のシート用）
// 組み合わせ方・並び順は getChapterAnswerStatus と同じ
// 未回答の問は is_correct などが NULL になる（LEFT JOIN）
//**************************************************
function getChapterFirstAnswers(int $class_id, int $chapter_id){
    $pdo = db_connect();
    try {
        $sSql  = "SELECT u.id AS user_id, u.email, u.user_name, ";
        $sSql .= "s.id AS section_id, s.name AS section_name, q.id AS question_id, ";
        $sSql .= "fa.is_correct, fa.answered_at ";
        $sSql .= "FROM user_table u ";
        $sSql .= "CROSS JOIN question_table q ";
        $sSql .= "JOIN section_table s ON s.id = q.section_id ";
        $sSql .= "LEFT JOIN first_answers fa ON fa.user_id = u.id AND fa.question_id = q.id ";
        $sSql .= "WHERE u.class_id = :class_id AND u.is_admin = 0 AND u.is_teacher = 0 ";
        $sSql .= "AND s.chapter_id = :chapter_id ";
        $sSql .= "ORDER BY u.id ASC, s.order_number ASC, s.id ASC, q.order_number ASC, q.id ASC";

        $stmh = $pdo->prepare($sSql);
        $stmh->bindValue(':class_id',   $class_id,   PDO::PARAM_INT);
        $stmh->bindValue(':chapter_id', $chapter_id, PDO::PARAM_INT);
        $stmh->execute();
        return $stmh->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return [];
    }
}

//**************************************************
// クラスに所属する一般ユーザー（学生）の一覧取得
// 管理者・教員アカウントは集計対象外のため除く
//**************************************************
function getClassUsers(int $class_id){
    $pdo = db_connect();
    try {
        $sSql = "SELECT id, email, user_name, created_at FROM user_table WHERE class_id = :class_id AND is_admin = 0 AND is_teacher = 0 ORDER BY id ASC";
        $stmh = $pdo->prepare($sSql);
        $stmh->bindValue(':class_id', $class_id, PDO::PARAM_INT);
        $stmh->execute();
        return $stmh->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return [];
    }
}
####################################################################################
### ダッシュボード
####################################################################################
//**************************************************
// 章、節、問の全情報を取り出す
//**************************************************
function getAll(){
    $pdo = db_connect();
    try {
        $sSql  = "SELECT * ";
        $sSql .= "FROM chapter_table c ";
        $sSql .= "LEFT JOIN section_table s ON s.chapter_id = c.id ";
        $sSql .= "LEFT JOIN question_table q ON q.section_id = s.id";
        $stmh = $pdo->prepare($sSql);
        $stmh->execute();
        return $stmh->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $Exception) {
        dbError(__FUNCTION__, $Exception);
        return [];
    }
}
?>