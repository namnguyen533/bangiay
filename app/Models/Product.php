<?php

namespace App\Models;

use App\Core\BaseModel;

class Product extends BaseModel
{
    /**
     * Lấy danh sách sản phẩm hiển thị ra trang chủ / cửa hàng
     */
    public function getList(array $filters = [], int $limit = 12, int $offset = 0): array
    {
        $where = ["p.status = 'active'"];
        $params = [];

        if (!empty($filters['category_id'])) {
            $this->appendCategoryFilter($where, $params, (int)$filters['category_id']);
        }

        if (!empty($filters['brand_id'])) {
            $where[] = "p.brand_id = :brand_id";
            $params['brand_id'] = $filters['brand_id'];
        }

        if (!empty($filters['keyword'])) {
            $where[] = "(p.name LIKE :kw_name OR b.name LIKE :kw_brand OR EXISTS (SELECT 1 FROM product_variants pv_sku WHERE pv_sku.product_id = p.id AND pv_sku.sku LIKE :kw_sku))";
            $params['kw_name'] = '%' . $filters['keyword'] . '%';
            $params['kw_brand'] = '%' . $filters['keyword'] . '%';
            $params['kw_sku'] = '%' . $filters['keyword'] . '%';
        }

        if (isset($filters['min_price']) && is_numeric($filters['min_price']) && (float)$filters['min_price'] > 0) {
            $where[] = "EXISTS (SELECT 1 FROM product_variants pv_min WHERE pv_min.product_id = p.id AND pv_min.status = 'active' AND COALESCE(pv_min.sale_price, pv_min.price) >= :min_price)";
            $params['min_price'] = (float)$filters['min_price'];
        }

        if (isset($filters['max_price']) && is_numeric($filters['max_price']) && (float)$filters['max_price'] > 0) {
            $where[] = "EXISTS (SELECT 1 FROM product_variants pv_max WHERE pv_max.product_id = p.id AND pv_max.status = 'active' AND COALESCE(pv_max.sale_price, pv_max.price) <= :max_price)";
            $params['max_price'] = (float)$filters['max_price'];
        }

        if (!empty($filters['size'])) {
            $where[] = "EXISTS (SELECT 1 FROM product_variants pv_sz WHERE pv_sz.product_id = p.id AND pv_sz.status = 'active' AND pv_sz.size = :filter_size)";
            $params['filter_size'] = $filters['size'];
        }

        $orderBy = "p.id DESC";
        if (!empty($filters['sort'])) {
            switch ($filters['sort']) {
                case 'price_asc':
                    $orderBy = "effective_price ASC, p.id DESC";
                    break;
                case 'price_desc':
                    $orderBy = "effective_price DESC, p.id DESC";
                    break;
                case 'name_asc':
                    $orderBy = "p.name ASC";
                    break;
                case 'popular':
                case 'bestseller':
                    $orderBy = "total_stock DESC, p.id DESC";
                    break;
                default:
                    $orderBy = "p.id DESC";
            }
        }

        $whereClause = implode(' AND ', $where);

        $sql = "SELECT 
                    p.id, p.name, p.slug, p.description, p.brand_id,
                    MAX(p.model_3d_path) AS model_3d_path,
                    MAX(b.name) AS brand_name,
                    MAX(c.name) AS category_name,
                    MAX(pi.image_url) AS image_url,
                    MIN(pv.price) AS min_price,
                    MIN(pv.sale_price) AS min_sale_price,
                    MIN(COALESCE(pv.sale_price, pv.price)) AS effective_price,
                    SUM(pv.stock_quantity) AS total_stock
                FROM products p
                LEFT JOIN brands b ON p.brand_id = b.id
                LEFT JOIN product_categories pc ON p.id = pc.product_id
                LEFT JOIN categories c ON pc.category_id = c.id
                LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                LEFT JOIN product_variants pv ON p.id = pv.product_id AND pv.status = 'active'
                WHERE {$whereClause}
                GROUP BY p.id, p.name, p.slug, p.description, p.brand_id
                ORDER BY {$orderBy}
                LIMIT {$limit} OFFSET {$offset}";

        return $this->fetchAll($sql, $params);
    }

