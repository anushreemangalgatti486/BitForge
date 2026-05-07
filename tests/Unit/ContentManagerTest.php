<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../backend/ContentManager.php';
require_once __DIR__ . '/../../backend/Database.php';

/**
 * Unit tests for ContentManager
 * 
 * Tests article and video CRUD operations and category filtering.
 * Requirements: 5.1, 5.2, 13.2-13.5
 */
class ContentManagerTest extends TestCase {
    private $db;
    private $contentManager;
    
    protected function setUp(): void {
        $this->db = $this->createMock(Database::class);
        $this->contentManager = new ContentManager($this->db);
    }
    
    /**
     * Test add article successfully
     */
    public function testAddArticle(): void {
        $title = 'Understanding Phishing Attacks';
        $content = 'Phishing is a type of cyber attack...';
        $category = 'phishing';
        $createdBy = 1;
        
        $mockPdo = $this->createMock(PDO::class);
        $mockPdo->expects($this->once())
            ->method('lastInsertId')
            ->willReturn('10');
        
        $this->db->expects($this->once())
            ->method('execute')
            ->willReturn(true);
        
        $this->db->expects($this->once())
            ->method('getConnection')
            ->willReturn($mockPdo);
        
        $articleId = $this->contentManager->addArticle($title, $content, $category, $createdBy);
        
        $this->assertEquals(10, $articleId);
    }
    
    /**
     * Test add article with empty title fails
     */
    public function testAddArticleWithEmptyTitleFails(): void {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Article title is required');
        
        $this->contentManager->addArticle('', 'Content', 'category', 1);
    }
    
    /**
     * Test update article successfully
     */
    public function testUpdateArticle(): void {
        $id = 5;
        $title = 'Updated Title';
        $content = 'Updated content';
        
        $this->db->expects($this->once())
            ->method('execute')
            ->willReturn(true);
        
        $result = $this->contentManager->updateArticle($id, $title, $content);
        
        $this->assertTrue($result);
    }
    
    /**
     * Test get articles without category filter
     */
    public function testGetArticlesWithoutFilter(): void {
        $expectedArticles = [
            [
                'article_id' => 1,
                'title' => 'Article 1',
                'content' => 'Content 1',
                'category' => 'phishing'
            ],
            [
                'article_id' => 2,
                'title' => 'Article 2',
                'content' => 'Content 2',
                'category' => 'otp_scam'
            ]
        ];
        
        $this->db->expects($this->once())
            ->method('fetchAll')
            ->willReturn($expectedArticles);
        
        $articles = $this->contentManager->getArticles();
        
        $this->assertCount(2, $articles);
        $this->assertEquals($expectedArticles, $articles);
    }
    
    /**
     * Test get articles with category filter
     */
    public function testGetArticlesWithCategoryFilter(): void {
        $category = 'phishing';
        $expectedArticles = [
            [
                'article_id' => 1,
                'title' => 'Phishing Article',
                'content' => 'Content about phishing',
                'category' => 'phishing'
            ]
        ];
        
        $this->db->expects($this->once())
            ->method('fetchAll')
            ->with(
                $this->anything(),
                $this->equalTo([':category' => $category])
            )
            ->willReturn($expectedArticles);
        
        $articles = $this->contentManager->getArticles($category);
        
        $this->assertCount(1, $articles);
        $this->assertEquals('phishing', $articles[0]['category']);
    }
    
    /**
     * Test add video successfully
     */
    public function testAddVideo(): void {
        $title = 'Cyber Security Basics';
        $url = 'https://www.youtube.com/watch?v=example';
        $category = 'general';
        $createdBy = 1;
        
        $mockPdo = $this->createMock(PDO::class);
        $mockPdo->expects($this->once())
            ->method('lastInsertId')
            ->willReturn('20');
        
        $this->db->expects($this->once())
            ->method('execute')
            ->willReturn(true);
        
        $this->db->expects($this->once())
            ->method('getConnection')
            ->willReturn($mockPdo);
        
        $videoId = $this->contentManager->addVideo($title, $url, $category, $createdBy);
        
        $this->assertEquals(20, $videoId);
    }
    
    /**
     * Test add video with invalid URL fails
     */
    public function testAddVideoWithInvalidUrlFails(): void {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Invalid video URL');
        
        $this->contentManager->addVideo('Title', 'not-a-valid-url', 'category', 1);
    }
    
    /**
     * Test update video successfully
     */
    public function testUpdateVideo(): void {
        $id = 10;
        $title = 'Updated Video Title';
        $url = 'https://www.youtube.com/watch?v=updated';
        
        $this->db->expects($this->once())
            ->method('execute')
            ->willReturn(true);
        
        $result = $this->contentManager->updateVideo($id, $title, $url);
        
        $this->assertTrue($result);
    }
    
    /**
     * Test get videos without category filter
     */
    public function testGetVideosWithoutFilter(): void {
        $expectedVideos = [
            [
                'video_id' => 1,
                'title' => 'Video 1',
                'url' => 'https://example.com/video1',
                'category' => 'phishing'
            ],
            [
                'video_id' => 2,
                'title' => 'Video 2',
                'url' => 'https://example.com/video2',
                'category' => 'general'
            ]
        ];
        
        $this->db->expects($this->once())
            ->method('fetchAll')
            ->willReturn($expectedVideos);
        
        $videos = $this->contentManager->getVideos();
        
        $this->assertCount(2, $videos);
        $this->assertEquals($expectedVideos, $videos);
    }
    
    /**
     * Test get videos with category filter
     */
    public function testGetVideosWithCategoryFilter(): void {
        $category = 'phishing';
        $expectedVideos = [
            [
                'video_id' => 1,
                'title' => 'Phishing Video',
                'url' => 'https://example.com/phishing',
                'category' => 'phishing'
            ]
        ];
        
        $this->db->expects($this->once())
            ->method('fetchAll')
            ->with(
                $this->anything(),
                $this->equalTo([':category' => $category])
            )
            ->willReturn($expectedVideos);
        
        $videos = $this->contentManager->getVideos($category);
        
        $this->assertCount(1, $videos);
        $this->assertEquals('phishing', $videos[0]['category']);
    }
    
    /**
     * Test delete article
     */
    public function testDeleteArticle(): void {
        $id = 5;
        
        $this->db->expects($this->once())
            ->method('execute')
            ->willReturn(true);
        
        $result = $this->contentManager->deleteArticle($id);
        
        $this->assertTrue($result);
    }
    
    /**
     * Test delete video
     */
    public function testDeleteVideo(): void {
        $id = 10;
        
        $this->db->expects($this->once())
            ->method('execute')
            ->willReturn(true);
        
        $result = $this->contentManager->deleteVideo($id);
        
        $this->assertTrue($result);
    }
    
    /**
     * Test get all categories
     */
    public function testGetAllCategories(): void {
        $expectedCategories = [
            ['category' => 'phishing'],
            ['category' => 'otp_scam'],
            ['category' => 'fake_job']
        ];
        
        $this->db->expects($this->once())
            ->method('fetchAll')
            ->willReturn($expectedCategories);
        
        $categories = $this->contentManager->getAllCategories();
        
        $this->assertCount(3, $categories);
        $this->assertEquals(['phishing', 'otp_scam', 'fake_job'], $categories);
    }
}
