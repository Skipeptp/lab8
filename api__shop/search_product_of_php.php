<?php
// Настройки API
$api_base_url = 'http://127.0.0.1/simple_shop_mvc+edit+session_registr+api'; 
$search_api_url = $api_base_url . '/index.php?page=api&action=advanced_search';
$products_api_url = $api_base_url . '/index.php?page=api&action=products';

// Функция для выполнения HTTP запросов
function makeApiRequest($url) {
    $context = stream_context_create([
        'http' => [
            'timeout' => 10,
            'ignore_errors' => true
        ]
    ]);
    
    $response = @file_get_contents($url, false, $context);
    
    if ($response === false) {
        return ['success' => false, 'error' => 'Не удалось подключиться к API'];
    }
    
    return json_decode($response, true);
}

// Функция для поиска товаров
function searchProducts($query, $minPrice = null, $maxPrice = null, $limit = 20, $page = 1, $sortBy = 'name', $sortOrder = 'asc') {
    global $search_api_url;
    
    $url = $search_api_url . "&q=" . urlencode($query);
    
    if ($minPrice !== null) $url .= "&min_price=" . floatval($minPrice);
    if ($maxPrice !== null) $url .= "&max_price=" . floatval($maxPrice);
    if ($limit) $url .= "&limit=" . intval($limit);
    if ($page > 1) $url .= "&page=" . intval($page);
    if ($sortBy) $url .= "&sort_by=" . urlencode($sortBy);
    if ($sortOrder) $url .= "&sort_order=" . urlencode($sortOrder);
    
    return makeApiRequest($url);
}

// Функция для получения популярных товаров
function getPopularProducts($limit = 8) {
    global $products_api_url;
    $url = $products_api_url . "&limit=" . intval($limit);
    return makeApiRequest($url);
}

// Функция для получения товара по ID
function getProductById($id) {
    global $products_api_url;
    $url = $products_api_url . "&id=" . intval($id);
    return makeApiRequest($url);
}

// Обработка поискового запроса
$search_results = null;
$search_query = '';
$search_params = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['search'])) {
    $search_query = isset($_POST['search_query']) ? trim($_POST['search_query']) : (isset($_GET['q']) ? trim($_GET['q']) : '');
    $min_price = isset($_POST['min_price']) ? floatval($_POST['min_price']) : (isset($_GET['min_price']) ? floatval($_GET['min_price']) : null);
    $max_price = isset($_POST['max_price']) ? floatval($_POST['max_price']) : (isset($_GET['max_price']) ? floatval($_GET['max_price']) : null);
    $limit = isset($_POST['limit']) ? intval($_POST['limit']) : (isset($_GET['limit']) ? intval($_GET['limit']) : 20);
    $page = isset($_POST['page']) ? intval($_POST['page']) : (isset($_GET['page']) ? intval($_GET['page']) : 1);
    $sort_by = isset($_POST['sort_by']) ? $_POST['sort_by'] : (isset($_GET['sort_by']) ? $_GET['sort_by'] : 'name');
    $sort_order = isset($_POST['sort_order']) ? $_POST['sort_order'] : (isset($_GET['sort_order']) ? $_GET['sort_order'] : 'asc');
    
    if (!empty($search_query)) {
        $search_results = searchProducts($search_query, $min_price, $max_price, $limit, $page, $sort_by, $sort_order);
        $search_params = compact('search_query', 'min_price', 'max_price', 'limit', 'page', 'sort_by', 'sort_order');
    }
}

// Получение популярных товаров (для первоначального отображения)
if (!$search_results) {
    $popular_products = getPopularProducts(8);
}