    public function countFiltered(array $filters = []): int
    {
        $where = ["p.status = 'active'"];
        $params = [];

        if (!empty($filters['category_id'])) {
            $this->appendCategoryFilter($where, $params, (int)$filters['category_id']);
        }

        if (!empty($filters['brand_id'])) {
            $where[] = "p.brand_id = :brand_id";
            $params['brand_id'] = $filters['brand_id'];
        }

        if (!empty($filters['keyword'])) {
            $where[] = "(p.name LIKE :kw_name OR b.name LIKE :kw_brand OR EXISTS (SELECT 1 FROM product_variants pv_sku WHERE pv_sku.product_id = p.id AND pv_sku.sku LIKE :kw_sku))";
            $params['kw_name'] = '%' . $filters['keyword'] . '%';
            $params['kw_brand'] = '%' . $filters['keyword'] . '%';
            $params['kw_sku'] = '%' . $filters['keyword'] . '%';
        }

        if (isset($filters['min_price']) && is_numeric($filters['min_price']) && (float)$filters['min_price'] > 0) {
            $where[] = "EXISTS (SELECT 1 FROM product_variants pv_min WHERE pv_min.product_id = p.id AND pv_min.status = 'active' AND COALESCE(pv_min.sale_price, pv_min.price) >= :min_price)";
            $params['min_price'] = (float)$filters['min_price'];
        }

        if (isset($filters['max_price']) && is_numeric($filters['max_price']) && (float)$filters['max_price'] > 0) {
            $where[] = "EXISTS (SELECT 1 FROM product_variants pv_max WHERE pv_max.product_id = p.id AND pv_max.status = 'active' AND COALESCE(pv_max.sale_price, pv_max.price) <= :max_price)";
            $params['max_price'] = (float)$filters['max_price'];
        }

        if (!empty($filters['size'])) {
            $where[] = "EXISTS (SELECT 1 FROM product_variants pv_sz WHERE pv_sz.product_id = p.id AND pv_sz.status = 'active' AND pv_sz.size = :filter_size)";
            $params['filter_size'] = $filters['size'];
        }

        $whereClause = implode(' AND ', $where);

        $sql = "SELECT COUNT(DISTINCT p.id)
                FROM products p
                LEFT JOIN brands b ON p.brand_id = b.id
                LEFT JOIN product_categories pc ON p.id = pc.product_id
                WHERE {$whereClause}";

        return (int)$this->fetchColumn($sql, $params);
    }

    public function getSearchSuggestions(string $keyword, int $limit = 6): array
    {
        $sql = "SELECT p.id, p.name, p.slug, b.name AS brand_name,
                       (SELECT pi.image_url FROM product_images pi WHERE pi.product_id = p.id AND pi.is_primary = 1 ORDER BY pi.sort_order, pi.id LIMIT 1) AS image_url,
                       (SELECT pv.sku FROM product_variants pv WHERE pv.product_id = p.id AND pv.sku LIKE :kw_sku LIMIT 1) AS matched_sku,
                       (SELECT MIN(pv.price) FROM product_variants pv WHERE pv.product_id = p.id AND pv.status = 'active') AS min_price,
                       (SELECT MIN(pv.sale_price) FROM product_variants pv WHERE pv.product_id = p.id AND pv.status = 'active') AS min_sale_price
                FROM products p
                LEFT JOIN brands b ON p.brand_id = b.id
                WHERE p.status = 'active'
                  AND (p.name LIKE :kw_name
                       OR b.name LIKE :kw_brand
                       OR EXISTS (SELECT 1 FROM product_variants pv2 WHERE pv2.product_id = p.id AND pv2.sku LIKE :kw_sku2))
                ORDER BY p.id DESC
                LIMIT {$limit}";

        return $this->fetchAll($sql, [
            'kw_name' => '%' . $keyword . '%',
            'kw_brand' => '%' . $keyword . '%',
            'kw_sku' => '%' . $keyword . '%',
            'kw_sku2' => '%' . $keyword . '%'
        ]);
    }

