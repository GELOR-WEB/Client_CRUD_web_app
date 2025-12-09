<?php
include 'connection/database.php';

$service_filter = $_GET['service'] ?? 'all';
$search = $_GET['search'] ?? '';

$where_conditions = [];
$bind_params = [];

if ($service_filter !== 'all') {
    $where_conditions[] = "service = ?";
    $bind_params[] = $service_filter;
}

if (!empty($search)) {
    $where_conditions[] = "(name LIKE ? OR email LIKE ?)";
    $search_param = "%{$search}%";
    $bind_params[] = $search_param;
    $bind_params[] = $search_param;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$sql = "SELECT COUNT(*) FROM clients {$where_clause}";
$stmt = $conn->prepare($sql);

$paramIndex = 1;
foreach ($bind_params as $param) {
    $stmt->bindValue($paramIndex++, $param, PDO::PARAM_STR);
}

$stmt->execute();
$totalResults = $stmt->fetchColumn();

header('Content-Type: application/json');
echo json_encode(['total' => $totalResults]);
?>