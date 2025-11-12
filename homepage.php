<?php
session_start();

// 检查用户是否已登录
if (!isset($_SESSION['loggedin'])) {
    header("Location: login.php");
    exit();
}

// 数据库连接配置
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "news_db";

// 创建数据库连接
$mysqli = new mysqli($servername, $username, $password, $dbname);

// 检查连接
if ($mysqli->connect_error) {
    die("数据库连接失败: " . $mysqli->connect_error);
}

$mysqli->set_charset("utf8mb4");

// 新增：生成CSRF令牌
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 新增：处理消息显示（从session获取）
$successMsg = "";
$errorMessage = "";
if (isset($_SESSION['success_msg'])) {
    $successMsg = $_SESSION['success_msg'];
    unset($_SESSION['success_msg']);
}
if (isset($_SESSION['error_msg'])) {
    $errorMessage = $_SESSION['error_msg'];
    unset($_SESSION['error_msg']);
}

// 获取当前用户信息
$userID = $_SESSION['user_id'];
$userQuery = "SELECT userName FROM user WHERE userID = ?";
$stmt = $mysqli->prepare($userQuery);
$stmt->bind_param("i", $userID);
$stmt->execute();
$userResult = $stmt->get_result();
$user = $userResult->fetch_assoc();
$stmt->close();

// 新增：将用户名保存到session中
$_SESSION['user_name'] = $user['userName'];

// 获取所有文章分类
$categoryQuery = "SELECT categoryID, categoryName FROM category";
$categoryResult = $mysqli->query($categoryQuery);

// 编辑状态变量
$isEditing = false;
$editingArticle = null;

// 处理文章发布
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_article'])) {
    // 验证CSRF令牌
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error_msg'] = "安全令牌验证失败";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $category = $_POST['category'];

    // 验证输入
    if (empty($title) || empty($content) || empty($category)) {
        $_SESSION['error_msg'] = "所有字段都是必填的";
    } elseif (strlen($title) > 200) {
        $_SESSION['error_msg'] = "标题不能超过200个字符";
    } elseif (strlen($content) < 50) {
        $_SESSION['error_msg'] = "文章内容至少需要50个字符";
    } else {
        // 插入新文章
        $insertQuery = "INSERT INTO news (newsTitle, newsContent, categoryID, userID) VALUES (?, ?, ?, ?)";
        $insertStmt = $mysqli->prepare($insertQuery);
        $insertStmt->bind_param("ssii", $title, $content, $category, $userID);

        if ($insertStmt->execute()) {
            $_SESSION['success_msg'] = "文章发布成功！";
            // 生成新的CSRF令牌，防止重复提交
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        } else {
            $_SESSION['error_msg'] = "发布文章时出错: " . $insertStmt->error;
        }
        $insertStmt->close();
    }
    // 重定向到当前页面
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// 处理文章编辑请求
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['edit_article'])) {
    // 验证CSRF令牌
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error_msg'] = "安全令牌验证失败";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    $isEditing = true;
    $editID = $_POST['newsID'];
    // 获取要编辑的文章数据
    $editQuery = "SELECT * FROM news WHERE newsID = ? AND userID = ?";
    $editStmt = $mysqli->prepare($editQuery);
    $editStmt->bind_param("ii", $editID, $userID);
    $editStmt->execute();
    $editResult = $editStmt->get_result();
    $editingArticle = $editResult->fetch_assoc();
    $editStmt->close();
}

