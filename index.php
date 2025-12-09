<?php
include 'connection/database.php';

// Pagination config
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Get search query
$search = $_GET['search'] ?? '';

// Build WHERE clause for search
$where_clause = '';
$search_param = null;

if (!empty($search)) {
    $where_clause = "WHERE name LIKE ? OR email LIKE ?";
    $search_param = "%{$search}%";
}

// Get total records count with search filter
$totalSql = "SELECT COUNT(*) FROM clients {$where_clause}";
$totalStmt = $conn->prepare($totalSql);

if (!empty($search)) {
    $totalStmt->bindValue(1, $search_param, PDO::PARAM_STR);
    $totalStmt->bindValue(2, $search_param, PDO::PARAM_STR);
}

$totalStmt->execute();
$totalResults = $totalStmt->fetchColumn();
$totalPages = ceil($totalResults / $limit);

// Fetch filtered results
$sql = "SELECT client_id, name, email, service, date, time 
        FROM clients 
        {$where_clause}
        ORDER BY client_id DESC 
        OFFSET ? ROWS FETCH NEXT ? ROWS ONLY";

$stmt = $conn->prepare($sql);

$paramIndex = 1;
if (!empty($search)) {
    $stmt->bindValue($paramIndex++, $search_param, PDO::PARAM_STR);
    $stmt->bindValue($paramIndex++, $search_param, PDO::PARAM_STR);
}
$stmt->bindValue($paramIndex++, $offset, PDO::PARAM_INT);
$stmt->bindValue($paramIndex++, $limit, PDO::PARAM_INT);

$stmt->execute();

$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Extract current parameters
$current_params = $_GET;
unset($current_params['page']);

