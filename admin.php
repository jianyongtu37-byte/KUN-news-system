<?php
session_start();

// 检查管理员是否已登录 - 修正会话变量名
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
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

// 获取当前管理员信息
$adminID = $_SESSION['admin_id'];
$adminQuery = "SELECT adminName FROM admin WHERE adminID = ?";
$stmt = $mysqli->prepare($adminQuery);
$stmt->bind_param("i", $adminID);
$stmt->execute();
$adminResult = $stmt->get_result();
$admin = $adminResult->fetch_assoc();
$stmt->close();

// 处理消息显示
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

// 用户管理功能
// 获取所有用户 - 修正字段名 userEmail
$usersQuery = "SELECT userID, userName, userEmail, created_at FROM user ORDER BY created_at DESC";
$usersResult = $mysqli->query($usersQuery);
// 添加错误处理
if ($usersResult === false) {
    die("用户查询失败: " . $mysqli->error);
}
$users = [];
if (method_exists($usersResult, 'fetch_all')) {
    $users = $usersResult->fetch_all(MYSQLI_ASSOC);
} else {
    // 兼容性处理
    while ($row = $usersResult->fetch_assoc()) {
        $users[] = $row;
    }
}

// 删除用户
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_user'])) {
    $userID = $_POST['userID'];
    
    // 开始事务处理，确保数据一致性
    $mysqli->begin_transaction();
    
    try {
        // 先删除该用户的评论
        $deleteCommentsQuery = "DELETE FROM comment WHERE userID = ?";
        $deleteCommentsStmt = $mysqli->prepare($deleteCommentsQuery);
        $deleteCommentsStmt->bind_param("i", $userID);
        $deleteCommentsStmt->execute();
        $deleteCommentsStmt->close();
        
        // 再删除该用户的所有文章
        $deleteArticlesQuery = "DELETE FROM news WHERE userID = ?";
        $deleteArticlesStmt = $mysqli->prepare($deleteArticlesQuery);
        $deleteArticlesStmt->bind_param("i", $userID);
        $deleteArticlesStmt->execute();
        $deleteArticlesStmt->close();
        
        // 最后删除用户
        $deleteUserQuery = "DELETE FROM user WHERE userID = ?";
        $deleteUserStmt = $mysqli->prepare($deleteUserQuery);
        $deleteUserStmt->bind_param("i", $userID);
        
        if ($deleteUserStmt->execute()) {
            $mysqli->commit();
            $_SESSION['success_msg'] = "用户及其所有相关数据已删除！";
        } else {
            throw new Exception("删除用户失败: " . $deleteUserStmt->error);
        }
        $deleteUserStmt->close();
        
    } catch (Exception $e) {
        $mysqli->rollback();
        $_SESSION['error_msg'] = $e->getMessage();
    }
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// 分类管理功能
// 获取所有分类
$categoriesQuery = "SELECT categoryID, categoryName, categoryDesc FROM category ORDER BY categoryID";
$categoriesResult = $mysqli->query($categoriesQuery);
if ($categoriesResult === false) {
    die("分类查询失败: " . $mysqli->error);
}
$categories = [];
if (method_exists($categoriesResult, 'fetch_all')) {
    $categories = $categoriesResult->fetch_all(MYSQLI_ASSOC);
} else {
    while ($row = $categoriesResult->fetch_assoc()) {
        $categories[] = $row;
    }
}

