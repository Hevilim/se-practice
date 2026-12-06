<?php
/**
 * MessageRepository: contact messages (FR-10). Stores only name, e-mail, message and the time it was sent.
 */
declare(strict_types=1);
defined('BLOG_ROOT') || exit;

final class MessageRepository
{
    public const NAME_MAX = 100;
    public const EMAIL_MAX = 254;
    public const MESSAGE_MIN = 10;
    public const MESSAGE_MAX = 2000;

    public function __construct(private PDO $db)
    {
    }

    public function create(string $name, string $email, string $body): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO messages (name, email, body, created_at) VALUES (:name, :email, :body, :created_at)'
        );
        $stmt->execute([':name' => $name, ':email' => $email, ':body' => $body, ':created_at' => utc_now()]);
        return (int) $this->db->lastInsertId();
    }

    public function listAll(int $limit = 500): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, email, body, created_at FROM messages ORDER BY created_at DESC, id DESC LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM messages WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    /**
     * Validate the contact form (FR-10). Returns field => translated error message.
     */
    public static function validate(string $name, string $email, string $body): array
    {
        $errors = [];
        if ($name === '') {
            $errors['name'] = t('validation.name_required');
        } elseif (str_length($name) > self::NAME_MAX) {
            $errors['name'] = t('validation.name_too_long');
        }
        if ($email === '') {
            $errors['email'] = t('validation.email_required');
        } elseif (strlen($email) > self::EMAIL_MAX || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = t('validation.email_invalid');
        }
        $length = str_length($body);
        if ($body === '') {
            $errors['message'] = t('validation.message_required');
        } elseif ($length < self::MESSAGE_MIN || $length > self::MESSAGE_MAX) {
            $errors['message'] = t('validation.message_length');
        }
        return $errors;
    }
}