// 处理文章更新
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_article'])) {
    // 验证CSRF令牌
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error_msg'] = "安全令牌验证失败";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    $newsID = $_POST['newsID'];
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $category = $_POST['category'];

    // 验证输入
    if (empty($title) || empty($content) || empty($category)) {
        $_SESSION['error_msg'] = "所有字段都是必填的";
    } elseif (strlen($title) > 200) {
        $_SESSION['error_msg'] = "标题不能超过200个字符";
    } elseif (strlen($content) < 50) {
        $_SESSION['error_msg'] = "文章内容至少需要50个字符";
    } else {
        // 更新文章
        $updateQuery = "UPDATE news SET newsTitle = ?, newsContent = ?, categoryID = ? WHERE newsID = ? AND userID = ?";
        $updateStmt = $mysqli->prepare($updateQuery);
        $updateStmt->bind_param("ssiii", $title, $content, $category, $newsID, $userID);

        if ($updateStmt->execute()) {
            $_SESSION['success_msg'] = "文章更新成功！";
            // 生成新的CSRF令牌，防止重复提交
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        } else {
            $_SESSION['error_msg'] = "更新文章时出错: " . $updateStmt->error;
        }
        $updateStmt->close();
    }
    // 重定向到当前页面
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// 处理文章删除
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_article'])) {
    // 验证CSRF令牌
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error_msg'] = "安全令牌验证失败";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    $newsID = $_POST['newsID'];

    // 删除文章
    $deleteQuery = "DELETE FROM news WHERE newsID = ? AND userID = ?";
    $deleteStmt = $mysqli->prepare($deleteQuery);
    $deleteStmt->bind_param("ii", $newsID, $userID);

    if ($deleteStmt->execute()) {
        $_SESSION['success_msg'] = "文章已删除！";
        // 生成新的CSRF令牌，防止重复提交
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } else {
        $_SESSION['error_msg'] = "删除文章时出错: " . $deleteStmt->error;
    }
    $deleteStmt->close();
    // 重定向到当前页面
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// 处理取消编辑请求
if (isset($_GET['cancel_edit'])) {
    $isEditing = false;
    $editingArticle = null;
}

// 获取当前用户的文章
$articlesQuery = "SELECT newsID, newsTitle, newsContent, newsDate, categoryName 
                  FROM news 
                  JOIN category ON news.categoryID = category.categoryID
                  WHERE news.userID = ? 
                  ORDER BY newsDate DESC";
$articlesStmt = $mysqli->prepare($articlesQuery);
$articlesStmt->bind_param("i", $userID);
$articlesStmt->execute();
$articlesResult = $articlesStmt->get_result();
$articles = $articlesResult->fetch_all(MYSQLI_ASSOC);
$articlesStmt->close();

// 获取所有文章
$allArticlesQuery = "SELECT newsID, newsTitle, newsContent, newsDate, categoryName 
                    FROM news 
                    JOIN category ON news.categoryID = category.categoryID 
                    ORDER BY newsDate DESC 
                    LIMIT 100";
$allArticlesStmt = $mysqli->prepare($allArticlesQuery);
$allArticlesStmt->execute();
$allArticlesResult = $allArticlesStmt->get_result();
$allArticles = $allArticlesResult->fetch_all(MYSQLI_ASSOC);
$allArticlesStmt->close();

// 重新获取分类数据（因为前面可能已经遍历过）
$categoryQuery = "SELECT categoryID, categoryName FROM category";
$categoryResult = $mysqli->query($categoryQuery);

// 错误处理
if (!$categoryResult) {
    die("数据库查询错误: " . $mysqli->error);
}

