<?php
declare(strict_types=1);

// Фиксируем попытку до POST. При сбое после отправки повтор может стоить команде штрафа.
function etbClaimCode(PDO $db, int $id, int $chat, int $revision, string $mode): bool
{
    $q = $db->prepare("INSERT INTO telegram_updates(update_id,chat_id,status)
        SELECT ?,?,'claimed' FROM settings WHERE id=1 AND revision=? AND code_mode=?
        ON CONFLICT(update_id) DO NOTHING");
    $q->execute([$id,$chat,$revision,$mode]);
    return $q->rowCount() === 1;
}

// processed означает завершение обработки, а не правильный ответ в игре.
function etbFinishCode(PDO $db, int $id): void
{
    try {
        $db->prepare("UPDATE telegram_updates SET status='processed',processed_at=CURRENT_TIMESTAMP
            WHERE update_id=?")->execute([$id]);
        if ($id % 32 === 0) {
            $db->exec("DELETE FROM telegram_updates WHERE status IN ('claimed','processed')
                AND received_at < datetime('now','-7 days')
                AND NOT EXISTS (SELECT 1 FROM answers WHERE answers.update_id=telegram_updates.update_id)");
        }
    } catch (Throwable) {
        error_log('ETB: не удалось обновить журнал кодов Telegram.');
    }
}