    /**
     * Lấy chi tiết sản phẩm kèm thông tin hãng, ảnh, biến thể
     */
    public function getDetail(int $id): ?array
    {
        $sql = "SELECT p.*, b.name AS brand_name,
                    (SELECT c.id FROM product_categories pc
                     JOIN categories c ON c.id = pc.category_id
                     WHERE pc.product_id = p.id ORDER BY c.name LIMIT 1) AS category_id,
                    (SELECT c.name FROM product_categories pc
                     JOIN categories c ON c.id = pc.category_id
                     WHERE pc.product_id = p.id ORDER BY c.name LIMIT 1) AS category_name,
                    (SELECT pi.image_url FROM product_images pi
                     WHERE pi.product_id = p.id AND pi.is_primary = 1 ORDER BY pi.sort_order, pi.id LIMIT 1) AS image_url,
                    (SELECT pi.alt_text FROM product_images pi
                     WHERE pi.product_id = p.id AND pi.is_primary = 1 ORDER BY pi.sort_order, pi.id LIMIT 1) AS image_alt_text
                FROM products p
                LEFT JOIN brands b ON p.brand_id = b.id
                WHERE p.id = :id";

        $product = $this->fetch($sql, ['id' => $id]);
        if (!$product) {
            return null;
        }

        // Lấy danh sách ảnh phụ
        $sqlImages = "SELECT * FROM product_images WHERE product_id = :product_id ORDER BY is_primary DESC, sort_order ASC, id ASC";
        $product['images'] = $this->fetchAll($sqlImages, ['product_id' => $id]);

        $rotationVideo = $this->fetch(
            'SELECT video_path FROM product_rotation_videos WHERE product_id = :product_id',
            ['product_id' => $id]
        );
        $product['rotation_video_path'] = $rotationVideo['video_path'] ?? null;

        // Lấy các biến thể (size, color, price, sale_price, stock)
        $sqlVariants = "SELECT * FROM product_variants WHERE product_id = :product_id AND status = 'active' ORDER BY size ASC";
        $product['variants'] = $this->fetchAll($sqlVariants, ['product_id' => $id]);

        return $product;
    }

    public function replaceRotationVideo(int $productId, string $videoPath): ?string
    {
        $existing = $this->fetch(
            'SELECT video_path FROM product_rotation_videos WHERE product_id = :product_id',
            ['product_id' => $productId]
        );

        if ($existing) {
            $this->update(
                'product_rotation_videos',
                ['video_path' => $videoPath],
                'product_id = :product_id',
                ['product_id' => $productId]
            );
            return $existing['video_path'];
        }

        $this->insert('product_rotation_videos', [
            'product_id' => $productId,
            'video_path' => $videoPath,
        ]);
        return null;
    }

    public function removeRotationVideo(int $productId): ?string
    {
        $existing = $this->fetch(
            'SELECT video_path FROM product_rotation_videos WHERE product_id = :product_id',
            ['product_id' => $productId]
        );
        if (!$existing) {
            return null;
        }

        $this->delete('product_rotation_videos', 'product_id = :product_id', ['product_id' => $productId]);
        return $existing['video_path'];
    }

    /**
     * Gắn (hoặc gỡ khi $modelPath = null) mô hình 3D cho sản phẩm.
     * Trả về đường dẫn file cũ để xóa sau khi lưu thành công.
     */
    public function setModel3d(int $productId, ?string $modelPath): ?string
    {
        $oldPath = $this->fetchColumn('SELECT model_3d_path FROM products WHERE id = :id', ['id' => $productId]);
        $this->update('products', ['model_3d_path' => $modelPath], 'id = :id', ['id' => $productId]);

        return is_string($oldPath) && $oldPath !== '' && $oldPath !== $modelPath ? $oldPath : null;
    }

