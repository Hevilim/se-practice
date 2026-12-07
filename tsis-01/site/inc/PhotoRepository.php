<?php
/**
 * PhotoRepository: all SQL for the gallery (photos table) and the avatar setting (settings table).
 * PDO prepared statements only, works on MySQL and SQLite. The image files are handled by ImageStore.
 */
declare(strict_types=1);
defined('BLOG_ROOT') || exit;

final class PhotoRepository
{
    public const PLACE_MAX = 100;
    private const COLUMNS = 'id, file, thumb, width, height, place, published_at, created_at';
    private const AVATAR = 'avatar_photo_id';
    /** Gallery order: newest first. "Previous" on the photo page is the newer photo. */
    private const ORDER = 'ORDER BY published_at DESC, id DESC';

    public function __construct(private PDO $db)
    {
    }

    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM photos')->fetchColumn();
    }

    public function list(int $limit, int $offset): array
    {
        $stmt = $this->db->prepare('SELECT ' . self::COLUMNS . ' FROM photos ' . self::ORDER . ' LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function listAll(): array
    {
        $stmt = $this->db->prepare('SELECT ' . self::COLUMNS . ' FROM photos ' . self::ORDER);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT ' . self::COLUMNS . ' FROM photos WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** The newer photo (shown before $photo in the gallery), or null. */
    public function newer(array $photo): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT ' . self::COLUMNS . ' FROM photos WHERE published_at > :at OR (published_at = :at2 AND id > :id) '
            . 'ORDER BY published_at ASC, id ASC LIMIT 1'
        );
        $stmt->execute([':at' => $photo['published_at'], ':at2' => $photo['published_at'], ':id' => (int) $photo['id']]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** The older photo (shown after $photo in the gallery), or null. */
    public function older(array $photo): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT ' . self::COLUMNS . ' FROM photos WHERE published_at < :at OR (published_at = :at2 AND id < :id) '
            . self::ORDER . ' LIMIT 1'
        );
        $stmt->execute([':at' => $photo['published_at'], ':at2' => $photo['published_at'], ':id' => (int) $photo['id']]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** Position of $photo in the gallery, starting at 1. */
    public function position(array $photo): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM photos WHERE published_at > :at OR (published_at = :at2 AND id > :id)'
        );
        $stmt->execute([':at' => $photo['published_at'], ':at2' => $photo['published_at'], ':id' => (int) $photo['id']]);
        return (int) $stmt->fetchColumn() + 1;
    }

    /** $image comes from ImageStore::save(). Returns the new id. */
    public function create(array $image, string $place, string $publishedAt): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO photos (file, thumb, width, height, place, published_at, created_at) '
            . 'VALUES (:file, :thumb, :width, :height, :place, :published_at, :created_at)'
        );
        $stmt->execute([
            ':file' => $image['file'], ':thumb' => $image['thumb'],
            ':width' => (int) $image['width'], ':height' => (int) $image['height'],
            ':place' => $place, ':published_at' => $publishedAt, ':created_at' => utc_now(),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $place, string $publishedAt): void
    {
        $stmt = $this->db->prepare('UPDATE photos SET place = :place, published_at = :published_at WHERE id = :id');
        $stmt->execute([':place' => $place, ':published_at' => $publishedAt, ':id' => $id]);
    }

    public function delete(int $id): void
    {
        if ($this->avatarId() === $id) {
            $this->setAvatar(null);
        }
        $stmt = $this->db->prepare('DELETE FROM photos WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public function avatarId(): ?int
    {
        $stmt = $this->db->prepare('SELECT value FROM settings WHERE name = :name');
        $stmt->execute([':name' => self::AVATAR]);
        $value = $stmt->fetchColumn();
        return is_string($value) && ctype_digit($value) ? (int) $value : null;
    }

    /** The avatar photo, or null when none is chosen. */
    public function avatar(): ?array
    {
        $id = $this->avatarId();
        return $id === null ? null : $this->find($id);
    }

    /** Portable "upsert": delete, then insert. */
    public function setAvatar(?int $photoId): void
    {
        $stmt = $this->db->prepare('DELETE FROM settings WHERE name = :name');
        $stmt->execute([':name' => self::AVATAR]);
        if ($photoId !== null) {
            $stmt = $this->db->prepare('INSERT INTO settings (name, value) VALUES (:name, :value)');
            $stmt->execute([':name' => self::AVATAR, ':value' => (string) $photoId]);
        }
    }
}