// 关闭数据库连接
$mysqli->close();
?>
<!DOCTYPE html>
<html lang="zh-CN">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KUN闻之家</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --primary: #667eea;
            --primary-dark: #5a6fd9;
            --secondary: #764ba2;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --light: #f8f9fa;
            --dark: #343a40;
            --gray: #6c757d;
            --border-radius: 8px;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf5 100%);
            color: #333;
            line-height: 1.6;
            min-height: 100vh;
            padding: 0;
        }

        .container {
            width: 100%;
            margin: 0 auto;
            padding: 20px;
        }

        /* 头部样式 */
        header {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 15px 25px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .pic {
            width: 100px;
            height: 100px;
            margin: 0 auto 15px;
            display: block;
            border-radius: 50%;
            object-fit: cover;
        }

        .logo-text {
            font-size: 3.5rem;
            font-weight: 700;
            color: var(--primary);
        }

        .logo-text1 {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--danger);
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s;
        }

        .user-avatar:hover {
            transform: scale(1.1);
            background: var(--primary-dark);
        }

        .user-info {
            display: none;
        }

        .user-info.active {
            display: block;
        }

        .user-menu .dropdown {
            position: relative;
        }

        .dropdown-content {
            position: absolute;
            right: 0;
            top: 60px;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            min-width: 200px;
            z-index: 100;
            display: none;
        }

        .dropdown-content a {
            display: block;
            padding: 12px 20px;
            color: var(--dark);
            text-decoration: none;
            transition: background 0.2s;
        }

        .dropdown-content a:hover {
            background: var(--primary);
            color: white;
        }

        /* 主内容区域 - 修改为两栏布局 */
        .main-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
            width: 100%;
        }

        /* 左边栏 - 他人文章 */
        .left-column {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        /* 他人文章板块 */
        .other-articles {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 25px;
            flex: 1;
        }

        .tb {
            width: 35px;
            height: 35px;
            display: block;
            object-fit: cover;
        }

        .other-articles .list-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .other-articles .list-header h2 {
            font-size: 1.8rem;
            color: var(--primary);
        }

        .other-articles .article-item {
            background: #f9fafb;
            border-radius: var(--border-radius);
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid var(--secondary);
            transition: all 0.3s;
        }

        .other-articles .article-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.08);
        }

        .other-articles .article-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .other-articles .article-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
            display: block;
            text-decoration: none;
            color: inherit;
        }

        .other-articles .article-title:hover {
            color: var(--primary);
        }

        .other-articles .article-meta {
            color: var(--gray);
            font-size: 0.9rem;
        }

        .other-articles .article-content {
            color: #555;
            margin-bottom: 15px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* 右边栏 - 我的文章和发布文章 */
        .right-column {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        /* 文章列表区域 */
        .articles-list {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 25px;
        }

        .articles-list .list-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .articles-list .list-header h2 {
            font-size: 1.8rem;
            color: var(--primary);
        }

        .articles-list .article-item {
            background: #f9fafb;
            border-radius: var(--border-radius);
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid var(--primary);
            transition: all 0.3s;
        }

        .articles-list .article-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.08);
        }

        .articles-list .article-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .articles-list .article-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
            display: block;
            text-decoration: none;
            color: inherit;
        }

        .articles-list .article-title:hover {
            color: var(--primary);
        }

        .articles-list .article-meta {
            color: var(--gray);
            font-size: 0.9rem;
        }

        .articles-list .article-content {
            color: #555;
            margin-bottom: 15px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .articles-list .article-actions {
            display: flex;
            gap: 10px;
        }

        .articles-list .btn-edit,
        .articles-list .btn-delete {
            padding: 8px 15px;
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .articles-list .btn-edit {
            background: var(--primary);
            color: white;
        }

        .articles-list .btn-edit:hover {
            background: var(--primary-dark);
        }

        .articles-list .btn-delete {
            background: var(--danger);
            color: white;
        }

        .articles-list .btn-delete:hover {
            background: #c82333;
        }

        /* 文章发布区域 */
        .article-form {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 25px;
        }

        .lq {
            width: 35px;
            height: 35px;
            display: block;
            border-radius: 50%;
            object-fit: cover;
        }

        .article-form .form-header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .article-form .form-header i {
            color: var(--primary);
            font-size: 1.5rem;
            margin-right: 10px;
        }

        .article-form .form-header h2 {
            font-size: 1.8rem;
            color: var(--primary);
        }

        .article-form .form-group {
            margin-bottom: 20px;
        }

        .article-form .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
        }

        .article-form .form-group input,
        .article-form .form-group select,
        .article-form .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            font-size: 16px;
            transition: border-color 0.3s;
        }

        .article-form .form-group input:focus,
        .article-form .form-group select:focus,
        .article-form .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2);
        }

        .article-form .form-group textarea {
            min-height: 200px;
            resize: vertical;
        }

        .article-form .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
        }

        .article-form .btn {
            padding: 12px 25px;
            border: none;
            border-radius: var(--border-radius);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .article-form .btn-primary {
            background: var(--primary);
            color: white;
        }

        .article-form .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .article-form .btn-outline {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
        }

        .article-form .btn-outline:hover {
            background: var(--primary);
            color: white;
        }

        /* 消息提示 */
        .alert {
            padding: 15px;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* 响应式设计 */
        @media (max-width: 992px) {
            .main-content {
                grid-template-columns: 1fr;
            }

            .left-column,
            .right-column {
                order: 0;
            }
        }

        @media (max-width: 768px) {
            header {
                flex-direction: column;
                gap: 15px;
            }

            .user-menu {
                width: 100%;
                justify-content: flex-end;
            }

            .container {
                padding: 10px;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <header>
            <div class="logo">
                <img class="pic" src="images\kun.jpg">
                <div class="logo-text">KUN闻</div>
                <div class="logo-text1">从坤流到热榜，玩转新闻第一拍</div>
            </div>
            <div class="user-menu">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($user['userName'], 0, 1)); ?>
                </div>
                <div class="dropdown">
                    <div class="user-info active">
                        <div class="user-name"><?php echo htmlspecialchars($user['userName']); ?></div>
                    </div>
                    <div class="dropdown-content">
                        <a href="user.php"><i class="fas fa-user-circle"></i>个人资料</a>
                        <a href="login.php"><i class="fas fa-sign-out-alt"></i>退出登录</a>
                    </div>
                </div>
            </div>
        </header>

        <!-- 消息提示 -->
        <?php if (!empty($successMsg)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($successMsg); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errorMessage)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($errorMessage); ?>
            </div>
        <?php endif; ?>

        <div class="main-content">
            <!-- 左边栏 - 他人文章 -->
            <div class="left-column">
                <div class="other-articles">
                    <div class="list-header">
                        <div class=""><img class="tb" src="images\tubiao.png">KUN闻</div>
                        <span class="article-count"><?php echo count($allArticles); ?> 篇文章</span>
                    </div>

                    <?php if (count($allArticles) > 0): ?>
                        <?php foreach ($allArticles as $article): ?>
                            <div class="article-item">
                                <div class="article-header">
                                    <a href="articleUser.php?newsID=<?php echo $article['newsID']; ?>" class="article-title">
                                        <?php echo htmlspecialchars($article['newsTitle']); ?>
                                    </a>
                                    <div class="article-meta">
                                        <?php echo htmlspecialchars($article['categoryName']); ?> |
                                        <?php
                                        $date = new DateTime($article['newsDate']);
                                        echo $date->format('Y-m-d H:i');
                                        ?>
                                    </div>
                                </div>
                                <div class="article-content">
                                    <?php
                                    $content = strip_tags($article['newsContent']);
                                    if (strlen($content) > 150) {
                                        echo substr($content, 0, 150) . '...';
                                    } else {
                                        echo $content;
                                    }
                                    ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> 暂无他人文章。
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 右边栏 - 我的文章和发布文章 -->
            <div class="right-column">
                <!-- 文章列表区域 -->
                <div class="articles-list" id="myarticle">
                    <div class="list-header">
                        <h2>我的文章</h2>
                        <span class="article-count"><?php echo count($articles); ?> 篇文章</span>
                    </div>

                    <?php if (count($articles) > 0): ?>
                        <?php foreach ($articles as $article): ?>
                            <div class="article-item">
                                <div class="article-header">
                                    <a href="articleUser.php?newsID=<?php echo $article['newsID']; ?>"
                                        class="article-title"><?php echo htmlspecialchars($article['newsTitle']); ?></a>
                                    <div class="article-meta">
                                        <?php echo htmlspecialchars($article['categoryName']); ?> |
                                        <?php
                                        $date = new DateTime($article['newsDate']);
                                        echo $date->format('Y-m-d H:i');
                                        ?>
                                    </div>
                                </div>
                                <div class="article-content">
                                    <?php
                                    $content = strip_tags($article['newsContent']);
                                    if (strlen($content) > 150) {
                                        echo substr($content, 0, 150) . '...';
                                    } else {
                                        echo $content;
                                    }
                                    ?>
                                </div>
                                <div class="article-actions">
                                    <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>"
                                        style="display: inline;">
                                        <input type="hidden" name="newsID" value="<?php echo $article['newsID']; ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                        <button type="submit" name="edit_article" class="btn-edit"
                                            onclick="window.location.href='#gengxin'">
                                            <i class="fas fa-edit"></i> 编辑
                                        </button>
                                    </form>
                                    <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>"
                                        style="display: inline;" onsubmit="return confirm('确定要删除这篇文章吗？此操作不可撤销。');">
                                        <input type="hidden" name="newsID" value="<?php echo $article['newsID']; ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                        <button type="submit" name="delete_article" class="btn-delete">
                                            <i class="fas fa-trash-alt"></i> 删除
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> 暂无文章，快去发布第一篇吧！
                        </div>
                    <?php endif; ?>
                </div>

                <!-- 文章发布/编辑区域 -->
                <div class="article-form">
                    <div class="form-header">
                        <img class="lq" src="images\ball.png">
                        <h2><?php echo $isEditing ? '编辑文章' : '发布新文章'; ?></h2>
                    </div>
                    <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                        <?php if ($isEditing): ?>
                            <input type="hidden" name="newsID" value="<?php echo $editingArticle['newsID']; ?>">
                        <?php endif; ?>

                        <!-- CSRF令牌 -->
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                        <div class="form-group">
                            <label for="title">文章标题</label>
                            <input type="text" id="title" name="title" required
                                value="<?php echo $isEditing ? htmlspecialchars($editingArticle['newsTitle']) : ''; ?>"
                                placeholder="请输入文章标题">
                        </div>

                        <div class="form-group">
                            <label for="category">文章分类</label>
                            <select id="category" name="category" required>
                                <option value="">请选择文章分类</option>
                                <?php
                                $categoryResult->data_seek(0); // 重置结果集指针
                                while ($category = $categoryResult->fetch_assoc()):
                                    $selected = ($isEditing && $editingArticle['categoryID'] == $category['categoryID']) ? 'selected' : '';
                                    ?>
                                    <option value="<?php echo $category['categoryID']; ?>" <?php echo $selected; ?>>
                                        <?php echo htmlspecialchars($category['categoryName']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="content">文章内容</label>
                            <textarea id="content" name="content" required placeholder="请输入文章内容"><?php
                            echo $isEditing ? htmlspecialchars($editingArticle['newsContent']) : '';
                            ?></textarea>
                        </div>

                        <div class="form-actions">
                            <?php if ($isEditing): ?>
                                <button type="submit" name="update_article" class="btn btn-primary" id="gengxin">
                                    <i class="fas fa-save"></i> 更新文章
                                </button>
                                <button type="button" onclick="window.location.href='?cancel_edit=1'"
                                    class="btn btn-outline">
                                    <i class="fas fa-times"></i> 取消
                                </button>
                            <?php else: ?>
                                <button type="submit" name="submit_article" class="btn btn-primary">
                                    <i class="fas fa-paper-plane"></i> 发布文章
                                </button>
                                <button type="reset" class="btn btn-outline">
                                    <i class="fas fa-undo"></i> 重置
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script>
        // 修复下拉菜单切换
        document.querySelector('.user-avatar').addEventListener('click', function (e) {
            e.stopPropagation(); // 阻止事件冒泡
            const dropdown = document.querySelector('.dropdown-content');
            dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
        });

        // 点击页面其他地方关闭下拉菜单
        document.addEventListener('click', function (event) {
            const dropdown = document.querySelector('.dropdown-content');
            const userAvatar = document.querySelector('.user-avatar');
            if (!userAvatar.contains(event.target) && !dropdown.contains(event.target)) {
                dropdown.style.display = 'none';
            }
        });

        // 确保文章链接可以正常点击
        document.querySelectorAll('.article-title').forEach(link => {
            link.addEventListener('click', function (e) {
                // 确保链接正常跳转，不阻止默认行为
                console.log('点击文章链接:', this.href);
            });
        });

        // 表单验证（只验证发布/更新文章的表单）
        document.querySelector('.article-form form').addEventListener('submit', function (e) {
            const title = document.getElementById('title').value.trim();
            const content = document.getElementById('content').value.trim();
            const category = document.getElementById('category').value;

            if (!title || !content || !category) {
                e.preventDefault();
                alert('所有字段都是必填的');
                return false;
            }

            if (title.length > 200) {
                e.preventDefault();
                alert('标题不能超过200个字符');
                return false;
            }

            if (content.length < 50) {
                e.preventDefault();
                alert('文章内容至少需要50个字符');
                return false;
            }
        });

        // 自动滚动到编辑表单
        <?php if ($isEditing): ?>
            document.getElementById('gengxin').scrollIntoView({ behavior: 'smooth' });
        <?php endif; ?>
    </script>
</body>

</html>