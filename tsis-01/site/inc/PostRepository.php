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
    private const COLUMNS = 'id, status, published_at, title_kk, title_ru, title_en, body_kk, body_ru, body_en, created_at, updated_at';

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
     * Insert ($id null) or update a post. $data: status, published_at (UTC), title_xx, body_xx (already sanitized).
     * Returns the post id.
     */
    public function save(array $data, ?int $id = null): int
    {
        $params = [
            ':status' => $data['status'] === self::PUBLISHED ? self::PUBLISHED : self::DRAFT,
            ':published_at' => (string) $data['published_at'],
            ':updated_at' => utc_now(),
        ];
        foreach (I18n::LANGS as $code) {
            $params[':title_' . $code] = (string) ($data['title_' . $code] ?? '');
            $params[':body_' . $code] = (string) ($data['body_' . $code] ?? '');
        }

        if ($id === null) {
            $params[':created_at'] = utc_now();
            $stmt = $this->db->prepare(
                'INSERT INTO posts (status, published_at, title_kk, title_ru, title_en, body_kk, body_ru, body_en, created_at, updated_at) '
                . 'VALUES (:status, :published_at, :title_kk, :title_ru, :title_en, :body_kk, :body_ru, :body_en, :created_at, :updated_at)'
            );
            $stmt->execute($params);
            return (int) $this->db->lastInsertId();
        }

        $params[':id'] = $id;
        $stmt = $this->db->prepare(
            'UPDATE posts SET status = :status, published_at = :published_at, '
            . 'title_kk = :title_kk, title_ru = :title_ru, title_en = :title_en, '
            . 'body_kk = :body_kk, body_ru = :body_ru, body_en = :body_en, updated_at = :updated_at '
            . 'WHERE id = :id'
        );
        $stmt->execute($params);
        return $id;
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM posts WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    /**
     * FR-09: the language version to show. A version exists when it has a title or a text.
     * If the current language is missing, the first existing one in the order en, ru, kk is used.
     *
     * @return array{lang: string, title: string, body: string, fallback: bool, available: list<string>}
     */
    public static function version(array $post, string $lang): array
    {
        $available = [];
        foreach (I18n::FALLBACK_ORDER as $code) {
            if (trim((string) ($post['title_' . $code] ?? '')) !== '' || trim((string) ($post['body_' . $code] ?? '')) !== '') {
                $available[] = $code;
            }
        }
        $fallback = !in_array($lang, $available, true);
        $shown = $fallback ? ($available[0] ?? $lang) : $lang;
        return [
            'lang' => $shown,
            'title' => (string) ($post['title_' . $shown] ?? ''),
            'body' => (string) ($post['body_' . $shown] ?? ''),
            'fallback' => $fallback && $available !== [],
            'available' => $available,
        ];
    }

    /** "This post is only available in English." in the current language. */
    public static function fallbackNote(array $available): string
    {
        $names = array_map(static fn (string $code): string => t('lang.in.' . $code), $available);
        $last = array_pop($names);
        $list = $names === [] ? (string) $last : implode(', ', $names) . t('list.and') . $last;
        return t(count($available) > 1 ? 'post.only_in_many' : 'post.only_in_one', ['langs' => $list]);
    }
}
