<?php

require __DIR__ . '/vendor/autoload.php';

// Database connection details (env-overridable for local/docker setups)
$host = getenv('DB_HOST') ?: '127.0.0.1';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'root';
$database = getenv('DB_NAME') ?: 'nitram';

// Create a new Leaf app instance
$app = new \Leaf\App([
    'log.enabled' => true, // Enable logging
    'log.dir' => __DIR__ . '/logs/', // Directory to store logs
    'log.file' => date('Y-m-d') . '_app.log', // Log file n
]);
// $app->setBasePath('/nitram');



$app->cors([
  'origin' => '*', // Allow all origins
  'methods' => 'GET, POST, OPTIONS, DELETE, PUT',
  'allowedHeaders' => '*',
]);

// Create a PDO instance for database connection
try {
    $pdo = new PDO("mysql:host=$host;dbname=$database;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Could not connect to the database: " . $e->getMessage());
}

$app->get('/', function () use ($pdo) {

  // Return JSON response with the retrieved data
  
  response()->json("Welcome");
});

/*------------------------------------Warverts---------------------------------------------*/
$app->get('warvets', function () use ($pdo) {
  // Optional server-side pagination/search/sorting/filters.
  $pageNumberParam = request()->get('pageNumber');
  $pageSizeParam = request()->get('pageSize');
  $searchText = request()->get('searchText') ?? '';
  $sortBy = request()->get('sortBy') ?? 'id_desc';

  $fullName = request()->get('fullName') ?? '';
  $nationalId = request()->get('nationalId') ?? '';
  $gender = request()->get('gender') ?? '';
  $pseudonym = request()->get('pseudonym') ?? '';
  $address = request()->get('address') ?? '';
  $phoneNumber = request()->get('phoneNumber') ?? '';
  $accountNumber = request()->get('accountNumber') ?? '';
  $dateFrom = request()->get('dateFrom') ?? '';
  $dateTo = request()->get('dateTo') ?? '';

  // Keep legacy array response when called without query params.
  $hasAdvancedParams =
      $pageNumberParam !== null ||
      $pageSizeParam !== null ||
      !empty($searchText) ||
      !empty($sortBy) && $sortBy !== 'id_desc' ||
      !empty($fullName) ||
      !empty($nationalId) ||
      !empty($gender) ||
      !empty($pseudonym) ||
      !empty($address) ||
      !empty($phoneNumber) ||
      !empty($accountNumber) ||
      !empty($dateFrom) ||
      !empty($dateTo);

  if (!$hasAdvancedParams) {
      $stmt = $pdo->query('
        SELECT w.* FROM warvets w
        LEFT JOIN deceased d ON w.id = d.originalId AND d.type = "warvet"
        WHERE d.id IS NULL
        ORDER BY w.id DESC
      ');
      $bn = $stmt->fetchAll(PDO::FETCH_ASSOC);
      return response()->json($bn);
  }

  $pageNumber = $pageNumberParam !== null ? (int)$pageNumberParam : 1;
  $pageSize = $pageSizeParam !== null ? (int)$pageSizeParam : 5;
  if ($pageNumber < 1) $pageNumber = 1;
  if ($pageSize < 0) $pageSize = 5;
  $offset = ($pageNumber - 1) * max($pageSize, 1);

  $baseSql = "FROM `warvets` w LEFT JOIN `deceased` d ON w.id = d.originalId AND d.type = 'warvet' WHERE d.id IS NULL";
  $params = [];
  $whereParts = [];

  if (!empty($searchText)) {
      $searchFields = ['w.fullName', 'w.nationalId', 'w.gender', 'w.pseudonym', 'w.address', 'w.phoneNumber', 'w.accountNumber'];
      $conditions = [];
      foreach ($searchFields as $field) {
          $conditions[] = "$field LIKE :searchText";
      }
      $whereParts[] = "(" . implode(" OR ", $conditions) . ")";
      $params[':searchText'] = '%' . $searchText . '%';
  }

  if (!empty($fullName)) {
      $whereParts[] = "w.fullName LIKE :fullName";
      $params[':fullName'] = '%' . $fullName . '%';
  }
  if (!empty($nationalId)) {
      $whereParts[] = "w.nationalId LIKE :nationalId";
      $params[':nationalId'] = '%' . $nationalId . '%';
  }
  if (!empty($gender)) {
      $whereParts[] = "w.gender LIKE :gender";
      $params[':gender'] = '%' . $gender . '%';
  }
  if (!empty($pseudonym)) {
      $whereParts[] = "w.pseudonym LIKE :pseudonym";
      $params[':pseudonym'] = '%' . $pseudonym . '%';
  }
  if (!empty($address)) {
      $whereParts[] = "w.address LIKE :address";
      $params[':address'] = '%' . $address . '%';
  }
  if (!empty($phoneNumber)) {
      $whereParts[] = "w.phoneNumber LIKE :phoneNumber";
      $params[':phoneNumber'] = '%' . $phoneNumber . '%';
  }
  if (!empty($accountNumber)) {
      $whereParts[] = "w.accountNumber LIKE :accountNumber";
      $params[':accountNumber'] = '%' . $accountNumber . '%';
  }
  if (!empty($dateFrom)) {
      $whereParts[] = "DATE(w.creationDate) >= :dateFrom";
      $params[':dateFrom'] = $dateFrom;
  }
  if (!empty($dateTo)) {
      $whereParts[] = "DATE(w.creationDate) <= :dateTo";
      $params[':dateTo'] = $dateTo;
  }

  $whereSql = '';
  if (!empty($whereParts)) {
      $whereSql = " AND " . implode(" AND ", $whereParts);
  }

  $countSql = "SELECT COUNT(w.id) as total " . $baseSql . $whereSql;
  $stmtCount = $pdo->prepare($countSql);
  $stmtCount->execute($params);
  $totalRecords = (int)$stmtCount->fetchColumn();

  $dataSql = "SELECT w.* " . $baseSql . $whereSql;

  $sortParts = explode('_', $sortBy);
  $sortField = $sortParts[0];
  $sortDirection = (isset($sortParts[1]) && strtolower($sortParts[1]) === 'desc') ? 'DESC' : 'ASC';
  $allowedSortFields = ['id', 'fullName', 'nationalId', 'gender', 'pseudonym', 'address', 'phoneNumber', 'accountNumber', 'creationDate'];
  if (in_array($sortField, $allowedSortFields)) {
      $dataSql .= " ORDER BY w." . $sortField . " " . $sortDirection;
  } else {
      $dataSql .= " ORDER BY w.id DESC";
  }

  if ($pageSize > 0) {
      $dataSql .= " LIMIT :pageSize OFFSET :offset";
  }

  $stmtData = $pdo->prepare($dataSql);
  foreach ($params as $key => $value) {
      $stmtData->bindValue($key, $value);
  }
  if ($pageSize > 0) {
      $stmtData->bindValue(':pageSize', $pageSize, PDO::PARAM_INT);
      $stmtData->bindValue(':offset', $offset, PDO::PARAM_INT);
  }

  $stmtData->execute();
  $warvets = $stmtData->fetchAll(PDO::FETCH_ASSOC);

  return response()->json(['data' => $warvets, 'total' => $totalRecords]);
});


$app->post('/warvets', function () use ($pdo) {
  // Get the request data
  $data = request()->get(['fullName','nationalId','gender','pseudonym','address','phoneNumber','accountNumber','createdBy','creationDate']);

  // Check if a record with the same nationalId already exists
  $stmt = $pdo->prepare('SELECT COUNT(*) FROM warvets WHERE nationalId = :nationalId');
  $stmt->bindValue(':nationalId', $data['nationalId']);
  $stmt->execute();
  $count = $stmt->fetchColumn();

  if ($count > 0) {
      // Return a JSON response indicating a duplicate nationalId
      return response()->json('A warvet with this nationalId already exists.', 400);
  }

  // Prepare the SQL statement for insertion
  $stmt = $pdo->prepare("
      INSERT INTO `warvets` (`fullName`, `nationalId`, `gender`, `pseudonym`, `address`, `phoneNumber`, `accountNumber`, `createdBy`, `creationDate`)
      VALUES (:fullName, :nationalId, :gender, :pseudonym, :address, :phoneNumber, :accountNumber, :createdBy, :creationDate)
  ");

  // Bind the values to the prepared statement
  $stmt->bindValue(':fullName', $data['fullName']);
  $stmt->bindValue(':nationalId', $data['nationalId']);
  $stmt->bindValue(':gender', $data['gender']);
  $stmt->bindValue(':pseudonym', $data['pseudonym']);
  $stmt->bindValue(':address', $data['address']);
  $stmt->bindValue(':phoneNumber', $data['phoneNumber']);
  $stmt->bindValue(':accountNumber', $data['accountNumber']);
  $stmt->bindValue(':createdBy', $data['createdBy']);
  $stmt->bindValue(':creationDate', $data['creationDate']);

  // Execute the prepared statement
  try {
      $stmt->execute();
      // Return a JSON response indicating success
      return response()->json(['message' => 'Warvet inserted successfully'], 201);
  } catch (PDOException $e) {
      // Handle any database errors
      echo $e->getMessage();
      return response()->json($e->getMessage(), 500);
  }
});


$app->delete('/warvets/{id}', function ($id) use ($pdo) {
  // Prepare the SQL statement
  $stmt = $pdo->prepare("
      DELETE FROM `warvets`
      WHERE `id` = :id
  ");

  // Bind the value to the prepared statement
  $stmt->bindValue(':id', $id);

  // Execute the prepared statement
  $stmt->execute();

  // Return a JSON response indicating success
  return response()->json(['message' => 'Warvet deleted successfully']);
});


/*----------------------------------------Search Warvets---------------------------------------------------*/
$app->get('/warvets/search', function () use ($pdo) {
  // Get the searchText query parameter
  $searchText = request()->get('searchText');

  // Initialize the SQL query (excluding deceased)
  $sql = "SELECT w.* FROM `warvets` w 
          LEFT JOIN deceased d ON w.id = d.originalId AND d.type = 'warvet'
          WHERE d.id IS NULL";
  $params = [];

  // Add condition if searchText is provided
  if ($searchText) {
      $sql .= " AND (w.`fullName` LIKE :searchText 
      OR w.`nationalId` LIKE :searchText
      OR w.`address` LIKE :searchText
      OR w.`accountNumber` LIKE :searchText
      OR w.`gender` LIKE :searchText
      OR w.`pseudonym` LIKE :searchText)";
      $params[':searchText'] = '%' . $searchText . '%'; // Wildcards for partial matching
  }

  // Prepare and execute the SQL statement
  $stmt = $pdo->prepare($sql);
  $stmt->execute($params);

  // Fetch and return results as JSON
  return response()->json($stmt->fetchAll(PDO::FETCH_ASSOC));
});



/*-------------------------------------------- Edit Warvets ----------------------------------------*/
$app->put('/warvets/{id}', function ($id) use ($pdo) {
  // Get the request data
  $data = request()->get(['fullName','nationalId','gender','pseudonym','address','phoneNumber','accountNumber','createdBy','creationDate']);

  // Input validation
  if (empty($data['fullName']) || empty($data['nationalId'])) {
      return response()->json(['error' => 'Full Name and National ID are required'], 400);
  }

  // Prepare the SQL statement
  $stmt = $pdo->prepare("
      UPDATE `warvets`
      SET `fullName` = :fullName,
          `nationalId` = :nationalId,
          `gender` = :gender,
          `pseudonym` = :pseudonym,
          `address` = :address,
          `phoneNumber` = :phoneNumber,
          `accountNumber` = :accountNumber,
          `createdBy` = :createdBy,
          `creationDate` = :creationDate
      WHERE `id` = :id
  ");

  // Bind the values to the prepared statement
  $stmt->bindValue(':fullName', $data['fullName']);
  $stmt->bindValue(':nationalId', $data['nationalId']);
  $stmt->bindValue(':gender', $data['gender']);
  $stmt->bindValue(':pseudonym', $data['pseudonym']);
  $stmt->bindValue(':address', $data['address']);
  $stmt->bindValue(':phoneNumber', $data['phoneNumber']);
  $stmt->bindValue(':accountNumber', $data['accountNumber']);
  $stmt->bindValue(':createdBy', $data['createdBy']);
  $stmt->bindValue(':creationDate', $data['creationDate']);
  $stmt->bindValue(':id', $id);

  // Execute the prepared statement
  try {
      $stmt->execute();
      if ($stmt->rowCount() > 0) {
          return response()->json(['message' => 'Warvet updated successfully'], 200);
      } else {
          return response()->json(['error' => 'Warvet not found'], 404);
      }
  } catch (PDOException $e) {
      return response()->json(['error' => 'Database error: ' . $e->getMessage()], 500);
  }
});



/*------------------------------------Beneficiaries---------------------------------------------*/

$app->get('beneficiaries', function () use ($pdo) {
    // Get query parameters
    $pageNumberParam = request()->get('pageNumber');
    $pageNumber = $pageNumberParam !== null ? (int)$pageNumberParam : 1;

    $pageSizeParam = request()->get('pageSize');
    $pageSize = $pageSizeParam !== null ? (int)$pageSizeParam : 5; // Default to 5, or match frontend default

    $searchText = request()->get('searchText') ?? ''; // Use null coalescing for default
    $sortBy = request()->get('sortBy') ?? 'id_desc';   // Use null coalescing for default

    // Basic input validation for pagination
    if ($pageNumber < 1) $pageNumber = 1;
    if ($pageSize < 1) $pageSize = 5; 

    $offset = ($pageNumber - 1) * $pageSize;

    // Base SQL query (excluding deceased beneficiaries)
    // Assumes 'deceased' table has 'originalId' linking to 'beneficiaries.id'
    // and 'type' to distinguish between deceased warvets and beneficiaries.
    $baseSql = "FROM `beneficiaries` b LEFT JOIN `deceased` d ON b.id = d.originalId AND d.type = 'beneficiary' WHERE d.id IS NULL";
    $params = []; // Parameters for prepared statements

    // Add search conditions if searchText is provided
    $searchConditions = "";
    if (!empty($searchText)) {
        // Define fields to search in the beneficiaries table
        $searchFields = ['b.fullName', 'b.nationalId', 'b.pensionNumber', 'b.address', 'b.phoneNumber', 'b.accountNumber'];
        $conditions = [];
        foreach ($searchFields as $field) {
            $conditions[] = "$field LIKE :searchText";
        }
        $searchConditions = " AND (" . implode(" OR ", $conditions) . ")";
        $params[':searchText'] = '%' . $searchText . '%';
    }

    // Construct the COUNT query to get total records matching the criteria
    $countSql = "SELECT COUNT(b.id) as total " . $baseSql . $searchConditions;
    $stmtCount = $pdo->prepare($countSql);
    $stmtCount->execute($params);
    $totalRecords = (int)$stmtCount->fetchColumn();

    // Construct the data query to get the paginated/sorted/filtered records
    $dataSql = "SELECT b.* " . $baseSql . $searchConditions;

    // Add sorting
    if (!empty($sortBy)) {
        $sortParts = explode('_', $sortBy);
        $sortField = $sortParts[0];
        // Default to ASC if direction is not 'desc'
        $sortDirection = (isset($sortParts[1]) && strtolower($sortParts[1]) === 'desc') ? 'DESC' : 'ASC';
        
        // Whitelist allowed sort fields to prevent SQL injection
        $allowedSortFields = ['id', 'fullName', 'nationalId', 'pensionNumber', 'creationDate', 'address', 'phoneNumber', 'accountNumber']; 
        if (in_array($sortField, $allowedSortFields)) {
            $dataSql .= " ORDER BY b." . $sortField . " " . $sortDirection;
        } else {
            $dataSql .= " ORDER BY b.id DESC"; // Default sort if an invalid field is provided
        }
    } else {
        $dataSql .= " ORDER BY b.id DESC"; // Default sort if no sortBy parameter is provided
    }

    // Add pagination (LIMIT and OFFSET)
    $dataSql .= " LIMIT :pageSize OFFSET :offset";

    $stmtData = $pdo->prepare($dataSql);
    
    // Bind common parameters (like :searchText)
    foreach ($params as $key => $value) {
        $stmtData->bindValue($key, $value);
    }
    // Bind pagination parameters
    $stmtData->bindValue(':pageSize', $pageSize, PDO::PARAM_INT);
    $stmtData->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmtData->execute();
    $beneficiaries = $stmtData->fetchAll(PDO::FETCH_ASSOC);

    // Return JSON response with the paginated data and total record count
    response()->json(['data' => $beneficiaries, 'total' => $totalRecords]);
});

$app->post('/beneficiaries', function () use ($pdo) {
  // Get the request data
  $data = request()->get(['fullName', 'nationalId', 'pensionNumber', 'address', 'phoneNumber', 'accountNumber', 'createdBy', 'creationDate']);

  // Check if a record with the same nationalId already exists
  $stmt = $pdo->prepare('SELECT COUNT(*) FROM beneficiaries WHERE nationalId = :nationalId');
  $stmt->bindValue(':nationalId', $data['nationalId']);
  $stmt->execute();
  $count = $stmt->fetchColumn();

  if ($count > 0) {
      // Return a JSON response indicating a duplicate nationalId
      return response()->json('A beneficiary with this nationalId already exists.', 400);
  }

  // Prepare the SQL statement for insertion
  $stmt = $pdo->prepare("
      INSERT INTO `beneficiaries` (`fullName`, `nationalId`, `pensionNumber`, `address`, `phoneNumber`, `accountNumber`, `createdBy`, `creationDate`)
      VALUES (:fullName, :nationalId, :pensionNumber, :address, :phoneNumber, :accountNumber, :createdBy, :creationDate)
  ");

  // Bind the values to the prepared statement
  $stmt->bindValue(':fullName', $data['fullName']);
  $stmt->bindValue(':nationalId', $data['nationalId']);
  $stmt->bindValue(':pensionNumber', $data['pensionNumber']);
  $stmt->bindValue(':address', $data['address']);
  $stmt->bindValue(':phoneNumber', $data['phoneNumber']);
  $stmt->bindValue(':accountNumber', $data['accountNumber']);
  $stmt->bindValue(':createdBy', $data['createdBy']);
  $stmt->bindValue(':creationDate', $data['creationDate']);

  // Execute the prepared statement
  try {
      $stmt->execute();
      // Return a JSON response indicating success
      return response()->json(['message' => 'Beneficiary inserted successfully'], 201);
  } catch (PDOException $e) {
      // Handle any database errors
      return response()->json($e->getMessage(), 500);
  }
});

/*-------------------------------------------- Edit Beneficiaries ----------------------------------------*/
$app->put('/beneficiaries/{id}', function ($id) use ($pdo) {
  // Get the request data
  $data = request()->get(['fullName','nationalId','pensionNumber','address','phoneNumber','accountNumber','createdBy','creationDate']);

  // Input validation
  if (empty($data['fullName']) || empty($data['nationalId'])) {
      return response()->json(['error' => 'Full Name and National ID are required'], 400);
  }

  // Prepare the SQL statement
  $stmt = $pdo->prepare("
      UPDATE `beneficiaries`
      SET `fullName` = :fullName,
          `nationalId` = :nationalId,
          `pensionNumber` = :pensionNumber,
          `address` = :address,
          `phoneNumber` = :phoneNumber,
          `accountNumber` = :accountNumber,
          `createdBy` = :createdBy,
          `creationDate` = :creationDate
      WHERE `id` = :id
  ");

  // Bind the values to the prepared statement
  $stmt->bindValue(':fullName', $data['fullName']);
  $stmt->bindValue(':nationalId', $data['nationalId']);
  $stmt->bindValue(':pensionNumber', $data['pensionNumber']);
  $stmt->bindValue(':address', $data['address']);
  $stmt->bindValue(':phoneNumber', $data['phoneNumber']);
  $stmt->bindValue(':accountNumber', $data['accountNumber']);
  $stmt->bindValue(':createdBy', $data['createdBy']);
  $stmt->bindValue(':creationDate', $data['creationDate']);
  $stmt->bindValue(':id', $id);

  // Execute the prepared statement
  try {
      $stmt->execute();
      if ($stmt->rowCount() > 0) {
          return response()->json(['message' => 'Beneficiary updated successfully'], 200);
      } else {
          return response()->json(['error' => 'Beneficiary not found'], 404);
      }
  } catch (PDOException $e) {
      return response()->json(['error' => 'Database error: ' . $e->getMessage()], 500);
  }
});
/*---------------------------------------------Delete Beneficiaries ---------------------------------------*/

$app->delete('/beneficiaries/{id}', function ($id) use ($pdo) {
// Prepare the SQL statement
$stmt = $pdo->prepare("
    DELETE FROM `beneficiaries`
    WHERE `id` = :id
");

// Bind the value to the prepared statement
$stmt->bindValue(':id', $id);

// Execute the prepared statement
$stmt->execute();

// Return a JSON response indicating success
return response()->json(['message' => 'Beneficiaries deleted successfully']);
});


/*----------------------------------------Search Beneficiaries---------------------------------------------------*/
$app->get('/beneficiaries/search', function () use ($pdo) {
  // Get the searchText query parameter
  $searchText = request()->get('searchText');

  // Initialize the SQL query (excluding deceased)
  $sql = "SELECT b.* FROM `beneficiaries` b 
          LEFT JOIN deceased d ON b.id = d.originalId AND d.type = 'beneficiary'
          WHERE d.id IS NULL";
  $params = [];

  // Add condition if searchText is provided
  if ($searchText) {
      $sql .= " AND (b.`fullName` LIKE :searchText 
      OR b.`nationalId` LIKE :searchText
      OR b.`address` LIKE :searchText
      OR b.`accountNumber` LIKE :searchText
      OR b.`pensionNumber` LIKE :searchText)";
      $params[':searchText'] = '%' . $searchText . '%'; // Wildcards for partial matching
  }

  // Prepare and execute the SQL statement
  $stmt = $pdo->prepare($sql);
  $stmt->execute($params);
  // Fetch and return results as JSON
  return response()->json($stmt->fetchAll(PDO::FETCH_ASSOC));
});

/*-----------------------------Contributions API-------------------------------------*/

// Get contributions with pagination, search, and filters
$app->get('/api/contributions', function () use ($pdo) {
  // Get query parameters
  $page = (int)(request()->get('page') ?? 1);
  $pageSize = (int)(request()->get('pageSize') ?? 5);
  $search = request()->get('search') ?? '';
  $payeeType = request()->get('payeeType') ?? '';
  $paymentMethod = request()->get('paymentMethod') ?? '';
  $amountMin = request()->get('amountMin') ?? '';
  $amountMax = request()->get('amountMax') ?? '';
  $dateFrom = request()->get('dateFrom') ?? '';
  $dateTo = request()->get('dateTo') ?? '';
  $sortField = request()->get('sortField') ?? 'created_date';
  $sortDirection = request()->get('sortDirection') ?? 'desc';

  // Basic validation
  if ($page < 1) $page = 1;
  if ($pageSize < 1) $pageSize = 5;

  $offset = ($page - 1) * $pageSize;

  // Base SQL query
  $baseSql = "FROM `contributions` c";
  $params = [];
  $whereConditions = [];

  // Add search conditions
  if (!empty($search)) {
    $whereConditions[] = "(c.`payee_name` LIKE :search OR c.`description` LIKE :search)";
    $params[':search'] = '%' . $search . '%';
  }

  // Add filter conditions
  if (!empty($payeeType)) {
    $whereConditions[] = "c.`payee_type` = :payeeType";
    $params[':payeeType'] = $payeeType;
  }

  if (!empty($paymentMethod)) {
    $whereConditions[] = "c.`payment_method` = :paymentMethod";
    $params[':paymentMethod'] = $paymentMethod;
  }

  if (!empty($amountMin)) {
    $whereConditions[] = "c.`amount` >= :amountMin";
    $params[':amountMin'] = $amountMin;
  }

  if (!empty($amountMax)) {
    $whereConditions[] = "c.`amount` <= :amountMax";
    $params[':amountMax'] = $amountMax;
  }

  if (!empty($dateFrom)) {
    $whereConditions[] = "c.`contribution_date` >= :dateFrom";
    $params[':dateFrom'] = $dateFrom;
  }

  if (!empty($dateTo)) {
    $whereConditions[] = "c.`contribution_date` <= :dateTo";
    $params[':dateTo'] = $dateTo;
  }

  // Build WHERE clause
  $whereClause = empty($whereConditions) ? '' : 'WHERE ' . implode(' AND ', $whereConditions);

  // Build ORDER BY clause
  $allowedSortFields = ['id', 'payee_name', 'amount', 'contribution_date', 'payment_method', 'created_date'];
  if (!in_array($sortField, $allowedSortFields)) {
    $sortField = 'created_date';
  }
  $sortDirection = strtolower($sortDirection) === 'asc' ? 'ASC' : 'DESC';
  $orderClause = "ORDER BY c.`$sortField` $sortDirection";

  // Get total count
  $countSql = "SELECT COUNT(*) $baseSql $whereClause";
  $countStmt = $pdo->prepare($countSql);
  $countStmt->execute($params);
  $total = $countStmt->fetchColumn();

  // Get paginated data
  $dataSql = "SELECT c.* $baseSql $whereClause $orderClause LIMIT :offset, :pageSize";
  $dataStmt = $pdo->prepare($dataSql);
  
  // Bind parameters
  foreach ($params as $key => $value) {
    $dataStmt->bindValue($key, $value);
  }
  $dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
  $dataStmt->bindValue(':pageSize', $pageSize, PDO::PARAM_INT);
  
  $dataStmt->execute();
  $data = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

  // Convert snake_case to camelCase for frontend compatibility
  $formattedData = array_map(function($item) {
    return [
      'id' => $item['id'],
      'payeeId' => $item['payee_id'],
      'payeeType' => $item['payee_type'],
      'payeeName' => $item['payee_name'],
      'amount' => $item['amount'],
      'contributionDate' => $item['contribution_date'],
      'paymentMethod' => $item['payment_method'],
      'description' => $item['description'],
      'createdDate' => $item['created_date'],
      'updatedDate' => $item['updated_date']
    ];
  }, $data);

  return response()->json([
    'data' => $formattedData,
    'total' => (int)$total,
    'page' => $page,
    'pageSize' => $pageSize
  ]);
});

// Get weekly stats
$app->get('/api/contributions/weekly-stats', function () use ($pdo) {
  // Get stats for the current week
  $sql = "SELECT 
    COUNT(*) as totalContributions,
    COUNT(DISTINCT payee_id, payee_type) as totalContributors,
    SUM(CASE WHEN payee_type = 'warvet' THEN 1 ELSE 0 END) as warvetContributions,
    SUM(CASE WHEN payee_type = 'beneficiary' THEN 1 ELSE 0 END) as beneficiaryContributions
    FROM contributions 
    WHERE contribution_date >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)
    AND contribution_date < DATE_ADD(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL 7 DAY)";
  
  $stmt = $pdo->prepare($sql);
  $stmt->execute();
  $stats = $stmt->fetch(PDO::FETCH_ASSOC);

  return response()->json($stats);
});

// Create contribution
$app->post('/api/contributions', function () use ($pdo) {
  $data = request()->get([
    'payeeId', 'payeeType', 'payeeName', 'amount', 
    'contributionDate', 'paymentMethod', 'description'
  ]);

  // Validate required fields
  if (empty($data['payeeId']) || empty($data['payeeType']) || empty($data['amount']) || 
      empty($data['contributionDate']) || empty($data['paymentMethod'])) {
    return response()->json(['error' => 'Missing required fields'], 400);
  }

  $stmt = $pdo->prepare("
    INSERT INTO contributions (payee_id, payee_type, payee_name, amount, contribution_date, payment_method, description, created_by)
    VALUES (:payeeId, :payeeType, :payeeName, :amount, :contributionDate, :paymentMethod, :description, :createdBy)
  ");

  try {
    $stmt->execute([
      ':payeeId' => $data['payeeId'],
      ':payeeType' => $data['payeeType'],
      ':payeeName' => $data['payeeName'],
      ':amount' => $data['amount'],
      ':contributionDate' => $data['contributionDate'],
      ':paymentMethod' => $data['paymentMethod'],
      ':description' => $data['description'] ?? null,
      ':createdBy' => 'system' // TODO: Get from session/auth
    ]);

    return response()->json(['message' => 'Contribution created successfully', 'id' => $pdo->lastInsertId()], 201);
  } catch (PDOException $e) {
    return response()->json(['error' => 'Database error: ' . $e->getMessage()], 500);
  }
});

// Update contribution
$app->put('/api/contributions/{id}', function ($id) use ($pdo) {
  $data = request()->get([
    'payeeId', 'payeeType', 'payeeName', 'amount', 
    'contributionDate', 'paymentMethod', 'description'
  ]);

  $stmt = $pdo->prepare("
    UPDATE contributions 
    SET payee_id = :payeeId, payee_type = :payeeType, payee_name = :payeeName, 
        amount = :amount, contribution_date = :contributionDate, 
        payment_method = :paymentMethod, description = :description,
        updated_by = :updatedBy, updated_date = NOW()
    WHERE id = :id
  ");

  try {
    $stmt->execute([
      ':id' => $id,
      ':payeeId' => $data['payeeId'],
      ':payeeType' => $data['payeeType'],
      ':payeeName' => $data['payeeName'],
      ':amount' => $data['amount'],
      ':contributionDate' => $data['contributionDate'],
      ':paymentMethod' => $data['paymentMethod'],
      ':description' => $data['description'] ?? null,
      ':updatedBy' => 'system' // TODO: Get from session/auth
    ]);

    if ($stmt->rowCount() === 0) {
      return response()->json(['error' => 'Contribution not found'], 404);
    }

    return response()->json(['message' => 'Contribution updated successfully']);
  } catch (PDOException $e) {
    return response()->json(['error' => 'Database error: ' . $e->getMessage()], 500);
  }
});

// Delete contribution
$app->delete('/api/contributions/{id}', function ($id) use ($pdo) {
  $stmt = $pdo->prepare("DELETE FROM contributions WHERE id = :id");
  
  try {
    $stmt->execute([':id' => $id]);
    
    if ($stmt->rowCount() === 0) {
      return response()->json(['error' => 'Contribution not found'], 404);
    }

    return response()->json(['message' => 'Contribution deleted successfully']);
  } catch (PDOException $e) {
    return response()->json(['error' => 'Database error: ' . $e->getMessage()], 500);
  }
});

// Search payees (warvets and beneficiaries)
$app->get('/api/payees/search', function () use ($pdo) {
  $query = request()->get('query') ?? '';
  $type = request()->get('type') ?? ''; // 'warvet' or 'beneficiary'
  $limit = (int)(request()->get('limit') ?? 10);

  $results = [];

  if ($type === 'warvet' || empty($type)) {
    // Search warvets (excluding deceased)
    $sql = "SELECT w.id, w.fullName, w.nationalId, 'warvet' as type 
            FROM warvets w 
            LEFT JOIN deceased d ON w.id = d.originalId AND d.type = 'warvet'
            WHERE d.id IS NULL";
    
    if (!empty($query)) {
      $sql .= " AND (w.fullName LIKE :query OR w.nationalId LIKE :query)";
    }
    
    $sql .= " ORDER BY w.fullName LIMIT :limit";
    
    $stmt = $pdo->prepare($sql);
    if (!empty($query)) {
      $stmt->bindValue(':query', '%' . $query . '%');
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    
    $results = array_merge($results, $stmt->fetchAll(PDO::FETCH_ASSOC));
  }

  if ($type === 'beneficiary' || empty($type)) {
    // Search beneficiaries (excluding deceased)
    $sql = "SELECT b.id, b.fullName, b.nationalId, 'beneficiary' as type 
            FROM beneficiaries b 
            LEFT JOIN deceased d ON b.id = d.originalId AND d.type = 'beneficiary'
            WHERE d.id IS NULL";
    
    if (!empty($query)) {
      $sql .= " AND (b.fullName LIKE :query OR b.nationalId LIKE :query)";
    }
    
    $sql .= " ORDER BY b.fullName LIMIT :limit";
    
    $stmt = $pdo->prepare($sql);
    if (!empty($query)) {
      $stmt->bindValue(':query', '%' . $query . '%');
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    
    $results = array_merge($results, $stmt->fetchAll(PDO::FETCH_ASSOC));
  }

  // Sort results by name and limit
  usort($results, function($a, $b) {
    return strcmp($a['fullName'], $b['fullName']);
  });

  return response()->json(array_slice($results, 0, $limit));
});

// Get payee details by ID and type
$app->get('/api/payees/{type}/{id}', function ($type, $id) use ($pdo) {
  if (!in_array($type, ['warvet', 'beneficiary'])) {
    return response()->json(['error' => 'Invalid payee type'], 400);
  }

  $table = $type === 'warvet' ? 'warvets' : 'beneficiaries';
  
  $sql = "SELECT p.id, p.fullName, p.nationalId 
          FROM $table p
          LEFT JOIN deceased d ON p.id = d.originalId AND d.type = :type
          WHERE p.id = :id AND d.id IS NULL";
  
  $stmt = $pdo->prepare($sql);
  $stmt->execute([':id' => $id, ':type' => $type]);
  
  $payee = $stmt->fetch(PDO::FETCH_ASSOC);
  
  if ($payee) {
    return response()->json($payee);
  } else {
    return response()->json(['error' => 'Payee not found'], 404);
  }
});

// Bulk import contributions
$app->post('/api/contributions/bulk-import', function () use ($pdo) {
  $data = request()->get('data');
  
  if (!is_array($data) || empty($data)) {
    return response()->json(['error' => 'Invalid data format'], 400);
  }

  $pdo->beginTransaction();
  
  try {
    $stmt = $pdo->prepare("
      INSERT INTO contributions (payee_id, payee_type, payee_name, amount, contribution_date, payment_method, description, created_by)
      VALUES (:payeeId, :payeeType, :payeeName, :amount, :contributionDate, :paymentMethod, :description, :createdBy)
    ");

    $imported = 0;
    foreach ($data as $row) {
      if (isset($row['payeeId'], $row['payeeType'], $row['amount'], $row['contributionDate'], $row['paymentMethod'])) {
        $stmt->execute([
          ':payeeId' => $row['payeeId'],
          ':payeeType' => $row['payeeType'],
          ':payeeName' => $row['payeeName'] ?? '',
          ':amount' => $row['amount'],
          ':contributionDate' => $row['contributionDate'],
          ':paymentMethod' => $row['paymentMethod'],
          ':description' => $row['description'] ?? null,
          ':createdBy' => 'bulk_import'
        ]);
        $imported++;
      }
    }

    $pdo->commit();
    return response()->json(['message' => "Successfully imported $imported contributions", 'imported' => $imported]);
    
  } catch (PDOException $e) {
    $pdo->rollBack();
    return response()->json(['error' => 'Bulk import failed: ' . $e->getMessage()], 500);
  }
});


/*-----------------------------Get Users-------------------------------------*/
$app->get('users', function () use ($pdo) {
    // Get query parameters
    $pageNumberParam = request()->get('pageNumber');
    $pageNumber = $pageNumberParam !== null ? (int)$pageNumberParam : 1;

    $pageSizeParam = request()->get('pageSize');
    $pageSize = $pageSizeParam !== null ? (int)$pageSizeParam : 5; // Default to 5, or match frontend default

    $searchText = request()->get('searchText') ?? ''; // Use null coalescing for default
    $sortBy = request()->get('sortBy') ?? 'id_desc';   // Use null coalescing for default

    // Basic input validation for pagination
    if ($pageNumber < 1) $pageNumber = 1;
    if ($pageSize < 1) $pageSize = 5; 

    $offset = ($pageNumber - 1) * $pageSize;

    // Base SQL query
    $baseSql = "FROM `users` u"; // Alias users table as 'u'
    $params = []; // Parameters for prepared statements    // Add search conditions if searchText is provided
    $searchConditions = "";
    if (!empty($searchText)) {
        // Define fields to search in the users table
        $searchFields = ['u.fullname', 'u.username', 'u.role']; // Added role field for search
        $conditions = [];
        foreach ($searchFields as $field) {
            $conditions[] = "$field LIKE :searchText";
        }
        // Add WHERE or AND based on whether other conditions exist (though not in this simplified version yet)
        $searchConditions = " WHERE (" . implode(" OR ", $conditions) . ")"; 
        $params[':searchText'] = '%' . $searchText . '%';
    }

    // Construct the COUNT query to get total records matching the criteria
    $countSql = "SELECT COUNT(u.id) as total " . $baseSql . $searchConditions;
    $stmtCount = $pdo->prepare($countSql);
    $stmtCount->execute($params);
    $totalRecords = (int)$stmtCount->fetchColumn();

    // Construct the data query to get the paginated/sorted/filtered records
    $dataSql = "SELECT u.* " . $baseSql . $searchConditions;

    // Add sorting
    if (!empty($sortBy)) {
        $sortParts = explode('_', $sortBy);
        $sortField = $sortParts[0];
        $sortDirection = (isset($sortParts[1]) && strtolower($sortParts[1]) === 'desc') ? 'DESC' : 'ASC';
          // Whitelist allowed sort fields to prevent SQL injection
        $allowedSortFields = ['id', 'fullname', 'username', 'role', 'creationdate']; // Added role field
        if (in_array($sortField, $allowedSortFields)) {
            $dataSql .= " ORDER BY u." . $sortField . " " . $sortDirection;
        } else {
            $dataSql .= " ORDER BY u.id DESC"; // Default sort
        }
    } else {
        $dataSql .= " ORDER BY u.id DESC"; // Default sort
    }

    // Add pagination (LIMIT and OFFSET)
    $dataSql .= " LIMIT :pageSize OFFSET :offset";

    $stmtData = $pdo->prepare($dataSql);
    
    // Bind common parameters (like :searchText)
    foreach ($params as $key => $value) {
        $stmtData->bindValue($key, $value);
    }
    // Bind pagination parameters
    $stmtData->bindValue(':pageSize', $pageSize, PDO::PARAM_INT);
    $stmtData->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmtData->execute();
    $users = $stmtData->fetchAll(PDO::FETCH_ASSOC);

    // Return JSON response with the paginated data and total record count
    response()->json(['data' => $users, 'total' => $totalRecords]);
});
/*-----------------------------login Users-------------------------------------*/
$app->post('/login', function () use ($pdo) {
    // Get the request data
    $data = request()->get(['username', 'password']);

    // Input validation
    if (empty($data['username']) || empty($data['password'])) {
        return response()->json(['error' => 'Username and password are required'], 400);
    }

    // Prepare the SQL statement to fetch the user
    $stmt = $pdo->prepare("SELECT * FROM `users` WHERE `username` = :username");
    $stmt->bindValue(':username', $data['username']);

    // Execute the prepared statement
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Check if user exists and verify password
    if ($user && password_verify($data['password'], $user['password'])) {
        // Generate a token or session for the user (optional, depending on your authentication method)
        // For example, you could use JWT or PHP sessions here

        return response()->json(['message' => 'Login successful', 'user' => $user], 200);
    } else {
        return response()->json(['error' => 'Invalid username or password'], 401);
    }
});

/*-----------------------------Insert Users-------------------------------------*/
$app->post('/users', function () use ($pdo) {
    // Get the request data - handle both camelCase and lowercase
    $data = request()->get(['fullname', 'username', 'password', 'role', 'creationdate', 'createdby', 'creationDate', 'createdBy']);
    
    // Handle field name variations (frontend sends camelCase, backend expects lowercase)
    if (isset($data['creationDate']) && !isset($data['creationdate'])) {
        $data['creationdate'] = $data['creationDate'];
    }
    if (isset($data['createdBy']) && !isset($data['createdby'])) {
        $data['createdby'] = $data['createdBy'];
    }
    
    // Input validation
    if (empty($data['fullname']) || empty($data['username']) || empty($data['password'])) {
        return response()->json(['error' => 'Full name, username, and password are required'], 400);
    }

    // Validate role (set default if not provided or invalid)
    $validRoles = ['User', 'Admin', 'SuperAdmin'];
    if (empty($data['role']) || !in_array($data['role'], $validRoles)) {
        $data['role'] = 'User'; // Default role
    }

    // Hash the password for security
    $hashedPassword = password_hash($data['password'], PASSWORD_BCRYPT);

    // Prepare the SQL statement
    $stmt = $pdo->prepare("
        INSERT INTO `users` (`fullname`, `username`, `password`, `role`, `creationdate`, `createdby`)
        VALUES (:fullname, :username, :password, :role, :creationdate, :createdby)
    ");

    // Bind the values to the prepared statement
    $stmt->bindValue(':fullname', $data['fullname']);
    $stmt->bindValue(':username', $data['username']);
    $stmt->bindValue(':password', $hashedPassword); // Use the hashed password
    $stmt->bindValue(':role', $data['role']);
    $stmt->bindValue(':createdby', $data['createdby']);
    $stmt->bindValue(':creationdate', $data['creationdate']);

    // Execute the prepared statement
    try {
        $stmt->execute();
        return response()->json(['message' => 'User created successfully'], 201);
    } catch (PDOException $e) {
        // Handle database errors (e.g., duplicate username)
        return response()->json(['error' => 'Error creating user: ' . $e->getMessage()], 500);
    }
});

/*-----------------------------Update Users-------------------------------------*/
$app->put('/users/{id}', function ($id) use ($pdo) {
    // Get the request data - handle both camelCase and lowercase
    $data = request()->get(['fullname', 'username', 'password', 'role', 'creationdate', 'createdby', 'creationDate', 'createdBy']);
    
    // Handle field name variations (frontend sends camelCase, backend expects lowercase)
    if (isset($data['creationDate']) && !isset($data['creationdate'])) {
        $data['creationdate'] = $data['creationDate'];
    }
    if (isset($data['createdBy']) && !isset($data['createdby'])) {
        $data['createdby'] = $data['createdBy'];
    }
    
    // Input validation
    if (empty($data['fullname']) || empty($data['username'])) {
        return response()->json(['error' => 'Full name and username are required'], 400);
    }

    // Validate role (set default if not provided or invalid)
    $validRoles = ['User', 'Admin', 'SuperAdmin'];
    if (empty($data['role']) || !in_array($data['role'], $validRoles)) {
        $data['role'] = 'User'; // Default role
    }

    // Check if password should be updated
    $updatePassword = !empty($data['password']);
    
    if ($updatePassword) {
        // Hash the new password
        $hashedPassword = password_hash($data['password'], PASSWORD_BCRYPT);
        
        // Prepare SQL statement with password update
        $stmt = $pdo->prepare("
            UPDATE `users` 
            SET `fullname` = :fullname, `username` = :username, `password` = :password, 
                `role` = :role, `creationdate` = :creationdate, `createdby` = :createdby
            WHERE `id` = :id
        ");
        $stmt->bindValue(':password', $hashedPassword);
    } else {
        // Prepare SQL statement without password update
        $stmt = $pdo->prepare("
            UPDATE `users` 
            SET `fullname` = :fullname, `username` = :username, `role` = :role, 
                `creationdate` = :creationdate, `createdby` = :createdby
            WHERE `id` = :id
        ");
    }

    // Bind the common values to the prepared statement
    $stmt->bindValue(':id', $id);
    $stmt->bindValue(':fullname', $data['fullname']);
    $stmt->bindValue(':username', $data['username']);
    $stmt->bindValue(':role', $data['role']);
    $stmt->bindValue(':createdby', $data['createdby']);
    $stmt->bindValue(':creationdate', $data['creationdate']);

    // Execute the prepared statement
    try {
        $stmt->execute();
        
        // Check if any rows were affected
        if ($stmt->rowCount() === 0) {
            return response()->json(['error' => 'User not found or no changes made'], 404);
        }
        
        return response()->json(['message' => 'User updated successfully'], 200);
    } catch (PDOException $e) {
        // Handle database errors (e.g., duplicate username)
        return response()->json(['error' => 'Error updating user: ' . $e->getMessage()], 500);
    }
});

/*-----------------------------delete-----------------------------*/
$app->delete('/users/{id}', function ($id) use ($pdo) {
  // Prepare the SQL statement
  $stmt = $pdo->prepare("
      DELETE FROM `users`
      WHERE `id` = :id
  ");
  
  // Bind the value to the prepared statement
  $stmt->bindValue(':id', $id);
  
  // Execute the prepared statement
  $stmt->execute();
  
  // Return a JSON response indicating success
  return response()->json(['message' => 'User deleted successfully']);
  });


/*------------------------------------Dashboard---------------------------------------- */
$app->get('dashboard/male', function () use ($pdo) {
  $stmt = $pdo->query('
    SELECT w.* FROM warvets w 
    LEFT JOIN deceased d ON w.id = d.originalId AND d.type = "warvet"
    WHERE w.gender = "male" AND d.id IS NULL
  ');
  $wv = $stmt->fetchAll(PDO::FETCH_ASSOC);
  response()->json(count($wv));
});

/*------------------------------------Deceased---------------------------------------- */

// Get all deceased records
$app->get('deceased', function () use ($pdo) {
  // Query to get deceased records with their original data
  $stmt = $pdo->query('
    SELECT d.*, 
           CASE 
             WHEN d.type = "warvet" THEN w.fullName
             WHEN d.type = "beneficiary" THEN b.fullName
           END as fullName,
           CASE 
             WHEN d.type = "warvet" THEN w.nationalId
             WHEN d.type = "beneficiary" THEN b.nationalId
           END as nationalId,
           d.type,
           d.markedBy,
           d.dateMarked,
           d.deathCertificateNumber
    FROM deceased d
    LEFT JOIN warvets w ON d.originalId = w.id AND d.type = "warvet"
    LEFT JOIN beneficiaries b ON d.originalId = b.id AND d.type = "beneficiary"
    ORDER BY d.dateMarked DESC
  ');
  $deceased = $stmt->fetchAll(PDO::FETCH_ASSOC);
  
  response()->json($deceased);
});

// Mark a warvet as deceased
$app->post('/warvets/{id}/deceased', function ($id) use ($pdo) {
  $data = request()->get(['markedBy', 'deathCertificateNumber']);
  
  if (empty($data['markedBy'])) {
    return response()->json(['error' => 'markedBy is required'], 400);
  }
  
  if (empty($data['deathCertificateNumber'])) {
    return response()->json(['error' => 'Death certificate number is required'], 400);
  }

  // Check if warvet exists
  $stmt = $pdo->prepare('SELECT * FROM warvets WHERE id = :id');
  $stmt->bindValue(':id', $id);
  $stmt->execute();
  $warvet = $stmt->fetch(PDO::FETCH_ASSOC);
  
  if (!$warvet) {
    return response()->json(['error' => 'Warvet not found'], 404);
  }
  
  // Check if already marked as deceased
  $stmt = $pdo->prepare('SELECT COUNT(*) FROM deceased WHERE originalId = :id AND type = "warvet"');
  $stmt->bindValue(':id', $id);
  $stmt->execute();
  $count = $stmt->fetchColumn();
  
  if ($count > 0) {
    return response()->json(['error' => 'Warvet is already marked as deceased'], 400);
  }
  
  // Check if death certificate number already exists
  $stmt = $pdo->prepare('SELECT COUNT(*) FROM deceased WHERE deathCertificateNumber = :certNumber');
  $stmt->bindValue(':certNumber', $data['deathCertificateNumber']);
  $stmt->execute();
  $certCount = $stmt->fetchColumn();
  
  if ($certCount > 0) {
    return response()->json(['error' => 'Death certificate number already exists'], 400);
  }
  
  // Insert into deceased table
  $stmt = $pdo->prepare('
    INSERT INTO deceased (originalId, type, markedBy, dateMarked, deathCertificateNumber) 
    VALUES (:originalId, "warvet", :markedBy, NOW(), :deathCertificateNumber)
  ');
  $stmt->bindValue(':originalId', $id);
  $stmt->bindValue(':markedBy', $data['markedBy']);
  $stmt->bindValue(':deathCertificateNumber', $data['deathCertificateNumber']);
  
  try {
    $stmt->execute();
    return response()->json(['message' => 'Warvet marked as deceased successfully'], 201);
  } catch (PDOException $e) {
    return response()->json(['error' => 'Database error: ' . $e->getMessage()], 500);
  }
});

// Mark a beneficiary as deceased
$app->post('/beneficiaries/{id}/deceased', function ($id) use ($pdo) {
  $data = request()->get(['markedBy', 'deathCertificateNumber']);
  
  if (empty($data['markedBy'])) {
    return response()->json(['error' => 'markedBy is required'], 400);
  }
  
  if (empty($data['deathCertificateNumber'])) {
    return response()->json(['error' => 'Death certificate number is required'], 400);
  }

  // Check if beneficiary exists
  $stmt = $pdo->prepare('SELECT * FROM beneficiaries WHERE id = :id');
  $stmt->bindValue(':id', $id);
  $stmt->execute();
  $beneficiary = $stmt->fetch(PDO::FETCH_ASSOC);
  
  if (!$beneficiary) {
    return response()->json(['error' => 'Beneficiary not found'], 404);
  }
  
  // Check if already marked as deceased
  $stmt = $pdo->prepare('SELECT COUNT(*) FROM deceased WHERE originalId = :id AND type = "beneficiary"');
  $stmt->bindValue(':id', $id);
  $stmt->execute();
  $count = $stmt->fetchColumn();
  
  if ($count > 0) {
    return response()->json(['error' => 'Beneficiary is already marked as deceased'], 400);
  }
  
  // Check if death certificate number already exists
  $stmt = $pdo->prepare('SELECT COUNT(*) FROM deceased WHERE deathCertificateNumber = :certNumber');
  $stmt->bindValue(':certNumber', $data['deathCertificateNumber']);
  $stmt->execute();
  $certCount = $stmt->fetchColumn();
  
  if ($certCount > 0) {
    return response()->json(['error' => 'Death certificate number already exists'], 400);
  }
  
  // Insert into deceased table
  $stmt = $pdo->prepare('
    INSERT INTO deceased (originalId, type, markedBy, dateMarked, deathCertificateNumber) 
    VALUES (:originalId, "beneficiary", :markedBy, NOW(), :deathCertificateNumber)
  ');
  $stmt->bindValue(':originalId', $id);
  $stmt->bindValue(':markedBy', $data['markedBy']);
  $stmt->bindValue(':deathCertificateNumber', $data['deathCertificateNumber']);
  
  try {
    $stmt->execute();
    return response()->json(['message' => 'Beneficiary marked as deceased successfully'], 201);
  } catch (PDOException $e) {
    return response()->json(['error' => 'Database error: ' . $e->getMessage()], 500);
  }
});

// Get total deceased count for dashboard
$app->get('dashboard/deceased', function () use ($pdo) {
  $stmt = $pdo->query('SELECT COUNT(*) as total FROM deceased');
  $result = $stmt->fetch(PDO::FETCH_ASSOC);
  response()->json($result['total']);
});

$app->get('dashboard/dmale', function () use ($pdo) {
  $stmt = $pdo->query('
    SELECT DISTINCT w.nationalId FROM warvets w 
    LEFT JOIN deceased d ON w.id = d.originalId AND d.type = "warvet"
    WHERE w.gender = "male" AND d.id IS NULL
  ');
  $wv = $stmt->fetchAll(PDO::FETCH_ASSOC);
  response()->json(count($wv));
});

$app->get('dashboard/female', function () use ($pdo) {
  $stmt = $pdo->query('
    SELECT w.* FROM warvets w 
    LEFT JOIN deceased d ON w.id = d.originalId AND d.type = "warvet"
    WHERE w.gender = "female" AND d.id IS NULL
  ');
  $wv = $stmt->fetchAll(PDO::FETCH_ASSOC);
  response()->json(count($wv));
});

$app->get('dashboard/dfemale', function () use ($pdo) {
  $stmt = $pdo->query('
    SELECT DISTINCT w.nationalId FROM warvets w 
    LEFT JOIN deceased d ON w.id = d.originalId AND d.type = "warvet"
    WHERE w.gender = "female" AND d.id IS NULL
  ');
  $wv = $stmt->fetchAll(PDO::FETCH_ASSOC);
  response()->json(count($wv));
});

$app->get('dashboard/beneficiaries', function () use ($pdo) {
  $stmt = $pdo->query('
    SELECT b.* FROM beneficiaries b 
    LEFT JOIN deceased d ON b.id = d.originalId AND d.type = "beneficiary"
    WHERE d.id IS NULL
  ');
  $wv = $stmt->fetchAll(PDO::FETCH_ASSOC);
  response()->json(count($wv));
});

$app->get('dashboard/dbeneficiaries', function () use ($pdo) {
  $stmt = $pdo->query('
    SELECT DISTINCT b.nationalId FROM beneficiaries b 
    LEFT JOIN deceased d ON b.id = d.originalId AND d.type = "beneficiary"
    WHERE d.id IS NULL
  ');
  $wv = $stmt->fetchAll(PDO::FETCH_ASSOC);
  response()->json(count($wv));
});
$app->get('dashboard/users', function () use ($pdo) {
  $stmt = $pdo->query('SELECT * FROM users');
  $wv = $stmt->fetchAll(PDO::FETCH_ASSOC);
  response()->json(count($wv));
});

/*------------------------------------End Deceased---------------------------------------- */

/*----------------------------bulk insert warvets--------------------------------------------------- */

/*$app->post('/warvet/bulk-insert', function () use ($pdo) {
  // Get the uploaded Excel file
  $file = request()->get('excel_file');

  // Check if a file was uploaded
  if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
      return response()->json(['error' => 'No file uploaded or file upload error'], 400);
  }

  // Read the Excel file using a library like PHPSpreadsheet
  $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getPathname());
  $worksheet = $spreadsheet->getActiveSheet();

  // Prepare the SQL statement
  $stmt = $pdo->prepare("
      INSERT INTO `warvet` (`name`, `email`, `phone`, `address`, `city`, `state`, `zip`, `country`, `createdBy`, `creationDate`)
      VALUES (:name, :email, :phone, :address, :city, :state, :zip, :country, :createdBy, :creationDate)
  ");

  // Begin a transaction
  $pdo->beginTransaction();

  try {
      // Iterate through the rows in the Excel sheet starting from row 2 (assuming row 1 contains headers)
      foreach ($worksheet->getRowIterator(2) as $row) {
          $cellIterator = $row->getCellIterator();
          $cellIterator->setIterateOnlyExistingCells(false);

          $data = [];
          foreach ($cellIterator as $cell) {
              $data[] = $cell->getValue();
          }

          // Assuming the Excel sheet has columns in the order: name, email, phone, address, city, state, zip, country, createdBy, creationDate
          $stmt->bindValue(':name', $data[0]);
          $stmt->bindValue(':email', $data[1]);
          $stmt->bindValue(':phone', $data[2]);
          $stmt->bindValue(':address', $data[3]);
          $stmt->bindValue(':city', $data[4]);
          $stmt->bindValue(':state', $data[5]);
          $stmt->bindValue(':zip', $data[6]);
          $stmt->bindValue(':country', $data[7]);
          $stmt->bindValue(':createdBy', $data[8]);
          $stmt->bindValue(':creationDate', $data[9]);

          $stmt->execute();
      }

      // Commit the transaction
      $pdo->commit();

      return response()->json(['message' => 'Warvet records inserted successfully'], 201);
  } catch (\Exception $e) {
      // Rollback the transaction in case of an error
      $pdo->rollBack();
      return response()->json(['error' => 'Error inserting warvet records: ' . $e->getMessage()], 500);
  }
});

*/
// Contribution dashboard statistics endpoints
$app->get('dashboard/contributions/total', function () use ($pdo) {
  $stmt = $pdo->query('SELECT COUNT(*) as total FROM contributions');
  $result = $stmt->fetch(PDO::FETCH_ASSOC);
  response()->json($result['total']);
});

$app->get('dashboard/contributions/total-amount', function () use ($pdo) {
  $stmt = $pdo->query('SELECT SUM(amount) as total FROM contributions');
  $result = $stmt->fetch(PDO::FETCH_ASSOC);
  response()->json($result['total'] ?: 0);
});

$app->get('dashboard/contributions/monthly', function () use ($pdo) {
  $stmt = $pdo->query('
    SELECT COUNT(*) as total FROM contributions 
    WHERE MONTH(contribution_date) = MONTH(CURDATE()) 
    AND YEAR(contribution_date) = YEAR(CURDATE())
  ');
  $result = $stmt->fetch(PDO::FETCH_ASSOC);
  response()->json($result['total']);
});

$app->get('dashboard/contributions/monthly-amount', function () use ($pdo) {
  $stmt = $pdo->query('
    SELECT SUM(amount) as total FROM contributions 
    WHERE MONTH(contribution_date) = MONTH(CURDATE()) 
    AND YEAR(contribution_date) = YEAR(CURDATE())
  ');
  $result = $stmt->fetch(PDO::FETCH_ASSOC);
  response()->json($result['total'] ?: 0);
});

$app->get('dashboard/contributions/warvet-count', function () use ($pdo) {
  $stmt = $pdo->query("SELECT COUNT(*) as total FROM contributions WHERE payee_type = 'warvet'");
  $result = $stmt->fetch(PDO::FETCH_ASSOC);
  response()->json($result['total']);
});

$app->get('dashboard/contributions/beneficiary-count', function () use ($pdo) {
  $stmt = $pdo->query("SELECT COUNT(*) as total FROM contributions WHERE payee_type = 'beneficiary'");
  $result = $stmt->fetch(PDO::FETCH_ASSOC);
  response()->json($result['total']);
});

$app->get('dashboard/contributions/average-amount', function () use ($pdo) {
  $stmt = $pdo->query('SELECT AVG(amount) as average FROM contributions');
  $result = $stmt->fetch(PDO::FETCH_ASSOC);
  response()->json(round($result['average'] ?: 0, 2));
});

/*------------------------------------FINANCIAL MANAGEMENT API---------------------------------------- */

// Helper function for pagination and filtering
function buildWhereClause($filters, $searchText = '', $searchFields = []) {
    $whereConditions = [];
    $params = [];
    
    if (!empty($searchText) && !empty($searchFields)) {
        $searchConditions = [];
        foreach ($searchFields as $field) {
            $searchConditions[] = "$field LIKE :searchText";
        }
        $whereConditions[] = '(' . implode(' OR ', $searchConditions) . ')';
        $params['searchText'] = "%$searchText%";
    }
    
    foreach ($filters as $key => $value) {
        if (!empty($value)) {
            if (in_array($key, ['dateFrom', 'startDate'])) {
                $whereConditions[] = "date >= :dateFrom";
                $params['dateFrom'] = $value;
            } elseif (in_array($key, ['dateTo', 'endDate'])) {
                $whereConditions[] = "date <= :dateTo";
                $params['dateTo'] = $value;
            } elseif ($key === 'amountFrom') {
                $whereConditions[] = "amount >= :amountFrom";
                $params['amountFrom'] = $value;
            } elseif ($key === 'amountTo') {
                $whereConditions[] = "amount <= :amountTo";
                $params['amountTo'] = $value;
            } else {
                $whereConditions[] = "$key LIKE :$key";
                $params[$key] = "%$value%";
            }
        }
    }
    
    return [
        'where' => empty($whereConditions) ? '' : 'WHERE ' . implode(' AND ', $whereConditions),
        'params' => $params
    ];
}

// Helper function for sorting
function buildOrderClause($sortBy = '') {
    if (empty($sortBy)) {
        return 'ORDER BY id DESC';
    }
    
    $parts = explode(':', $sortBy);
    $field = $parts[0];
    $direction = isset($parts[1]) && strtolower($parts[1]) === 'desc' ? 'DESC' : 'ASC';
    
    // Validate field to prevent SQL injection
    $allowedFields = ['id', 'date', 'amount', 'source', 'category', 'paymentMethod', 'description', 'payee', 'referenceId', 'receiptNumber'];
    if (in_array($field, $allowedFields)) {
        return "ORDER BY $field $direction";
    }
    
    return 'ORDER BY id DESC';
}

/*------------------------------------INCOME API ENDPOINTS---------------------------------------- */

// Get all incomes with pagination, filtering, and sorting
$app->get('/incomes', function () use ($pdo) {
    try {
        $page = 1;
        $pageSize = 5;
        
        // Simple query first to test
        $sql = "SELECT i.*, ins.name as sourceName, ic.name as categoryName 
                FROM income i 
                LEFT JOIN income_sources ins ON i.source = ins.id 
                LEFT JOIN income_categories ic ON i.category = ic.id 
                ORDER BY i.id DESC 
                LIMIT $pageSize";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Count total
        $countStmt = $pdo->query('SELECT COUNT(*) FROM income');
        $totalRecords = $countStmt->fetchColumn();
        
        response()->json([
            'data' => $data,
            'totalRecords' => (int)$totalRecords,
            'currentPage' => $page,
            'pageSize' => $pageSize,
            'totalPages' => ceil($totalRecords / $pageSize)
        ]);
        
    } catch (Exception $e) {
        response()->json(['error' => $e->getMessage()], 500);
    }
});

// Create new income
$app->post('/incomes', function () use ($pdo) {
    $data = request()->get(['date', 'source', 'description', 'amount', 'category', 'paymentMethod', 'referenceId', 'createdBy', 'creationDate']);
    
    // Validate required fields
    $required = ['date', 'source', 'description', 'amount', 'category', 'paymentMethod'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            return response()->json("Field '$field' is required", 400);
        }
    }
    
    // Validate amount
    if (!is_numeric($data['amount']) || $data['amount'] <= 0) {
        return response()->json('Amount must be a positive number', 400);
    }
    
    $stmt = $pdo->prepare("
        INSERT INTO income (date, source, description, amount, category, paymentMethod, referenceId, createdBy, creationDate)
        VALUES (:date, :source, :description, :amount, :category, :paymentMethod, :referenceId, :createdBy, :creationDate)
    ");
    
    try {
        $stmt->execute([
            ':date' => $data['date'],
            ':source' => $data['source'],
            ':description' => $data['description'],
            ':amount' => $data['amount'],
            ':category' => $data['category'],
            ':paymentMethod' => $data['paymentMethod'],
            ':referenceId' => $data['referenceId'] ?? null,
            ':createdBy' => $data['createdBy'] ?? 1,
            ':creationDate' => $data['creationDate'] ?? date('Y-m-d')
        ]);
        
        response()->json(['message' => 'Income created successfully', 'id' => $pdo->lastInsertId()], 201);
    } catch (PDOException $e) {
        response()->json('Database error: ' . $e->getMessage(), 500);
    }
});

// Update income
$app->put('/incomes/{id}', function ($id) use ($pdo) {
    $data = request()->get(['date', 'source', 'description', 'amount', 'category', 'paymentMethod', 'referenceId']);
    
    // Check if income exists
    $checkStmt = $pdo->prepare("SELECT id FROM income WHERE id = :id");
    $checkStmt->execute([':id' => $id]);
    if (!$checkStmt->fetch()) {
        return response()->json('Income not found', 404);
    }
    
    // Build update query dynamically
    $updates = [];
    $params = [':id' => $id];
    
    foreach ($data as $key => $value) {
        if ($value !== null && $value !== '') {
            $updates[] = "$key = :$key";
            $params[":$key"] = $value;
        }
    }
    
    if (empty($updates)) {
        return response()->json('No data to update', 400);
    }
    
    $sql = "UPDATE income SET " . implode(', ', $updates) . " WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    
    try {
        $stmt->execute($params);
        response()->json(['message' => 'Income updated successfully']);
    } catch (PDOException $e) {
        response()->json('Database error: ' . $e->getMessage(), 500);
    }
});

// Delete income
$app->delete('/incomes/{id}', function ($id) use ($pdo) {
    $stmt = $pdo->prepare("DELETE FROM income WHERE id = :id");
    
    try {
        $stmt->execute([':id' => $id]);
        if ($stmt->rowCount() > 0) {
            response()->json(['message' => 'Income deleted successfully']);
        } else {
            response()->json('Income not found', 404);
        }
    } catch (PDOException $e) {
        response()->json('Database error: ' . $e->getMessage(), 500);
    }
});

// Bulk import incomes
$app->post('/incomes/bulk', function () use ($pdo) {
    $requestData = request()->get(['incomes']);
    $incomes = $requestData['incomes'] ?? [];
    
    if (empty($incomes)) {
        return response()->json('No income data provided', 400);
    }
    
    $stmt = $pdo->prepare("
        INSERT INTO income (date, source, description, amount, category, paymentMethod, referenceId, createdBy, creationDate)
        VALUES (:date, :source, :description, :amount, :category, :paymentMethod, :referenceId, :createdBy, :creationDate)
    ");
    
    $successCount = 0;
    $errors = [];
    
    foreach ($incomes as $index => $income) {
        try {
            $stmt->execute([
                ':date' => $income['date'] ?? date('Y-m-d'),
                ':source' => $income['source'] ?? 'Other',
                ':description' => $income['description'] ?? '',
                ':amount' => $income['amount'] ?? 0,
                ':category' => $income['category'] ?? 'Other Income',
                ':paymentMethod' => $income['paymentMethod'] ?? 'Cash',
                ':referenceId' => $income['referenceId'] ?? null,
                ':createdBy' => 1,
                ':creationDate' => date('Y-m-d')
            ]);
            $successCount++;
        } catch (PDOException $e) {
            $errors[] = "Row $index: " . $e->getMessage();
        }
    }
    
    response()->json([
        'message' => 'Bulk import completed',
        'recordsUploaded' => $successCount,
        'errors' => $errors
    ]);
});

/*------------------------------------EXPENDITURE API ENDPOINTS---------------------------------------- */

// Get all expenditures with pagination, filtering, and sorting
$app->get('/expenditures', function () use ($pdo) {
    try {
        $page = max(1, intval(request()->get('pageNumber') ?? 1));
        $pageSize = max(1, intval(request()->get('pageSize') ?? 5));
        
        // Simple query to test first
        $offset = ($page - 1) * $pageSize;
        $sql = "SELECT * FROM expenditure ORDER BY id DESC LIMIT $pageSize OFFSET $offset";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Count total
        $countStmt = $pdo->query('SELECT COUNT(*) FROM expenditure');
        $totalRecords = $countStmt->fetchColumn();
        
        response()->json([
            'data' => $data,
            'totalRecords' => (int)$totalRecords,
            'currentPage' => $page,
            'pageSize' => $pageSize,
            'totalPages' => ceil($totalRecords / $pageSize)
        ]);
        
    } catch (Exception $e) {
        response()->json(['error' => $e->getMessage()], 500);
    }
});

// Create new expenditure
$app->post('/expenditures', function () use ($pdo) {
    $data = request()->get(['date', 'payee', 'description', 'amount', 'category', 'paymentMethod', 'receiptNumber', 'createdBy', 'creationDate']);
    
    // Validate required fields
    $required = ['date', 'payee', 'description', 'amount', 'category', 'paymentMethod'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            return response()->json("Field '$field' is required", 400);
        }
    }
    
    // Validate amount
    if (!is_numeric($data['amount']) || $data['amount'] <= 0) {
        return response()->json('Amount must be a positive number', 400);
    }
    
    $stmt = $pdo->prepare("
        INSERT INTO expenditure (date, payee, description, amount, category, paymentMethod, receiptNumber, createdBy, creationDate)
        VALUES (:date, :payee, :description, :amount, :category, :paymentMethod, :receiptNumber, :createdBy, :creationDate)
    ");
    
    try {
        $stmt->execute([
            ':date' => $data['date'],
            ':payee' => $data['payee'],
            ':description' => $data['description'],
            ':amount' => $data['amount'],
            ':category' => $data['category'],
            ':paymentMethod' => $data['paymentMethod'],
            ':receiptNumber' => $data['receiptNumber'] ?? null,
            ':createdBy' => $data['createdBy'] ?? 1,
            ':creationDate' => $data['creationDate'] ?? date('Y-m-d')
        ]);
        
        response()->json(['message' => 'Expenditure created successfully', 'id' => $pdo->lastInsertId()], 201);
    } catch (PDOException $e) {
        response()->json('Database error: ' . $e->getMessage(), 500);
    }
});

// Update expenditure
$app->put('/expenditures/{id}', function ($id) use ($pdo) {
    $data = request()->get(['date', 'payee', 'description', 'amount', 'category', 'paymentMethod', 'receiptNumber']);
    
    // Check if expenditure exists
    $checkStmt = $pdo->prepare("SELECT id FROM expenditure WHERE id = :id");
    $checkStmt->execute([':id' => $id]);
    if (!$checkStmt->fetch()) {
        return response()->json('Expenditure not found', 404);
    }
    
    // Build update query dynamically
    $updates = [];
    $params = [':id' => $id];
    
    foreach ($data as $key => $value) {
        if ($value !== null && $value !== '') {
            $updates[] = "$key = :$key";
            $params[":$key"] = $value;
        }
    }
    
    if (empty($updates)) {
        return response()->json('No data to update', 400);
    }
    
    $sql = "UPDATE expenditure SET " . implode(', ', $updates) . " WHERE id = :id";
    $stmt = $pdo->prepare($sql);
      try {
        $stmt->execute($params);
        response()->json(['message' => 'Expenditure updated successfully']);
    } catch (PDOException $e) {
        response()->json('Database error: ' . $e->getMessage(), 500);
    }
});

// Get income sources
$app->get('/income-sources', function () use ($pdo) {
    $stmt = $pdo->query('SELECT * FROM income_sources WHERE isActive = 1 ORDER BY name');
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    response()->json($data);
});

// Get income categories
$app->get('/income-categories', function () use ($pdo) {
    $stmt = $pdo->query('SELECT * FROM income_categories WHERE isActive = 1 ORDER BY name');
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    response()->json($data);
});

// Get expenditure categories
$app->get('/expenditure-categories', function () use ($pdo) {
    $stmt = $pdo->query('SELECT * FROM expenditure_categories WHERE isActive = 1 ORDER BY name');
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    response()->json($data);
});

// Get payment methods
$app->get('/payment-methods', function () use ($pdo) {
    $stmt = $pdo->query('SELECT * FROM payment_methods WHERE isActive = 1 ORDER BY name');
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    response()->json($data);
});

/*------------------------------------FINANCIAL REPORTS API ENDPOINTS---------------------------------------- */

// Get Income Statement Report
$app->get('/reports/income-statement', function () use ($pdo) {
    $startDate = request()->get('startDate');
    $endDate = request()->get('endDate');
    
    // Set default date range if not provided (current month)
    if (!$startDate || !$endDate) {
        $startDate = date('Y-m-01'); // First day of current month
        $endDate = date('Y-m-t');    // Last day of current month
    }
    
    try {
        // Get total income
        $incomeStmt = $pdo->prepare("
            SELECT COALESCE(SUM(amount), 0) as totalIncome 
            FROM income 
            WHERE date BETWEEN :start_date AND :end_date
        ");
        $incomeStmt->execute(['start_date' => $startDate, 'end_date' => $endDate]);
        $totalIncome = $incomeStmt->fetchColumn();        // Get income by category
        $incomeByCategoryStmt = $pdo->prepare("
            SELECT 
                ic.name as category,
                COALESCE(SUM(i.amount), 0) as total
            FROM income i
            LEFT JOIN income_categories ic ON i.category = ic.id
            WHERE i.date BETWEEN :start_date AND :end_date
            GROUP BY ic.name
            ORDER BY total DESC
        ");
        $incomeByCategoryStmt->execute(['start_date' => $startDate, 'end_date' => $endDate]);
        $incomeByCategory = $incomeByCategoryStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get total expenditure
        $expenditureStmt = $pdo->prepare("
            SELECT COALESCE(SUM(amount), 0) as totalExpenditure 
            FROM expenditure 
            WHERE date BETWEEN :start_date AND :end_date
        ");
        $expenditureStmt->execute(['start_date' => $startDate, 'end_date' => $endDate]);
        $totalExpenditure = $expenditureStmt->fetchColumn();
          // Get expenditure by category
        $expenditureByCategoryStmt = $pdo->prepare("
            SELECT 
                e.category,
                COALESCE(SUM(e.amount), 0) as total
            FROM expenditure e
            WHERE e.date BETWEEN :start_date AND :end_date
            GROUP BY e.category
            ORDER BY total DESC
        ");
        $expenditureByCategoryStmt->execute(['start_date' => $startDate, 'end_date' => $endDate]);
        $expenditureByCategory = $expenditureByCategoryStmt->fetchAll(PDO::FETCH_ASSOC);
        
        $netIncome = $totalIncome - $totalExpenditure;
        
        // Calculate percentages for income categories
        $incomeByCategory = array_map(function($item) use ($totalIncome) {
            $percentage = $totalIncome > 0 ? ($item['total'] / $totalIncome) * 100 : 0;
            return [
                'category' => $item['category'],
                'total' => floatval($item['total']),
                'percentage' => round($percentage, 2)
            ];
        }, $incomeByCategory);
        
        // Calculate percentages for expenditure categories
        $expenditureByCategory = array_map(function($item) use ($totalExpenditure) {
            $percentage = $totalExpenditure > 0 ? ($item['total'] / $totalExpenditure) * 100 : 0;
            return [
                'category' => $item['category'],
                'total' => floatval($item['total']),
                'percentage' => round($percentage, 2)
            ];
        }, $expenditureByCategory);
          $report = [
            'period' => [
                'startDate' => $startDate,
                'endDate' => $endDate
            ],            'totalIncome' => floatval($totalIncome),
            'totalExpenditure' => floatval($totalExpenditure),
            'netIncome' => floatval($netIncome),
            'incomeByCategory' => $incomeByCategory,
            'expenditureByCategory' => $expenditureByCategory
        ];
        
        response()->json($report);
    } catch (Exception $e) {
        response()->json(['error' => 'Failed to generate income statement: ' . $e->getMessage()], 500);
    }
});

// Get Cash Flow Report
$app->get('/reports/cash-flow', function () use ($pdo) {
    $startDate = request()->get('startDate');
    $endDate = request()->get('endDate');
    
    // Set default date range if not provided (current month)
    if (!$startDate || !$endDate) {
        $startDate = date('Y-m-01'); // First day of current month
        $endDate = date('Y-m-t');    // Last day of current month
    }
      try {
        // Get daily cash flow data
        $cashFlowStmt = $pdo->prepare("
            SELECT 
                date,
                COALESCE(income_amount, 0) as income,
                COALESCE(expenditure_amount, 0) as expenditure,
                (COALESCE(income_amount, 0) - COALESCE(expenditure_amount, 0)) as netFlow
            FROM (
                SELECT 
                    date,
                    SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END) as income_amount,
                    SUM(CASE WHEN transaction_type = 'expenditure' THEN -amount ELSE 0 END) as expenditure_amount
                FROM (
                    SELECT 'income' as transaction_type, date, amount FROM income
                    WHERE date BETWEEN :start_date AND :end_date
                    UNION ALL
                    SELECT 'expenditure' as transaction_type, date, amount FROM expenditure
                    WHERE date BETWEEN :start_date AND :end_date
                ) combined_transactions
                GROUP BY date
                ORDER BY date
            ) daily_flow
        ");
        $cashFlowStmt->execute(['start_date' => $startDate, 'end_date' => $endDate]);
        $dailyCashFlow = $cashFlowStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate running balance (assuming starting balance of 0)
        $runningBalance = 0;
        $cashFlowData = [];
        
        foreach ($dailyCashFlow as $day) {
            $runningBalance += floatval($day['netFlow']);
            $cashFlowData[] = [
                'date' => $day['date'],
                'income' => floatval($day['income']),
                'expenditure' => floatval($day['expenditure']),
                'netFlow' => floatval($day['netFlow']),
                'runningBalance' => $runningBalance
            ];
        }
        
        // Get period totals
        $totalIncome = array_sum(array_column($cashFlowData, 'income'));
        $totalExpenditure = array_sum(array_column($cashFlowData, 'expenditure'));
        $netCashFlow = $totalIncome - $totalExpenditure;
          $report = [
            'period' => [
                'startDate' => $startDate,
                'endDate' => $endDate
            ],
            'openingBalance' => 0, // Could be made configurable
            'totalCashInflows' => $totalIncome,
            'totalCashOutflows' => abs($totalExpenditure), // Make positive for display
            'netCashFlow' => $netCashFlow,
            'closingBalance' => $runningBalance
        ];
        
        response()->json($report);
    } catch (Exception $e) {
        response()->json(['error' => 'Failed to generate cash flow report: ' . $e->getMessage()], 500);
    }
});

// Get Expenditure by Category Report
$app->get('/reports/expenditure-by-category', function () use ($pdo) {
    $startDate = request()->get('startDate');
    $endDate = request()->get('endDate');
    
    // Set default date range if not provided (current month)
    if (!$startDate || !$endDate) {
        $startDate = date('Y-m-01'); // First day of current month
        $endDate = date('Y-m-t');    // Last day of current month
    }
    
    try {        // Get expenditure by category with details
        $expenditureStmt = $pdo->prepare("
            SELECT 
                e.category,
                COUNT(e.id) as transactionCount,
                COALESCE(SUM(e.amount), 0) as totalAmount,
                COALESCE(AVG(e.amount), 0) as averageAmount,
                COALESCE(MIN(e.amount), 0) as minAmount,
                COALESCE(MAX(e.amount), 0) as maxAmount
            FROM expenditure e
            WHERE e.date BETWEEN :start_date AND :end_date
            GROUP BY e.category
            ORDER BY totalAmount DESC
        ");
        $expenditureStmt->execute(['start_date' => $startDate, 'end_date' => $endDate]);
        $expenditureByCategory = $expenditureStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate total and percentages
        $grandTotal = array_sum(array_column($expenditureByCategory, 'totalAmount'));
          $categoryData = array_map(function($item) use ($grandTotal) {
            $percentage = $grandTotal > 0 ? ($item['totalAmount'] / $grandTotal) * 100 : 0;
            return [
                'category' => $item['category'],
                'total' => floatval($item['totalAmount']),
                'percentage' => round($percentage, 2)
            ];
        }, $expenditureByCategory);
        
        $report = [
            'period' => [
                'startDate' => $startDate,
                'endDate' => $endDate
            ],
            'totalExpenditure' => floatval($grandTotal),
            'categories' => $categoryData
        ];
        
        response()->json($report);
    } catch (Exception $e) {
        response()->json(['error' => 'Failed to generate expenditure by category report: ' . $e->getMessage()], 500);
    }
});

// Get Income by Source Report
$app->get('/reports/income-by-source', function () use ($pdo) {
    $startDate = request()->get('startDate');
    $endDate = request()->get('endDate');
    
    // Set default date range if not provided (current month)
    if (!$startDate || !$endDate) {
        $startDate = date('Y-m-01'); // First day of current month
        $endDate = date('Y-m-t');    // Last day of current month
    }
    
    try {        // Get income by source with details
        $incomeStmt = $pdo->prepare("
            SELECT 
                ins.name as source,
                COUNT(i.id) as transactionCount,
                COALESCE(SUM(i.amount), 0) as totalAmount,
                COALESCE(AVG(i.amount), 0) as averageAmount,
                COALESCE(MIN(i.amount), 0) as minAmount,
                COALESCE(MAX(i.amount), 0) as maxAmount
            FROM income i
            LEFT JOIN income_sources ins ON i.source = ins.id
            WHERE i.date BETWEEN :start_date AND :end_date
            GROUP BY ins.name
            ORDER BY totalAmount DESC
        ");
        $incomeStmt->execute(['start_date' => $startDate, 'end_date' => $endDate]);
        $incomeBySource = $incomeStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate total and percentages
        $grandTotal = array_sum(array_column($incomeBySource, 'totalAmount'));
          $sourceData = array_map(function($item) use ($grandTotal) {
            $percentage = $grandTotal > 0 ? ($item['totalAmount'] / $grandTotal) * 100 : 0;
            return [
                'source' => $item['source'],
                'total' => floatval($item['totalAmount']),
                'percentage' => round($percentage, 2)
            ];
        }, $incomeBySource);
        
        $report = [
            'period' => [
                'startDate' => $startDate,
                'endDate' => $endDate
            ],
            'totalIncome' => floatval($grandTotal),
            'sources' => $sourceData
        ];
        
        response()->json($report);
    } catch (Exception $e) {
        response()->json(['error' => 'Failed to generate income by source report: ' . $e->getMessage()], 500);
    }
});

// Run the Leaf app
$app->run();
