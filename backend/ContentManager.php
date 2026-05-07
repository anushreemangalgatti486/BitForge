<?php

require_once 'Database.php';
use StaySafeHub\Database;

/**
 * ContentManager
 * 
 * Manages educational content including articles and videos.
 * Provides CRUD operations for learning module content.
 * 
 * Requirements: 5.1, 5.2, 13.2, 13.3, 13.4, 13.5
 */
class ContentManager {
    private Database $db;
    
    /**
     * Constructor
     * 
     * @param Database $db Database connection instance
     */
    public function __construct(Database $db) {
        $this->db = $db;
    }
    
    /**
     * Add article
     * 
     * Creates a new educational article.
     * 
     * @param string $title Article title
     * @param string $content Article content
     * @param string $category Article category
     * @param int $createdBy User ID of creator (admin)
     * @return int Article ID of created article
     * @throws Exception If validation fails or database operation fails
     */
    public function addArticle(string $title, string $content, string $category, int $createdBy): int {
        if (empty($title)) {
            throw new Exception('Article title is required');
        }
        
        if (empty($content)) {
            throw new Exception('Article content is required');
        }
        
        if (empty($category)) {
            throw new Exception('Article category is required');
        }
        
        $sql = "INSERT INTO articles (title, content, category, created_by, created_at, updated_at) 
                VALUES (:title, :content, :category, :created_by, NOW(), NOW())";
        
        $params = [
            ':title' => $title,
            ':content' => $content,
            ':category' => $category,
            ':created_by' => $createdBy
        ];
        
        $this->db->execute($sql, $params);
        
        return (int) $this->db->getConnection()->lastInsertId();
    }
    
    /**
     * Update article
     * 
     * Updates an existing article.
     * 
     * @param int $id Article ID
     * @param string $title New article title
     * @param string $content New article content
     * @return bool True if updated successfully
     * @throws Exception If validation fails
     */
    public function updateArticle(int $id, string $title, string $content): bool {
        if (empty($title)) {
            throw new Exception('Article title is required');
        }
        
        if (empty($content)) {
            throw new Exception('Article content is required');
        }
        
        $sql = "UPDATE articles 
                SET title = :title, content = :content, updated_at = NOW() 
                WHERE article_id = :id";
        
        $params = [
            ':id' => $id,
            ':title' => $title,
            ':content' => $content
        ];
        
        $this->db->execute($sql, $params);
        
        return true;
    }
    
    /**
     * Get articles
     * 
     * Retrieves articles, optionally filtered by category.
     * 
     * @param string|null $category Category to filter by (optional)
     * @return array Array of article objects
     */
    public function getArticles(?string $category = null): array {
        if ($category !== null) {
            $sql = "SELECT article_id, title, content, category, created_by, created_at, updated_at 
                    FROM articles 
                    WHERE category = :category 
                    ORDER BY created_at DESC";
            $params = [':category' => $category];
            return $this->db->select($sql, $params);
        } else {
            $sql = "SELECT article_id, title, content, category, created_by, created_at, updated_at 
                    FROM articles 
                    ORDER BY created_at DESC";
            return $this->db->select($sql);
        }
    }
    
    /**
     * Get article by ID
     * 
     * Retrieves a specific article.
     * 
     * @param int $id Article ID
     * @return array|null Article object or null if not found
     */
    public function getArticleById(int $id): ?array {
        $sql = "SELECT article_id, title, content, category, created_by, created_at, updated_at 
                FROM articles 
                WHERE article_id = :id";
        
        $params = [':id' => $id];
        $result = $this->db->selectOne($sql, $params);
        
        return $result ?: null;
    }
    
    /**
     * Delete article
     * 
     * Deletes an article.
     * 
     * @param int $id Article ID
     * @return bool True if deleted successfully
     */
    public function deleteArticle(int $id): bool {
        $sql = "DELETE FROM articles WHERE article_id = :id";
        $params = [':id' => $id];
        
        $this->db->execute($sql, $params);
        
        return true;
    }
    