    /**
     * Sản phẩm liên quan cùng danh mục
     */
    public function getRelatedProducts(int $productId, int $limit = 4): array
    {
        $limit = max(1, min(12, $limit));

        // Thông tin sản phẩm đang xem: thương hiệu và giá bán thấp nhất
        $current = $this->fetch(
            "SELECT p.brand_id, MIN(COALESCE(NULLIF(pv.sale_price, 0), pv.price)) AS price
             FROM products p
             LEFT JOIN product_variants pv ON pv.product_id = p.id AND pv.status = 'active'
             WHERE p.id = :id
             GROUP BY p.id, p.brand_id",
            ['id' => $productId]
        );
        if (!$current) {
            return [];
        }

        $brandId = (int)($current['brand_id'] ?? 0);
        $price = (float)($current['price'] ?? 0);

        /*
         * Gợi ý thông minh: chấm điểm từng sản phẩm còn hàng rồi lấy điểm cao nhất
         *   + 4 điểm / đơn hàng có mua kèm sản phẩm đang xem ("thường được mua cùng", tối đa 5 đơn)
         *   + 3 điểm / danh mục trùng nhau
         *   + 2 điểm nếu cùng thương hiệu
         *   + 2 điểm nếu giá chênh <= 30% (1 điểm nếu <= 50%)
         *   + điểm nhỏ theo số lượng đã bán (để sản phẩm bán chạy lên trước khi hòa điểm)
         * Sản phẩm hết hàng hoặc đã ẩn không được gợi ý.
         */
        $sql = "SELECT
                    p.id, p.name, p.slug,
                    b.name AS brand_name,
                    img.image_url,
                    pr.min_price, pr.min_sale_price,
                    COALESCE(sc.shared_categories, 0) AS shared_categories,
                    (p.brand_id = :brand_a) AS same_brand,
                    (:price_a > 0 AND ABS(pr.effective_price - :price_b) <= :price_c * 0.3) AS similar_price,
                    COALESCE(cb.together_count, 0) AS together_count,
                    COALESCE(sold.sold_qty, 0) AS sold_qty,
                    (
                        LEAST(COALESCE(cb.together_count, 0), 5) * 4
                        + COALESCE(sc.shared_categories, 0) * 3
                        + IF(p.brand_id = :brand_b, 2, 0)
                        + CASE
                            WHEN :price_d > 0 AND ABS(pr.effective_price - :price_e) <= :price_f * 0.3 THEN 2
                            WHEN :price_g > 0 AND ABS(pr.effective_price - :price_h) <= :price_i * 0.5 THEN 1
                            ELSE 0
                          END
                        + LEAST(COALESCE(sold.sold_qty, 0), 50) * 0.02
                    ) AS score
                FROM products p
                JOIN (
                    SELECT product_id,
                           MIN(price) AS min_price,
                           MIN(NULLIF(sale_price, 0)) AS min_sale_price,
                           MIN(COALESCE(NULLIF(sale_price, 0), price)) AS effective_price,
                           SUM(stock_quantity) AS stock
                    FROM product_variants
                    WHERE status = 'active'
                    GROUP BY product_id
                ) pr ON pr.product_id = p.id AND pr.stock > 0
                LEFT JOIN brands b ON b.id = p.brand_id
                LEFT JOIN (
                    SELECT product_id, MAX(image_url) AS image_url
                    FROM product_images
                    WHERE is_primary = 1
                    GROUP BY product_id
                ) img ON img.product_id = p.id
                LEFT JOIN (
                    SELECT pc.product_id, COUNT(*) AS shared_categories
                    FROM product_categories pc
                    JOIN product_categories mine ON mine.category_id = pc.category_id AND mine.product_id = :pid_a
                    GROUP BY pc.product_id
                ) sc ON sc.product_id = p.id
                LEFT JOIN (
                    SELECT pv2.product_id, COUNT(DISTINCT oi1.order_id) AS together_count
                    FROM order_items oi1
                    JOIN product_variants pv1 ON pv1.id = oi1.variant_id AND pv1.product_id = :pid_b
                    JOIN orders o ON o.id = oi1.order_id AND o.order_status NOT IN ('cancelled', 'returned')
                    JOIN order_items oi2 ON oi2.order_id = oi1.order_id
                    JOIN product_variants pv2 ON pv2.id = oi2.variant_id
                    GROUP BY pv2.product_id
                ) cb ON cb.product_id = p.id
                LEFT JOIN (
                    SELECT pv.product_id, SUM(oi.quantity) AS sold_qty
                    FROM order_items oi
                    JOIN product_variants pv ON pv.id = oi.variant_id
                    JOIN orders o ON o.id = oi.order_id AND o.order_status NOT IN ('cancelled', 'returned')
                    GROUP BY pv.product_id
                ) sold ON sold.product_id = p.id
                WHERE p.id <> :pid_c AND p.status = 'active'
                ORDER BY score DESC, sold_qty DESC, p.id DESC
                LIMIT {$limit}";

        $params = ['brand_a' => $brandId, 'brand_b' => $brandId, 'pid_a' => $productId, 'pid_b' => $productId, 'pid_c' => $productId];
        foreach (['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i'] as $suffix) {
            $params['price_' . $suffix] = $price;
        }

        $products = $this->fetchAll($sql, $params);

        // Lý do gợi ý hiển thị trên thẻ sản phẩm
        foreach ($products as &$item) {
            $item['suggest_reason'] = match (true) {
                (int)$item['together_count'] > 0 => 'Thường được mua cùng',
                (int)$item['same_brand'] === 1 && (int)$item['shared_categories'] > 0 => 'Cùng thương hiệu & phong cách',
                (int)$item['same_brand'] === 1 => 'Cùng thương hiệu',
                (int)$item['shared_categories'] > 0 && (int)$item['similar_price'] === 1 => 'Cùng phân khúc giá',
                (int)$item['shared_categories'] > 0 => 'Cùng danh mục',
                (int)$item['similar_price'] === 1 => 'Cùng tầm giá',
                default => 'Đang bán chạy',
            };
        }
        unset($item);

        return $products;
    }

