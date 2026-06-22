<?php
/**
 * 数据库连接类
 *
 * GPT Share - 课题组 ChatGPT 共享平台
 */

// 加载配置
require_once __DIR__ . '/../config/database.php';

class Database
{
    private static ?PDO $instance = null;

    /**
     * 获取数据库连接实例（单例模式）
     */
    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            try {
                self::$instance = new PDO(
                    DB_DSN,
                    DB_USER,
                    DB_PASS,
                    DB_OPTIONS
                );
            } catch (PDOException $e) {
                error_log('Database connection failed: ' . $e->getMessage());
                throw new RuntimeException('数据库连接失败，请稍后再试');
            }
        }
        return self::$instance;
    }

    /**
     * 执行查询并返回结果
     */
    public static function query(string $sql, array $params = []): PDOStatement
    {
        $pdo = self::getInstance();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * 获取单条记录
     */
    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = self::query($sql, $params);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * 获取所有记录
     */
    public static function fetchAll(string $sql, array $params = []): array
    {
        $stmt = self::query($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * 获取单个值
     */
    public static function fetchColumn(string $sql, array $params = [])
    {
        $stmt = self::query($sql, $params);
        return $stmt->fetchColumn();
    }

    /**
     * 插入数据
     */
    public static function insert(string $table, array $data): int
    {
        $fields = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));

        $sql = "INSERT INTO {$table} ({$fields}) VALUES ({$placeholders})";
        self::query($sql, array_values($data));

        return (int) self::getInstance()->lastInsertId();
    }

    /**
     * 更新数据
     */
    public static function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $setParts = [];
        foreach (array_keys($data) as $field) {
            $setParts[] = "{$field} = ?";
        }
        $setClause = implode(', ', $setParts);

        $sql = "UPDATE {$table} SET {$setClause} WHERE {$where}";
        $params = array_merge(array_values($data), $whereParams);

        $stmt = self::query($sql, $params);
        return $stmt->rowCount();
    }

    /**
     * 删除数据
     */
    public static function delete(string $table, string $where, array $params = []): int
    {
        $sql = "DELETE FROM {$table} WHERE {$where}";
        $stmt = self::query($sql, $params);
        return $stmt->rowCount();
    }

    /**
     * 获取记录数
     */
    public static function count(string $table, string $where = '1', array $params = []): int
    {
        $sql = "SELECT COUNT(*) FROM {$table} WHERE {$where}";
        return (int) self::fetchColumn($sql, $params);
    }

    /**
     * 检查记录是否存在
     */
    public static function exists(string $table, string $where, array $params = []): bool
    {
        return self::count($table, $where, $params) > 0;
    }

    /**
     * 开始事务
     */
    public static function beginTransaction(): bool
    {
        return self::getInstance()->beginTransaction();
    }

    /**
     * 提交事务
     */
    public static function commit(): bool
    {
        return self::getInstance()->commit();
    }

    /**
     * 回滚事务
     */
    public static function rollBack(): bool
    {
        return self::getInstance()->rollBack();
    }

    /**
     * 获取最后插入的 ID
     */
    public static function lastInsertId(): string
    {
        return self::getInstance()->lastInsertId();
    }

    /**
     * 私有化构造函数，防止直接实例化
     */
    private function __construct() {}

    /**
     * 私有化克隆方法
     */
    private function __clone() {}

    /**
     * 私有化反序列化方法
     */
    public function __wakeup()
    {
        throw new RuntimeException('Cannot unserialize singleton');
    }
}