$base_query = '';
if (!empty($current_params)) {
    $base_query = '&' . http_build_query($current_params);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Appointment CRUD List</title>
    <link rel="icon" type="image/x-icon" href="assets/favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="styles/style.css">
</head>

<body class="min-h-screen bg-gradient-to-t from-black to-gray-700 flex items-center justify-center py-8">

    <div class="w-[calc(100vw-2rem)] p-8 rounded-2xl shadow-2xl
            bg-gradient-to-b from-white via-gray-400 to-gray-800 
            border border-gray-800 flex flex-col my-8"> 

        <header class="flex items-center justify-between mb-6">
            <h2 class="flex items-center text-4xl font-extrabold text-gray-800">
                Client Appointments
                <span id="loadingSpinner" class="hidden ml-3 w-5 h-5 border-2 border-orange-500 border-t-transparent rounded-full animate-spin"></span>
            </h2>

            <svg onclick="openAddModal()"
                xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                stroke-width="1.5" stroke="currentColor"
                class="size-10 text-gray-800 cursor-pointer transition hover:scale-110 hover:text-gray-800">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
        </header>

        <input class="w-full text-gray-800 px-4 py-3 border border-gray-400 bg-white/70 rounded-lg mb-4 shadow-inner 
                      focus:outline-none focus:border-gray focus:ring-2 focus:ring-white"
            type="text" id="searchInput" placeholder="Search a Client Name or Email...">
        <div class="flex flex-wrap items-center justify-between mb-4 space-y-5 md:space-y-4">
            <div class="flex space-x-3 w-full md:w-auto">
                <select id="serviceFilter" onchange="applyFilters()"
                    class="px-4 py-2 border border-gray-400 rounded-lg shadow-sm focus:ring-2 focus:ring-orange-500 text-gray-700 bg-white/70">
                    <option value="all" <?= ($_GET['service'] ?? 'all') == 'all' ? 'selected' : '' ?>>Service: All</option>
                    <option value="home_service" <?= ($_GET['service'] ?? '') == 'home_service' ? 'selected' : '' ?>>Home Service Only</option>
                    <option value="shop_service" <?= ($_GET['service'] ?? '') == 'shop_service' ? 'selected' : '' ?>>Shop Service Only</option>
                </select>

                <select id="sortColumn" onchange="applyFilters()"
                    class="px-4 py-2 border border-gray-400 rounded-lg shadow-sm focus:ring-2 focus:ring-indigo-500 text-gray-700 bg-white/70">
                    <option value="client_id">Sort By: ID (Default)</option>
                    <option value="name">Sort By: Name</option>
                    <option value="date">Sort By: Date</option>
                    <option value="time">Sort By: Time</option>
                    <option value="service">Sort By: Service</option>
                </select>
            </div>

            <div class="flex space-x-2">
                <button id="sortAsc" onclick="applyFilters('ASC')"
                    class="px-4 py-2 bg-gray-500/70 text-white rounded-lg shadow-sm hover:bg-gray-600 transition text-sm">
                    A-Z / Oldest First ⇧
                </button>
                <button id="sortDesc" onclick="applyFilters('DESC')"
                    class="px-4 py-2 bg-gray-500/70 text-white rounded-lg shadow-sm hover:bg-gray-600 transition text-sm">
                    Z-A / Newest First ⇩
                </button>
                <a href="?page=1<?= $base_query ?>"
                    class="<?= $page == 1 || $totalPages <= 1 ? 'opacity-50 pointer-events-none' : 'hover:bg-orange-600' ?> transition bg-orange-500 text-white font-medium py-2 px-3 rounded-lg text-sm">
                    « First
                </a>

                <a href="?page=<?= $page - 1 ?><?= $base_query ?>"
                    class="<?= $page == 1 ? 'opacity-50 pointer-events-none' : 'hover:bg-gray-600' ?> transition bg-gray-600/70 text-white font-medium py-2 px-4 rounded-lg text-sm">
                    ‹ Back
                </a>

                <a href="?page=<?= $page + 1 ?><?= $base_query ?>"
                    class="<?= $page == $totalPages || $totalPages <= 1 ? 'opacity-50 pointer-events-none' : 'hover:bg-gray-600' ?> transition bg-gray-600/70 text-white font-medium py-2 px-4 rounded-lg text-sm">
                    Next ›
                </a>

                <a href="?page=<?= $totalPages ?><?= $base_query ?>"
                    class="<?= $page == $totalPages || $totalPages <= 1 ? 'opacity-50 pointer-events-none' : 'hover:bg-orange-600' ?> transition bg-orange-500 text-white font-medium py-2 px-3 rounded-lg text-sm">
                    Last »
                </a>
            </div>
        </div>
        <div class="rounded-lg shadow-xl flex-1 overflow-hidden">
            <table class="min-w-full text-sm ">

                <thead>
                    <tr class="text-center bg-gray-700/90 text-white shadow-lg">
                        <th class="w-[10%] pl-8 pr-6 py-3 font-semibold rounded-tl-lg text-left">Name</th>
                        <th class="w-[20%] px-6 py-3 font-semibold">Email</th>
                        <th class="w-[20%] px-6 py-3 font-semibold">Service</th>
                        <th class="w-[15%] px-6 py-3 font-semibold">Date</th>
                        <th class="w-[15%] px-6 py-3 font-semibold">Time</th>
                        <th class="w-[10%] px-6 py-3 font-semibold rounded-tr-lg">Actions</th>
                    </tr>
                </thead>

                <tbody class="text-gray-800 bg-white" id="clientTableBody">
                    <?php if (empty($results)) : ?>
                        <tr class="h-20">
                            <td colspan="7" class="text-center px-6 py-4 text-gray-500 italic bg-white/95">
                                🤷 No client appointments found. Click the '+' button to add a new client!
                            </td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($results as $row) : ?>
                            <tr class="border-b border-gray-200 hover:bg-yellow-100/50 transition duration-150">
                                <td class="pl-8 pr-6 py-3 font-medium"><?= htmlspecialchars($row['name']) ?></td>
                                <td class="px-6 py-3 whitespace-nowrap overflow-hidden text-ellipsis max-w-xs text-sm"><?= htmlspecialchars($row['email']) ?></td>
                                <td class="px-6 py-3"><?= htmlspecialchars($row['service']) ?></td>
                                <td class="px-6 py-3">
                                    <?php
                                    // 1. Convert the SQL date string to a Unix timestamp
                                    $timestamp_date = strtotime($row['date']);

                                    // 2. Format the timestamp to "d-m-y" (Day-Month-Year, e.g., 04-12-25)
                                    echo date('d-m-y', $timestamp_date);
                                    ?>
                                </td>
                                <td class="px-6 py-3">
                                    <?php
                                    // 1. Convert the SQL time string to a Unix timestamp
                                    $timestamp = strtotime($row['time']);

                                    // 2. Format the timestamp to "g:i a" (e.g., 9:05 pm)
                                    echo date('g:i a', $timestamp);
                                    ?>
                                </td>
                                <td class="px-6 py-3 flex items-center justify-center space-x-2">
                                    <?php
                                    // 1. Format the database time for input (HH:MM:SS)
                                    $time_for_input = date('H:i:s', strtotime($row['time']));

                                    // 2. Format the database date for input (YYYY-MM-DD)
                                    $date_for_input = date('Y-m-d', strtotime($row['date']));
                                    ?>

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
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>


    <div id="modalForm" class="fixed inset-0 z-50 hidden bg-black/70 flex items-center justify-center transition-opacity duration-300 opacity-0">
        <div class="bg-white rounded-lg p-8 w-full max-w-md shadow-2xl">
            <h2 id="modalTitle" class="text-2xl font-bold mb-6 text-gray-800">Add Client Appointment</h2>
            <form id="codingForm">
                <input type="hidden" id="itemId" name="id">
                <div class="mb-4">
                    <label class="block font-medium mb-1 text-gray-700">Name</label>
                    <input type="text" id="name" name="name" class="w-full border rounded p-3 border-gray-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500" placeholder="Insert Client Name" required>
                </div>
                <div class="mb-4">
                    <label class="block font-medium mb-1 text-gray-700">Email</label>
                    <input type="email" id="email" name="email" class="w-full border rounded p-3 border-gray-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500" placeholder="Insert Client Email" required>
                </div>
                <div class="mb-4">
                    <label class="block font-medium mb-1 text-gray-700">Service Type</label>
                    <select id="service" name="service" class="w-full border rounded p-3 border-gray-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500" required>
                        <option value="" disabled selected>Select Service</option>
                        <option value="home_service">Home Service</option>
                        <option value="shop_service">Shop Service</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="block font-medium mb-1 text-gray-700">Appointment Date</label>
                    <input type="date" id="date" name="date" class="w-full border rounded p-3 border-gray-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500" required>
                </div>
                <div class="mb-6">
                    <label class="block font-medium mb-1 text-gray-700">Appointment Time</label>
                    <input type="time" id="time" name="time" class="w-full border rounded p-3 border-gray-400 focus:border-orange-500 focus:ring-1 focus:ring-orange-500" required>
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeModal()" class="px-5 py-2 bg-gray-300 rounded hover:bg-gray-400 text-gray-800 font-medium transition">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-orange-500 text-white rounded hover:bg-orange-600 font-medium transition shadow-md">Save</button>
                </div>
            </form>
        </div>
    </div>
    <div id="modalDelete" class="fixed inset-0 z-50 hidden bg-black/70 flex items-center justify-center transition-opacity duration-300 opacity-0">
        <div class="bg-white rounded-lg p-8 w-full max-w-sm shadow-2xl scale-95 transition-transform duration-300">
            <h2 class="text-2xl font-bold mb-4 text-red-600">Confirm Deletion</h2>
            <p class="mb-6 text-gray-700">Are you sure you want to permanently delete this client appointment?</p>
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeDeleteModal()" class="px-5 py-2 bg-gray-300 rounded hover:bg-gray-400 text-gray-800 font-medium transition">Cancel</button>
                <button type="button" id="confirmDeleteBtn" class="px-5 py-2 bg-red-500 text-white rounded hover:bg-red-600 font-medium transition shadow-md">Yes, Delete</button>
            </div>
        </div>
    </div>
    </div>
    </div>
    <!-- Toast Notification -->
    <div id="toast" class="fixed top-5 right-5 bg-white rounded-lg shadow-2xl p-4 flex items-center opacity-0 invisible z-[60] min-w-[300px] transition-all duration-300">
        <div id="icon-wrapper" class="w-8 h-8 rounded flex items-center justify-center mr-3">
            <div class="w-4 h-4 rounded-full"></div>
        </div>
        <div class="flex-1">
            <h3 id="toast-title" class="font-bold text-gray-800"></h3>
            <p id="toast-text" class="text-sm text-gray-600"></p>
        </div>
        <button id="toast-close" class="ml-3 text-gray-400 hover:text-gray-600 transition">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
            </svg>
        </button>
        <div id="timer" class="absolute bottom-0 left-0 h-1 rounded-b-lg"></div>
    </div>
    <script src="js/toast.js"></script>
    <script src="js/modal.js"></script>
    <script src="js/filter.js"></script>
</body>

</html>