    /**
     * Quản trị: Lấy tất cả sản phẩm
     */
    public function getAllForAdmin(): array
    {
        $sql = "SELECT 
                    p.id, p.brand_id, p.name, p.slug, p.description, p.status, p.created_at, p.updated_at,
                    b.name AS brand_name,
                    (SELECT GROUP_CONCAT(DISTINCT c.name ORDER BY c.name SEPARATOR ', ')
                     FROM product_categories pc JOIN categories c ON c.id = pc.category_id
                     WHERE pc.product_id = p.id) AS category_name,
                    (SELECT pi.image_url FROM product_images pi
                     WHERE pi.product_id = p.id AND pi.is_primary = 1 ORDER BY pi.sort_order, pi.id LIMIT 1) AS image_url,
                    COALESCE((SELECT MIN(pv.price) FROM product_variants pv WHERE pv.product_id = p.id AND pv.status = 'active'), 0) AS min_price,
                    COALESCE((SELECT MAX(pv.price) FROM product_variants pv WHERE pv.product_id = p.id AND pv.status = 'active'), 0) AS max_price,
                    COALESCE((SELECT SUM(pv.stock_quantity) FROM product_variants pv WHERE pv.product_id = p.id AND pv.status = 'active'), 0) AS total_stock,
                    (SELECT COUNT(*) FROM product_variants pv WHERE pv.product_id = p.id AND pv.status = 'active') AS variant_count
                FROM products p
                LEFT JOIN brands b ON p.brand_id = b.id
                ORDER BY p.id DESC";

        return $this->fetchAll($sql);
    }

