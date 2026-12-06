<?php
/**
 * PostRepository: all SQL for the posts table (PDO prepared statements, works on MySQL and SQLite).
 */
declare(strict_types=1);
defined('BLOG_ROOT') || exit;

final class PostRepository
{
    public const DRAFT = 'draft';
    public const PUBLISHED = 'published';
    private const COLUMNS = 'id, status, published_at, body, created_at, updated_at';

    public function __construct(private PDO $db)
    {
    }

    public function countPublished(): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM posts WHERE status = :status');
        $stmt->execute([':status' => self::PUBLISHED]);
        return (int) $stmt->fetchColumn();
    }

    /** FR-01: published posts, newest first. */
    public function listPublished(int $limit, int $offset): array
    {
        $stmt = $this->db->prepare(
            'SELECT ' . self::COLUMNS . ' FROM posts WHERE status = :status '
            . 'ORDER BY published_at DESC, id DESC LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':status', self::PUBLISHED);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** A published post, or null (drafts give 404, FR-07 / AC-10). */
    public function findPublished(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT ' . self::COLUMNS . ' FROM posts WHERE id = :id AND status = :status');
        $stmt->execute([':id' => $id, ':status' => self::PUBLISHED]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** Any post, including drafts (admin only). */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT ' . self::COLUMNS . ' FROM posts WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function listAll(): array
    {
        $stmt = $this->db->prepare('SELECT ' . self::COLUMNS . ' FROM posts ORDER BY published_at DESC, id DESC');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Insert ($id null) or update a post. $body is already sanitized.
     * The time is never typed by the owner: published_at becomes "now" when the post is
     * published for the first time (a new post, or a draft that is published). After that it stays.
     * Returns the post id.
     */
    public function save(string $status, string $body, ?array $existing = null): int
    {
        $status = $status === self::PUBLISHED ? self::PUBLISHED : self::DRAFT;
        $now = utc_now();
        $firstPublish = $status === self::PUBLISHED
            && ($existing === null || $existing['status'] !== self::PUBLISHED);
        $publishedAt = $firstPublish || $existing === null ? $now : (string) $existing['published_at'];

        if ($existing === null) {
            $stmt = $this->db->prepare(
                'INSERT INTO posts (status, published_at, body, created_at, updated_at) '
                . 'VALUES (:status, :published_at, :body, :created_at, :updated_at)'
            );
            $stmt->execute([':status' => $status, ':published_at' => $publishedAt, ':body' => $body,
                ':created_at' => $now, ':updated_at' => $now]);
            return (int) $this->db->lastInsertId();
        }

        $id = (int) $existing['id'];
        $stmt = $this->db->prepare(
            'UPDATE posts SET status = :status, published_at = :published_at, body = :body, updated_at = :updated_at '
            . 'WHERE id = :id'
        );
        $stmt->execute([':status' => $status, ':published_at' => $publishedAt, ':body' => $body,
            ':updated_at' => $now, ':id' => $id]);
        return $id;
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM posts WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

}