    /**
     * Add video
     * 
     * Creates a new educational video link.
     * 
     * @param string $title Video title
     * @param string $url Video URL (YouTube or other)
     * @param string $category Video category
     * @param int $createdBy User ID of creator (admin)
     * @return int Video ID of created video
     * @throws Exception If validation fails or database operation fails
     */
    public function addVideo(string $title, string $url, string $category, int $createdBy): int {
        if (empty($title)) {
            throw new Exception('Video title is required');
        }
        
        if (empty($url)) {
            throw new Exception('Video URL is required');
        }
        
        if (empty($category)) {
            throw new Exception('Video category is required');
        }
        
        // Basic URL validation
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            throw new Exception('Invalid video URL');
        }
        
        $sql = "INSERT INTO videos (title, url, category, created_by, created_at, updated_at) 
                VALUES (:title, :url, :category, :created_by, NOW(), NOW())";
        
        $params = [
            ':title' => $title,
            ':url' => $url,
            ':category' => $category,
            ':created_by' => $createdBy
        ];
        
        $this->db->execute($sql, $params);
        
        return (int) $this->db->getConnection()->lastInsertId();
    }
    
    /**
     * Update video
     * 
     * Updates an existing video.
     * 
     * @param int $id Video ID
     * @param string $title New video title
     * @param string $url New video URL
     * @return bool True if updated successfully
     * @throws Exception If validation fails
     */
    public function updateVideo(int $id, string $title, string $url): bool {
        if (empty($title)) {
            throw new Exception('Video title is required');
        }
        
        if (empty($url)) {
            throw new Exception('Video URL is required');
        }
        
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            throw new Exception('Invalid video URL');
        }
        
        $sql = "UPDATE videos 
                SET title = :title, url = :url, updated_at = NOW() 
                WHERE video_id = :id";
        
        $params = [
            ':id' => $id,
            ':title' => $title,
            ':url' => $url
        ];
        
        $this->db->execute($sql, $params);
        
        return true;
    }
    
    /**
     * Get videos
     * 
     * Retrieves videos, optionally filtered by category.
     * 
     * @param string|null $category Category to filter by (optional)
     * @return array Array of video objects
     */
    public function getVideos(?string $category = null): array {
        if ($category !== null) {
            $sql = "SELECT video_id, title, url, category, created_by, created_at, updated_at 
                    FROM videos 
                    WHERE category = :category 
                    ORDER BY created_at DESC";
            $params = [':category' => $category];
            return $this->db->select($sql, $params);
        } else {
            $sql = "SELECT video_id, title, url, category, created_by, created_at, updated_at 
                    FROM videos 
                    ORDER BY created_at DESC";
            return $this->db->select($sql);
        }
    }
    
    /**
     * Get video by ID
     * 
     * Retrieves a specific video.
     * 
     * @param int $id Video ID
     * @return array|null Video object or null if not found
     */
    public function getVideoById(int $id): ?array {
        $sql = "SELECT video_id, title, url, category, created_by, created_at, updated_at 
                FROM videos 
                WHERE video_id = :id";
        
        $params = [':id' => $id];
        $result = $this->db->selectOne($sql, $params);
        
        return $result ?: null;
    }
    
    /**
     * Delete video
     * 
     * Deletes a video.
     * 
     * @param int $id Video ID
     * @return bool True if deleted successfully
     */
    public function deleteVideo(int $id): bool {
        $sql = "DELETE FROM videos WHERE video_id = :id";
        $params = [':id' => $id];
        
        $this->db->execute($sql, $params);
        
        return true;
    }
    
    /**
     * Get all categories
     * 
     * Retrieves unique categories from both articles and videos.
     * 
     * @return array Array of category names
     */
    public function getAllCategories(): array {
        $sql = "SELECT DISTINCT category FROM articles 
                UNION 
                SELECT DISTINCT category FROM videos 
                ORDER BY category";
        
        $results = $this->db->select($sql);
        
        return array_column($results, 'category');
    }
}
