<?php
include 'connection/database.php';

// Get parameters
$service_filter = $_GET['service'] ?? 'all';
$sort_column = $_GET['sort'] ?? 'client_id';
$sort_direction = strtoupper($_GET['dir'] ?? 'DESC');
$search = $_GET['search'] ?? '';

// Validation
if (!in_array($sort_column, ['client_id', 'name', 'date', 'time', 'service'])) {
    $sort_column = 'client_id';
}
if (!in_array($sort_direction, ['ASC', 'DESC'])) {
    $sort_direction = 'DESC';
}

// Build WHERE conditions
$where_conditions = [];
$bind_params = [];

// Service filter
if ($service_filter !== 'all') {
    $where_conditions[] = "service = ?";
    $bind_params[] = $service_filter;
}

// Search filter
if (!empty($search)) {
    $where_conditions[] = "(name LIKE ? OR email LIKE ?)";
    $search_param = "%{$search}%";
    $bind_params[] = $search_param;
    $bind_params[] = $search_param;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$order_by_clause = " ORDER BY {$sort_column} {$sort_direction}";

if ($sort_column === 'date') {
    $order_by_clause .= ", time {$sort_direction}";
} elseif ($sort_column === 'time') {
    $order_by_clause .= ", date {$sort_direction}";
}

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Query
$sql = "SELECT client_id, name, email, service, date, time 
        FROM clients 
        {$where_clause}
        {$order_by_clause}
        OFFSET ? ROWS FETCH NEXT ? ROWS ONLY";

$stmt = $conn->prepare($sql);

// Bind parameters in order
$paramIndex = 1;
foreach ($bind_params as $param) {
    $stmt->bindValue($paramIndex++, $param, PDO::PARAM_STR);
}
$stmt->bindValue($paramIndex++, $offset, PDO::PARAM_INT);
$stmt->bindValue($paramIndex++, $limit, PDO::PARAM_INT);

$stmt->execute();

$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Output
if (empty($results)) : ?>
    <tr class="h-20">
        <td colspan="6" class="text-center px-6 py-4 text-gray-500 italic bg-white/95">
            <?= !empty($search) ? '🔍 No results found for "' . htmlspecialchars($search) . '". Try a different search term.' : "🤷 No client appointments found. Click the '+' button to add a new client!" ?>
        </td>
    </tr>
<?php else : ?>
    <?php foreach ($results as $row) :
        $time_for_input = date('H:i:s', strtotime($row['time']));
        $date_for_input = date('Y-m-d', strtotime($row['date']));
        $display_time = date('g:i a', strtotime($row['time']));
        $display_date = date('d-m-y', strtotime($row['date']));
    ?>
        <tr class="border-b border-gray-200 hover:bg-yellow-100/50 transition duration-150">
            <td class="pl-8 pr-6 py-3 font-medium"><?= htmlspecialchars($row['name']) ?></td>
            <td class="px-6 py-3 whitespace-nowrap overflow-hidden text-ellipsis max-w-xs text-sm"><?= htmlspecialchars($row['email']) ?></td>
            <td class="px-6 py-3"><?= htmlspecialchars($row['service']) ?></td>
            <td class="px-6 py-3 text-center"><?= $display_date ?></td>
            <td class="px-6 py-3 text-center"><?= $display_time ?></td>
            <td class="px-6 py-3">
                <div class="flex items-center justify-center space-x-2">
                    <svg onclick="openEditModal(<?= $row['client_id'] ?>, '<?= htmlspecialchars($row['name']) ?>', '<?= htmlspecialchars($row['email']) ?>', '<?= htmlspecialchars($row['service']) ?>', '<?= $date_for_input ?>', '<?= $time_for_input ?>')"
                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                        stroke-width="2" stroke="currentColor"
                        class="size-5 text-indigo-500 cursor-pointer transition hover:text-indigo-700">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                    </svg>
                    <svg onclick="openDeleteModal(<?= $row['client_id'] ?>)"
                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                        stroke-width="2" stroke="currentColor"
                        class="size-5 text-red-500 cursor-pointer transition hover:text-red-700">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                    </svg>
                </div>
            </td>
        </tr>
    <?php endforeach; ?>
<?php endif; ?>