// Обработка запроса на просмотр товара
$view_product = null;
if (isset($_GET['view_product'])) {
    $view_product = getProductById(intval($_GET['view_product']));
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Поиск товаров - Магазин</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        .product-card {
            transition: transform 0.2s;
            height: 100%;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .match-score {
            font-size: 0.8rem;
        }
        .price-tag {
            font-size: 1.25rem;
            font-weight: bold;
        }
        .search-form {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 15px;
        }
        .fade-in {
            animation: fadeIn 0.5s;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        .pagination .page-link {
            color: #667eea;
        }
        .pagination .page-item.active .page-link {
            background-color: #667eea;
            border-color: #667eea;
        }
    </style>
</head>
<body class="bg-light">
    <div class="container py-4">
        <!-- Заголовок -->
        <div class="row mb-4">
            <div class="col-12 text-center">
                <h1 class="display-4 text-primary">
                    <i class="bi bi-search"></i> Поиск товаров
                </h1>
                <p class="lead text-muted">Найдите нужный товар по названию или описанию</p>
            </div>
        </div>

        <!-- Форма поиска -->
        <div class="row justify-content-center mb-5">
            <div class="col-md-10">
                <div class="card search-form text-white">
                    <div class="card-body p-4">
                        <form method="POST" action="">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="search_query" class="form-label">
                                        <i class="bi bi-search"></i> Поисковый запрос
                                    </label>
                                    <input type="text" class="form-control form-control-lg" 
                                           id="search_query" name="search_query" 
                                           value="<?php echo htmlspecialchars($search_query); ?>" 
                                           placeholder="Например: телевизор, телефон..." 
                                           required>
                                    <div class="form-text text-white-50">
                                        Введите часть названия или описания товара
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label for="min_price" class="form-label">
                                        <i class="bi bi-currency-dollar"></i> Мин. цена
                                    </label>
                                    <input type="number" class="form-control" 
                                           id="min_price" name="min_price" 
                                           value="<?php echo isset($search_params['min_price']) ? $search_params['min_price'] : ''; ?>" 
                                           placeholder="0" min="0" step="0.01">
                                </div>
                                <div class="col-md-3">
                                    <label for="max_price" class="form-label">
                                        <i class="bi bi-currency-dollar"></i> Макс. цена
                                    </label>
                                    <input type="number" class="form-control" 
                                           id="max_price" name="max_price" 
                                           value="<?php echo isset($search_params['max_price']) ? $search_params['max_price'] : ''; ?>" 
                                           placeholder="100000" min="0" step="0.01">
                                </div>
                                <div class="col-md-4">
                                    <label for="sort_by" class="form-label">
                                        <i class="bi bi-sort-down"></i> Сортировка
                                    </label>
                                    <select class="form-select" id="sort_by" name="sort_by">
                                        <option value="name" <?php echo (isset($search_params['sort_by']) && $search_params['sort_by'] == 'name') ? 'selected' : ''; ?>>По названию</option>
                                        <option value="price" <?php echo (isset($search_params['sort_by']) && $search_params['sort_by'] == 'price') ? 'selected' : ''; ?>>По цене</option>
                                        <option value="created_at" <?php echo (isset($search_params['sort_by']) && $search_params['sort_by'] == 'created_at') ? 'selected' : ''; ?>>По дате</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="sort_order" class="form-label">
                                        <i class="bi bi-arrow-up-down"></i> Порядок
                                    </label>
                                    <select class="form-select" id="sort_order" name="sort_order">
                                        <option value="asc" <?php echo (isset($search_params['sort_order']) && $search_params['sort_order'] == 'asc') ? 'selected' : ''; ?>>По возрастанию</option>
                                        <option value="desc" <?php echo (isset($search_params['sort_order']) && $search_params['sort_order'] == 'desc') ? 'selected' : ''; ?>>По убыванию</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="limit" class="form-label">
                                        <i class="bi bi-list-ol"></i> Результатов на странице
                                    </label>
                                    <select class="form-select" id="limit" name="limit">
                                        <option value="10" <?php echo (isset($search_params['limit']) && $search_params['limit'] == 10) ? 'selected' : ''; ?>>10</option>
                                        <option value="20" <?php echo (isset($search_params['limit']) && $search_params['limit'] == 20) ? 'selected' : ''; ?>>20</option>
                                        <option value="50" <?php echo (isset($search_params['limit']) && $search_params['limit'] == 50) ? 'selected' : ''; ?>>50</option>
                                        <option value="100" <?php echo (isset($search_params['limit']) && $search_params['limit'] == 100) ? 'selected' : ''; ?>>100</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-warning btn-lg w-100">
                                        <i class="bi bi-search"></i> Найти товары
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Результаты поиска -->
        <div class="row">
            <div class="col-12">
                <?php if (isset($search_results)): ?>
                    <!-- Статистика поиска -->
                    <?php if ($search_results['success'] && isset($search_results['products']) && count($search_results['products']) > 0): ?>
                        <div class="alert alert-info">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <strong><?php echo $search_results['total_count'] ?? count($search_results['products']); ?></strong> товаров найдено
                                </div>
                                <div class="col-md-6 text-md-end">
                                    Запрос: "<?php echo htmlspecialchars($search_query); ?>"
                                </div>
                            </div>
                        </div>

                        <!-- Результаты -->
                        <div class="row g-4">
                            <?php foreach ($search_results['products'] as $product): ?>
                                <div class="col-md-6 col-lg-4 col-xl-3 fade-in">
                                    <div class="card product-card h-100">
                                        <div class="card-body d-flex flex-column">
                                            <?php if (isset($product['match_score'])): ?>
                                                <div class="position-absolute top-0 end-0 m-2">
                                                    <span class="badge bg-success match-score">
                                                        <i class="bi bi-star-fill"></i> <?php echo $product['match_score']; ?>%
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                            <h5 class="card-title text-primary"><?php echo htmlspecialchars($product['name']); ?></h5>
                                            <div class="price-tag text-success mb-2">
                                                <?php echo number_format($product['price'], 2, '.', ' '); ?> руб.
                                            </div>
                                            <p class="card-text flex-grow-1 text-muted">
                                                <?php echo $product['description'] ? htmlspecialchars($product['description']) : '<em>Описание отсутствует</em>'; ?>
                                            </p>
                                            <div class="mt-auto">
                                                <small class="text-muted">
                                                    <i class="bi bi-calendar"></i> 
                                                    <?php echo $product['created_at'] ? date('d.m.Y', strtotime($product['created_at'])) : 'Не указано'; ?>
                                                </small>
                                            </div>
                                        </div>
                                        <div class="card-footer bg-transparent">
                                            <div class="d-grid gap-2">
                                                <a href="?view_product=<?php echo $product['id']; ?>" class="btn btn-outline-primary btn-sm">
                                                    <i class="bi bi-eye"></i> Подробнее
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Пагинация -->
                        <?php if (isset($search_results['pagination']) && $search_results['pagination']['total_pages'] > 1): ?>
                            <nav class="mt-5" aria-label="Навигация по страницам">
                                <ul class="pagination justify-content-center">
                                    <?php
                                    $current_page = $search_results['pagination']['page'];
                                    $total_pages = $search_results['pagination']['total_pages'];
                                    
                                    // Кнопка "Назад"
                                    if ($current_page > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($search_params, ['page' => $current_page - 1])); ?>">
                                                <i class="bi bi-chevron-left"></i>
                                            </a>
                                        </li>
                                    <?php endif; ?>

                                    <!-- Номера страниц -->
                                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                        <li class="page-item <?php echo $i == $current_page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($search_params, ['page' => $i])); ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>

                                    <!-- Кнопка "Вперед" -->
                                    <?php if ($current_page < $total_pages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($search_params, ['page' => $current_page + 1])); ?>">
                                                <i class="bi bi-chevron-right"></i>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        <?php endif; ?>

                    <?php elseif ($search_results['success'] && empty($search_results['products'])): ?>
                        <!-- Нет результатов -->
                        <div class="text-center py-5">
                            <div class="text-muted">
                                <i class="bi bi-inbox" style="font-size: 4rem;"></i>
                                <h4 class="mt-3">Товары не найдены</h4>
                                <p>Попробуйте изменить параметры поиска</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Ошибка API -->
                        <div class="alert alert-danger" role="alert">
                            <i class="bi bi-exclamation-triangle"></i>
                            <?php echo $search_results['error'] ?? 'Произошла ошибка при поиске товаров'; ?>
                        </div>
                    <?php endif; ?>

                <?php elseif (isset($popular_products) && $popular_products['success'] && !empty($popular_products['products'])): ?>
                    <!-- Популярные товары -->
                    <div class="row">
                        <div class="col-12">
                            <h4 class="text-center text-muted mb-4">
                                <i class="bi bi-star"></i> Популярные товары
                            </h4>
                        </div>
                    </div>
                    <div class="row g-4">
                        <?php foreach ($popular_products['products'] as $product): ?>
                            <div class="col-md-6 col-lg-4 col-xl-3">
                                <div class="card product-card h-100">
                                    <div class="card-body d-flex flex-column">
                                        <h5 class="card-title text-primary"><?php echo htmlspecialchars($product['name']); ?></h5>
                                        <div class="price-tag text-success mb-2">
                                            <?php echo number_format($product['price'], 2, '.', ' '); ?> руб.
                                        </div>
                                        <p class="card-text flex-grow-1 text-muted">
                                            <?php echo $product['description'] ? htmlspecialchars($product['description']) : '<em>Описание отсутствует</em>'; ?>
                                        </p>
                                        <div class="mt-auto">
                                            <small class="text-muted">
                                                <i class="bi bi-calendar"></i> 
                                                <?php echo $product['created_at'] ? date('d.m.Y', strtotime($product['created_at'])) : 'Не указано'; ?>
                                            </small>
                                        </div>
                                    </div>
                                    <div class="card-footer bg-transparent">
                                        <div class="d-grid gap-2">
                                            <a href="?view_product=<?php echo $product['id']; ?>" class="btn btn-outline-primary btn-sm">
                                                <i class="bi bi-eye"></i> Подробнее
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                <?php elseif (isset($popular_products) && !$popular_products['success']): ?>
                    <!-- Ошибка загрузки популярных товаров -->
                    <div class="alert alert-warning" role="alert">
                        <i class="bi bi-exclamation-triangle"></i>
                        <?php echo $popular_products['error'] ?? 'Не удалось загрузить товары'; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Модальное окно просмотра товара -->
    <?php if (isset($view_product) && $view_product['success']): ?>
        <div class="modal fade show" id="productModal" tabindex="-1" style="display: block; background: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><?php echo htmlspecialchars($view_product['product']['name']); ?></h5>
                        <a href="?" class="btn-close"></a>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-8">
                                <h4 class="text-success">
                                    <?php echo number_format($view_product['product']['price'], 2, '.', ' '); ?> руб.
                                </h4>
                                <?php if ($view_product['product']['description']): ?>
                                    <p class="lead"><?php echo htmlspecialchars($view_product['product']['description']); ?></p>
                                <?php else: ?>
                                    <p class="text-muted"><em>Описание отсутствует</em></p>
                                <?php endif; ?>
                                <div class="mt-4">
                                    <h6>Информация о товаре:</h6>
                                    <ul class="list-unstyled">
                                        <li><strong>ID:</strong> <?php echo $view_product['product']['id']; ?></li>
                                        <?php if ($view_product['product']['created_at']): ?>
                                            <li><strong>Добавлен:</strong> <?php echo date('d.m.Y H:i', strtotime($view_product['product']['created_at'])); ?></li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <a href="?" class="btn btn-secondary">Закрыть</a>
                    </div>
                </div>
            </div>
        </div>
    <?php elseif (isset($view_product) && !$view_product['success']): ?>
        <div class="modal fade show" id="productModal" tabindex="-1" style="display: block; background: rgba(0,0,0,0.5);">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Ошибка</h5>
                        <a href="?" class="btn-close"></a>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-danger">
                            <?php echo $view_product['error'] ?? 'Товар не найден'; ?>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <a href="?" class="btn btn-secondary">Закрыть</a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Закрытие модального окна при клике на фон
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('productModal');
            if (modal) {
                modal.addEventListener('click', function(e) {
                    if (e.target === this) {
                        window.location.href = '?';
                    }
                });
            }
        });
    </script>
</body>
</html>