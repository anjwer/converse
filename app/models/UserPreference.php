<?php
namespace app\models;

use PDO;

class UserPreference {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    /** Récupérer les préférences d'un utilisateur, retourne les valeurs par défaut s'il n'y en a pas */
    public function findByUser(int $userId): array {
        $stmt = $this->db->prepare(
            'SELECT language, notifications FROM user_preference WHERE id_user = ?'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return ['language' => 'fr', 'notifications' => 1];
        }

        return [
            'language' => $row['language'],
            'notifications' => (int) $row['notifications'],
        ];
    }

    /** Enregistrer ou mettre à jour les préférences (UPSERT) */
    public function save(int $userId, string $language, int $notifications): bool {
        $stmt = $this->db->prepare(
            'INSERT INTO user_preference (id_user, language, notifications)
             VALUES (?, ?, ?)
             ON CONFLICT(id_user) DO UPDATE SET
                language = excluded.language,
                notifications = excluded.notifications'
        );
        return $stmt->execute([$userId, $language, $notifications]);
    }
}