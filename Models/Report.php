<?php

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

final class Report extends BaseModel
{
    public function dashboard(): array
    {
        $users = $this->fetchOne('SELECT COUNT(*) total, SUM(is_active=1) active FROM users') ?? [];
        $activeSince = $this->fetchOne('SELECT COUNT(*) total FROM users WHERE is_active=1 AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)') ?? [];
        $tasks = $this->fetchOne("SELECT COUNT(*) total,
            COALESCE(SUM(status='completed'),0) AS completed,
            COALESCE(SUM(status<>'completed' AND deadline IS NOT NULL AND deadline < NOW()),0) AS overdue,
            COALESCE(SUM(status='pending'),0) AS pending,
            COALESCE(SUM(status='in_progress'),0) AS in_progress,
            COALESCE(SUM(priority='high'),0) AS high_count,
            COALESCE(SUM(priority='medium'),0) AS medium_count,
            COALESCE(SUM(priority='low'),0) AS low_count FROM tasks") ?? [];
        $categories = $this->fetchAll('SELECT COALESCE(c.name,\'Uncategorized\') name, COUNT(t.id) total
            FROM tasks t LEFT JOIN categories c ON c.id=t.category_id
            GROUP BY c.id,c.name ORDER BY total DESC,name');
        $tasks['high_priority'] = $tasks['high_count'] ?? 0;
        $tasks['medium_priority'] = $tasks['medium_count'] ?? 0;
        $tasks['low_priority'] = $tasks['low_count'] ?? 0;
        unset($tasks['high_count'], $tasks['medium_count'], $tasks['low_count']);
        return ['users'=>['total'=>(int)($users['total']??0),'active'=>(int)($activeSince['total']??0),'active_accounts'=>(int)($users['active']??0)],
            'tasks'=>array_map('intval',$tasks), 'categories'=>$categories];
    }

    public function tasksForRange(?string $from, ?string $to): array
    {
        $where=[]; $params=[];
        if ($from !== null) { $where[]='t.created_at >= :from_date'; $params['from_date']=$from.' 00:00:00'; }
        if ($to !== null) { $where[]='t.created_at < :to_date'; $params['to_date']=(new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d').' 00:00:00'; }
        $sql='SELECT t.id,t.title,COALESCE(c.name,\'Uncategorized\') category,t.priority,t.status,t.created_at,t.deadline,t.completed_at,u.name user_name,u.email user_email
              FROM tasks t JOIN users u ON u.id=t.user_id LEFT JOIN categories c ON c.id=t.category_id';
        if ($where) $sql.=' WHERE '.implode(' AND ',$where);
        return $this->fetchAll($sql.' ORDER BY t.created_at DESC,t.id DESC',$params);
    }

    public function tasksForUser(int $userId): array
    {
        return $this->fetchAll('SELECT t.id,t.title,t.description,t.priority,t.status,t.deadline,t.created_at,
            COALESCE(c.name,\'Uncategorized\') category FROM tasks t LEFT JOIN categories c ON c.id=t.category_id
            WHERE t.user_id=:id ORDER BY t.created_at DESC,t.id DESC',['id'=>$userId]);
    }
}