// 添加分类
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_category'])) {
    $categoryName = trim($_POST['category_name']);
    $categoryDesc = trim($_POST['category_desc'] ?? '');
    
    if (empty($categoryName)) {
        $_SESSION['error_msg'] = "分类名称不能为空";
    } else {
        $addCategoryQuery = "INSERT INTO category (categoryName, categoryDesc) VALUES (?, ?)";
        $addCategoryStmt = $mysqli->prepare($addCategoryQuery);
        $addCategoryStmt->bind_param("ss", $categoryName, $categoryDesc);
        
        if ($addCategoryStmt->execute()) {
            $_SESSION['success_msg'] = "分类添加成功！";
        } else {
            $_SESSION['error_msg'] = "添加分类时出错: " . $addCategoryStmt->error;
        }
        $addCategoryStmt->close();
    }
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// 编辑分类
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['edit_category'])) {
    $categoryID = $_POST['categoryID'];
    $categoryName = trim($_POST['category_name']);
    $categoryDesc = trim($_POST['category_desc'] ?? '');
    
    if (empty($categoryName)) {
        $_SESSION['error_msg'] = "分类名称不能为空";
    } else {
        $updateCategoryQuery = "UPDATE category SET categoryName = ?, categoryDesc = ? WHERE categoryID = ?";
        $updateCategoryStmt = $mysqli->prepare($updateCategoryQuery);
        $updateCategoryStmt->bind_param("ssi", $categoryName, $categoryDesc, $categoryID);
        
        if ($updateCategoryStmt->execute()) {
            $_SESSION['success_msg'] = "分类更新成功！";
        } else {
            $_SESSION['error_msg'] = "更新分类时出错: " . $updateCategoryStmt->error;
        }
        $updateCategoryStmt->close();
    }
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// 删除分类
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_category'])) {
    $categoryID = $_POST['categoryID'];
    
    // 检查该分类下是否有文章
    $checkArticlesQuery = "SELECT COUNT(*) as count FROM news WHERE categoryID = ?";
    $checkArticlesStmt = $mysqli->prepare($checkArticlesQuery);
    $checkArticlesStmt->bind_param("i", $categoryID);
    $checkArticlesStmt->execute();
    $checkResult = $checkArticlesStmt->get_result();
    $articleCount = $checkResult->fetch_assoc()['count'];
    $checkArticlesStmt->close();
    
    if ($articleCount > 0) {
        $_SESSION['error_msg'] = "无法删除该分类，因为该分类下还有 {$articleCount} 篇文章。请先删除或移动这些文章。";
    } else {
        $deleteCategoryQuery = "DELETE FROM category WHERE categoryID = ?";
        $deleteCategoryStmt = $mysqli->prepare($deleteCategoryQuery);
        $deleteCategoryStmt->bind_param("i", $categoryID);
        
        if ($deleteCategoryStmt->execute()) {
            $_SESSION['success_msg'] = "分类删除成功！";
        } else {
            $_SESSION['error_msg'] = "删除分类时出错: " . $deleteCategoryStmt->error;
        }
        $deleteCategoryStmt->close();
    }
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// 文章管理功能
// 获取所有文章
$articlesQuery = "SELECT newsID, newsTitle, newsContent, newsDate, categoryName, userName 
                  FROM news 
                  JOIN category ON news.categoryID = category.categoryID
                  JOIN user ON news.userID = user.userID
                  ORDER BY newsDate DESC 
                  LIMIT 100"; // 限制数量避免性能问题
$articlesResult = $mysqli->query($articlesQuery);
if ($articlesResult === false) {
    die("文章查询失败: " . $mysqli->error);
}
$articles = [];
if (method_exists($articlesResult, 'fetch_all')) {
    $articles = $articlesResult->fetch_all(MYSQLI_ASSOC);
} else {
    while ($row = $articlesResult->fetch_assoc()) {
        $articles[] = $row;
    }
}

// 删除文章
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_article'])) {
    $newsID = $_POST['newsID'];
    
    // 开始事务处理
    $mysqli->begin_transaction();
    
    try {
        // 先删除文章的评论
        $deleteCommentsQuery = "DELETE FROM comment WHERE newsID = ?";
        $deleteCommentsStmt = $mysqli->prepare($deleteCommentsQuery);
        $deleteCommentsStmt->bind_param("i", $newsID);
        $deleteCommentsStmt->execute();
        $deleteCommentsStmt->close();
        
        // 再删除文章
        $deleteArticleQuery = "DELETE FROM news WHERE newsID = ?";
        $deleteArticleStmt = $mysqli->prepare($deleteArticleQuery);
        $deleteArticleStmt->bind_param("i", $newsID);
        
        if ($deleteArticleStmt->execute()) {
            $mysqli->commit();
            $_SESSION['success_msg'] = "文章及其所有评论已删除！";
        } else {
            throw new Exception("删除文章失败: " . $deleteArticleStmt->error);
        }
        $deleteArticleStmt->close();
        
    } catch (Exception $e) {
        $mysqli->rollback();
        $_SESSION['error_msg'] = $e->getMessage();
    }
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// 关闭数据库连接
$mysqli->close();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KUN闻管理</title>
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
            max-width: 1400px;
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
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
        }

        .logo-text {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
        }

        .logo-text1 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--danger);
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
            position: relative;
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

        .dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            top: 50px;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            min-width: 180px;
            z-index: 1000;
            overflow: hidden;
        }

        .dropdown-content a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 20px;
            color: var(--dark);
            text-decoration: none;
            transition: all 0.2s;
            border-bottom: 1px solid #f0f0f0;
        }

        .dropdown-content a:last-child {
            border-bottom: none;
        }

        .dropdown-content a:hover {
            background: var(--primary);
            color: white;
        }

        /* 主内容区域 */
        .main-content {
            display: grid;
            grid-template-columns: 1fr;
            gap: 25px;
            width: 100%;
        }

        /* 管理面板样式 */
        .admin-panel {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 25px;
            margin-bottom: 25px;
        }

        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .panel-header h2 {
            font-size: 1.5rem;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* 表格样式 */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: var(--dark);
        }

        tr:hover {
            background-color: #f8f9fa;
        }

        /* 按钮样式 */
        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            font-size: 0.9rem;
            text-decoration: none;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 0.85rem;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
        }

        .btn-warning {
            background: var(--warning);
            color: var(--dark);
        }

        .btn-warning:hover {
            background: #e0a800;
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-success:hover {
            background: #218838;
        }

        /* 表单样式 */
        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            font-size: 16px;
            transition: border-color 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2);
        }

        .form-inline {
            display: flex;
            gap: 10px;
            align-items: flex-end;
            margin-bottom: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: var(--border-radius);
        }

        .form-inline .form-group {
            margin-bottom: 0;
            flex: 1;
        }

        /* 消息提示 */
        .alert {
            padding: 15px;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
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

        /* 标签样式 */
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge-primary {
            background: var(--primary);
            color: white;
        }

        .badge-success {
            background: var(--success);
            color: white;
        }

        .badge-warning {
            background: var(--warning);
            color: var(--dark);
        }

        /* 响应式设计 */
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
            
            table {
                display: block;
                overflow-x: auto;
            }
            
            .form-inline {
                flex-direction: column;
                align-items: stretch;
            }
            
            .logo-text, .logo-text1 {
                font-size: 1.2rem;
            }
        }

        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--gray);
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 15px;
            color: #dee2e6;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="logo">
                <img class="pic" src="images/kun.jpg" alt="KUN闻logo">
                <div class="logo-text">KUN闻</div>
                <div class="logo-text1">管理员后台</div>
            </div>
            <div class="user-menu">
                <div class="user-avatar" id="userAvatar">
                    <?php echo strtoupper(substr($admin['adminName'], 0, 1)); ?>
                </div>
                <div class="user-info active">
                    <div class="user-name"><?php echo htmlspecialchars($admin['adminName']); ?></div>
                </div>
                <div class="dropdown-content" id="dropdownMenu">
                    <a href="login.php"><i class="fas fa-sign-out-alt"></i>退出登录</a>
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
            <!-- 用户管理 -->
            <div class="admin-panel">
                <div class="panel-header">
                    <h2><i class="fas fa-users"></i> 用户管理</h2>
                    <span class="badge badge-primary"><?php echo count($users); ?> 个用户</span>
                </div>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>用户名</th>
                                <th>邮箱</th>
                                <th>注册时间</th>
                                <th>操作</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($users) > 0): ?>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?php echo $user['userID']; ?></td>
                                        <td><?php echo htmlspecialchars($user['userName']); ?></td>
                                        <td><?php echo htmlspecialchars($user['userEmail']); ?></td>
                                        <td><?php echo date('Y-m-d H:i', strtotime($user['created_at'])); ?></td>
                                        <td class="action-buttons">
                                            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" style="display: inline;" onsubmit="return confirm('确定要删除此用户及其所有文章和评论吗？此操作不可撤销。');">
                                                <input type="hidden" name="userID" value="<?php echo $user['userID']; ?>">
                                                <button type="submit" name="delete_user" class="btn btn-danger btn-sm">
                                                    <i class="fas fa-trash-alt"></i> 删除
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="empty-state">
                                        <i class="fas fa-users"></i>
                                        <div>暂无用户数据</div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 分类管理 -->
            <div class="admin-panel">
                <div class="panel-header">
                    <h2><i class="fas fa-tags"></i> 分类管理</h2>
                    <span class="badge badge-primary"><?php echo count($categories); ?> 个分类</span>
                </div>

                <div class="form-inline">
                    <div class="form-group">
                        <label for="category_name">分类名称</label>
                        <input type="text" id="category_name" name="category_name" placeholder="输入分类名称" required>
                    </div>
                    <div class="form-group">
                        <label for="category_desc">分类描述</label>
                        <input type="text" id="category_desc" name="category_desc" placeholder="输入分类描述">
                    </div>
                    <div class="form-group">
                        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" id="addCategoryForm">
                            <input type="hidden" name="category_name" id="new_category_name">
                            <input type="hidden" name="category_desc" id="new_category_desc">
                            <button type="submit" name="add_category" class="btn btn-success">
                                <i class="fas fa-plus"></i> 添加分类
                            </button>
                        </form>
                    </div>
                </div>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>分类名称</th>
                                <th>分类描述</th>
                                <th>操作</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($categories) > 0): ?>
                                <?php foreach ($categories as $category): ?>
                                    <tr>
                                        <td><?php echo $category['categoryID']; ?></td>
                                        <td>
                                            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="inline-form">
                                                <input type="hidden" name="categoryID" value="<?php echo $category['categoryID']; ?>">
                                                <input type="text" name="category_name" value="<?php echo htmlspecialchars($category['categoryName']); ?>" required class="form-input-sm">
                                        </td>
                                        <td>
                                                <input type="text" name="category_desc" value="<?php echo htmlspecialchars($category['categoryDesc'] ?? ''); ?>" class="form-input-sm">
                                        </td>
                                        <td class="action-buttons">
                                                <button type="submit" name="edit_category" class="btn btn-warning btn-sm">
                                                    <i class="fas fa-edit"></i> 更新
                                                </button>
                                            </form>
                                            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" style="display: inline;" onsubmit="return confirm('确定要删除此分类吗？如果该分类下有文章，则无法删除。');">
                                                <input type="hidden" name="categoryID" value="<?php echo $category['categoryID']; ?>">
                                                <button type="submit" name="delete_category" class="btn btn-danger btn-sm">
                                                    <i class="fas fa-trash-alt"></i> 删除
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="empty-state">
                                        <i class="fas fa-tags"></i>
                                        <div>暂无分类数据</div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 文章管理 -->
            <div class="admin-panel">
                <div class="panel-header">
                    <h2><i class="fas fa-newspaper"></i> 文章管理</h2>
                    <span class="badge badge-primary"><?php echo count($articles); ?> 篇文章</span>
                </div>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>标题</th>
                                <th>分类</th>
                                <th>作者</th>
                                <th>发布时间</th>
                                <th>操作</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($articles) > 0): ?>
                                <?php foreach ($articles as $article): ?>
                                    <tr>
                                        <td><?php echo $article['newsID']; ?></td>
                                        <td title="<?php echo htmlspecialchars($article['newsTitle']); ?>">
                                            <?php 
                                            $title = htmlspecialchars($article['newsTitle']);
                                            echo strlen($title) > 50 ? substr($title, 0, 50) . '...' : $title;
                                            ?>
                                        </td>
                                        <td><span class="badge badge-success"><?php echo htmlspecialchars($article['categoryName']); ?></span></td>
                                        <td><?php echo htmlspecialchars($article['userName']); ?></td>
                                        <td><?php echo date('Y-m-d H:i', strtotime($article['newsDate'])); ?></td>
                                        <td class="action-buttons">
                                            <a href="articleAdmin.php?newsID=<?php echo $article['newsID']; ?>" class="btn btn-primary btn-sm" target="_self">
                                                <i class="fas fa-eye"></i> 查看
                                            </a>
                                            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" style="display: inline;" onsubmit="return confirm('确定要删除此文章及其所有评论吗？此操作不可撤销。');">
                                                <input type="hidden" name="newsID" value="<?php echo $article['newsID']; ?>">
                                                <button type="submit" name="delete_article" class="btn btn-danger btn-sm">
                                                    <i class="fas fa-trash-alt"></i> 删除
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="empty-state">
                                        <i class="fas fa-newspaper"></i>
                                        <div>暂无文章数据</div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        // 下拉菜单功能
        document.getElementById('userAvatar').addEventListener('click', function(e) {
            e.stopPropagation();
            const dropdown = document.getElementById('dropdownMenu');
            dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
        });

        // 点击页面其他地方关闭下拉菜单
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('dropdownMenu');
            const userAvatar = document.getElementById('userAvatar');
            if (!userAvatar.contains(event.target) && !dropdown.contains(event.target)) {
                dropdown.style.display = 'none';
            }
        });

        // 设置新分类名称和描述
        document.querySelector('button[name="add_category"]').addEventListener('click', function(e) {
            const categoryName = document.getElementById('category_name').value.trim();
            const categoryDesc = document.getElementById('category_desc').value.trim();
            
            if (categoryName === '') {
                e.preventDefault();
                alert('请输入分类名称');
                return false;
            }
            
            document.getElementById('new_category_name').value = categoryName;
            document.getElementById('new_category_desc').value = categoryDesc;
        });

        // 表单输入样式
        document.querySelectorAll('.form-input-sm').forEach(input => {
            input.addEventListener('focus', function() {
                this.style.borderColor = 'var(--primary)';
                this.style.boxShadow = '0 0 0 2px rgba(102, 126, 234, 0.2)';
            });
            
            input.addEventListener('blur', function() {
                this.style.borderColor = '#ddd';
                this.style.boxShadow = 'none';
            });
        });

        // 内联表单提交确认
        document.querySelectorAll('form.inline-form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const categoryName = this.querySelector('input[name="category_name"]').value.trim();
                if (categoryName === '') {
                    e.preventDefault();
                    alert('分类名称不能为空');
                    return false;
                }
            });
        });
    </script>
</body>
</html>