    public function createProduct(array $data, ?int $categoryId = null, $imageUrls = null, ?string $imageColor = null): int
    {
        $productId = $this->insert('products', $data);

        if ($categoryId) {
            $this->insert('product_categories', [
                'product_id' => $productId,
                'category_id' => $categoryId
            ]);
        }

        if (is_string($imageUrls)) {
            $imageUrls = $imageUrls !== '' ? [$imageUrls] : [];
        }

        if (!is_array($imageUrls) || empty($imageUrls)) {
            $imageUrls = ['uploads/products/no-product-image.svg'];
        }

        foreach (array_values(array_unique($imageUrls)) as $index => $imageUrl) {
            $this->insert('product_images', [
                'product_id' => $productId,
                'image_url' => $imageUrl,
                'alt_text' => $data['name'],
                'color' => $imageColor !== '' ? $imageColor : null,
                'sort_order' => $index + 1,
                'is_primary' => $index === 0 ? 1 : 0
            ]);
        }

        return $productId;
    }

    public function addImages(int $productId, array $imagePaths, ?string $color = null): void
    {
        foreach ($imagePaths as $path) {
            $this->insert('product_images', [
                'product_id' => $productId,
                'image_url' => $path,
                'alt_text' => null,
                'color' => $color !== '' ? $color : null,
                'sort_order' => 0,
                'is_primary' => 0,
            ]);
        }

        if ($imagePaths) {
            $this->query(
                'DELETE FROM product_images
                 WHERE product_id = :product_id AND image_url = :placeholder',
                [
                    'product_id' => $productId,
                    'placeholder' => 'uploads/products/no-product-image.svg',
                ]
            );
            $this->query(
                'UPDATE product_images SET is_primary = 0 WHERE product_id = :product_id',
                ['product_id' => $productId]
            );
            $this->query(
                'UPDATE product_images SET is_primary = 1
                 WHERE product_id = :product_id ORDER BY id DESC LIMIT 1',
                ['product_id' => $productId]
            );
        }
    }

    public function removeImage(int $productId, int $imageId): ?string
    {
        $image = $this->fetch(
            'SELECT image_url FROM product_images WHERE id = :id AND product_id = :product_id',
            ['id' => $imageId, 'product_id' => $productId]
        );
        if (!$image) {
            return null;
        }

        $this->delete('product_images', 'id = :id AND product_id = :product_id', [
            'id' => $imageId,
            'product_id' => $productId,
        ]);
        $this->query(
            'UPDATE product_images SET is_primary = 1
             WHERE product_id = :product_id ORDER BY sort_order, id LIMIT 1',
            ['product_id' => $productId]
        );

        return $image['image_url'];
    }

    public function updateImageColor(int $productId, int $imageId, ?string $color): bool
    {
        $image = $this->fetch(
            'SELECT id FROM product_images WHERE id = :id AND product_id = :product_id',
            ['id' => $imageId, 'product_id' => $productId]
        );
        if (!$image) {
            return false;
        }
        return $this->update(
            'product_images',
            ['color' => $color !== '' ? $color : null],
            'id = :id',
            ['id' => $imageId]
        );
    }

    public function updateProduct(int $id, array $data, ?int $categoryId = null): bool
    {
        $this->update('products', $data, 'id = :id', ['id' => $id]);

        $this->delete('product_categories', 'product_id = :id', ['id' => $id]);
        if ($categoryId !== null) {
            $this->insert('product_categories', [
                'product_id' => $id,
                'category_id' => $categoryId
            ]);
        }

        return true;
    }

    public function deleteProduct(int $id): bool
    {
        $this->update('product_variants', ['status' => 'inactive'], 'product_id = :id', ['id' => $id]);
        return $this->update('products', ['status' => 'inactive'], 'id = :id', ['id' => $id]);
    }

    private function appendCategoryFilter(array &$where, array &$params, int $categoryId): void
    {
        $categoryIds = (new Category())->getDescendantIds($categoryId, true);
        $placeholders = [];
        foreach ($categoryIds as $index => $id) {
            $key = 'category_' . $index;
            $placeholders[] = ':' . $key;
            $params[$key] = $id;
        }
        if ($placeholders) {
            $where[] = 'pc.category_id IN (' . implode(', ', $placeholders) . ')';
        }
    }
}
