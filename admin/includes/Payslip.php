
<?php
require_once __DIR__ . '/../../vendor/autoload.php';
require_once 'Admin.php';
require_once 'Logger.php'; // Add this line

// Load environment variables
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../');
$dotenv->load();

// Remove TCPDF from use statement (it's a global class, not namespaced)
use setasign\Fpdi\Fpdi;
use Spatie\PdfToText\Pdf;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Payslip {
    private $db;
    private $logger;

    public function __construct() {
        $this->db = new Database();
        $this->logger = new Logger();
          // Log initialization
        $this->logger->info("Payslip class initialized", [
            'php_version' => PHP_VERSION,
            'memory_limit' => ini_get('memory_limit')
        ]);
    }

    /**
     * Upload a payslip to the database
     * 
     * @param string $ippisNo Staff IPPIS number
     * @param int $categoryId Category ID
     * @param int $subCategoryId Sub-category ID
     * @param string $year Year of payslip
     * @param string $month Month of payslip
     * @param string $docPath Path to uploaded document
     * @param string $docName Generated document name
     * @return bool|string Returns true on success, "duplicate" if duplicate found, or false on failure
     */
   // Public method to generate document name
   public function generateDocName($month, $year) {
    $docNumber = str_pad($this->getNextDocNumber(), 3, '0', STR_PAD_LEFT);
    return $docNumber . strtoupper($month) . $year;
}

// Private helper to get next document number
private function getNextDocNumber() {
    $query = "SELECT MAX(CAST(SUBSTRING(Doc_Name, 1, 3) AS UNSIGNED)) as max_num 
             FROM upload_payslip";
    try {
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return ($result['max_num'] ?? 0) + 1;
    } catch (PDOException $e) {
        error_log("Error getting next document number: " . $e->getMessage());
        return 1;
    }
}

// Check for existing payslip
public function payslipExists($docName, $year, $month, $categoryId, $subCategoryId) {
    $query = "SELECT COUNT(*) FROM upload_payslip 
             WHERE Doc_Name = :doc_name 
             AND Year = :year 
             AND Month = :month
             AND Cat_Id = :cat_id
             AND Sub_Cat_Id = :sub_cat_id";
    
    try {
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':doc_name', $docName);
        $stmt->bindParam(':year', $year);
        $stmt->bindParam(':month', $month);
        $stmt->bindParam(':cat_id', $categoryId);
        $stmt->bindParam(':sub_cat_id', $subCategoryId);
        
        $stmt->execute();
        return $stmt->fetchColumn() > 0;
    } catch (PDOException $e) {
        error_log("Error checking payslip existence: " . $e->getMessage());
        return false;
    }
}

// Upload payslip method (using auto-increment)
// public function uploadPayslip($categoryId, $subCategoryId, $year, $month, $docPath, $docName) {
//     // Check for duplicate
//     if ($this->payslipExists($docName, $year, $month, $categoryId, $subCategoryId)) {
//         return "duplicate";
//     }

//     $query = "INSERT INTO upload_payslip 
//              (Cat_Id, Sub_Cat_Id, Year, Month, Doc_Upload, Doc_Name) 
//              VALUES (:cat_id, :sub_cat_id, :year, :month, :doc_upload, :doc_name)";

//     try {
//         $stmt = $this->db->prepare($query);
//         $stmt->bindParam(':cat_id', $categoryId, PDO::PARAM_INT);
//         $stmt->bindParam(':sub_cat_id', $subCategoryId, PDO::PARAM_INT);
//         $stmt->bindParam(':year', $year);
//         $stmt->bindParam(':month', $month);
//         $stmt->bindParam(':doc_upload', $docPath);
//         $stmt->bindParam(':doc_name', $docName);
        
//         return $stmt->execute();
//     } catch (PDOException $e) {
//         error_log("Payslip upload error: " . $e->getMessage());
//         return false;
//     }
// }

public function uploadPayslip($categoryId, $subCategoryId, $year, $month, $docPath, $docName) {
    // Log the attempt
    error_log("[" . date('Y-m-d H:i:s') . "] uploadPayslip called with: " . 
              "cat=$categoryId, subcat=$subCategoryId, year=$year, month=$month, " .
              "path=" . basename($docPath) . ", name=$docName\n", 3, '/home4/uchibada/public_html/payslip/logs/payslip_debug.log');
    
    // Check for duplicate
    if ($this->payslipExists($docName, $year, $month, $categoryId, $subCategoryId)) {
        error_log("[" . date('Y-m-d H:i:s') . "] Duplicate found, returning 'duplicate'\n", 3, '/home4/uchibada/public_html/payslip/logs/payslip_debug.log');
        return "duplicate";
    }

    $query = "INSERT INTO upload_payslip 
             (Cat_Id, Sub_Cat_Id, Year, Month, Doc_Upload, Doc_Name) 
             VALUES (:cat_id, :sub_cat_id, :year, :month, :doc_upload, :doc_name)";

    try {
        // Check if we have a database connection
        if (!$this->db) {
            error_log("[" . date('Y-m-d H:i:s') . "] Database connection is null in Payslip class\n", 3, '/home4/uchibada/public_html/payslip/logs/payslip_debug.log');
            
            // Try to get connection from global
            if (isset($GLOBALS['db']) && $GLOBALS['db'] instanceof PDO) {
                $this->db = $GLOBALS['db'];
                error_log("[" . date('Y-m-d H:i:s') . "] Using global db connection\n", 3, '/home4/uchibada/public_html/payslip/logs/payslip_debug.log');
            } else {
                // Create new connection
                require_once dirname(__DIR__, 2) . '/includes/config.php';
                $database = new Database();
                $this->db = $database->connect();
                error_log("[" . date('Y-m-d H:i:s') . "] Created new database connection\n", 3, '/home4/uchibada/public_html/payslip/logs/payslip_debug.log');
            }
        }
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':cat_id', $categoryId, PDO::PARAM_INT);
        $stmt->bindParam(':sub_cat_id', $subCategoryId, PDO::PARAM_INT);
        $stmt->bindParam(':year', $year, PDO::PARAM_INT);
        $stmt->bindParam(':month', $month);
        $stmt->bindParam(':doc_upload', $docPath);
        $stmt->bindParam(':doc_name', $docName);
        
        $result = $stmt->execute();
        
        if ($result) {
            $insertId = $this->db->lastInsertId();
            error_log("[" . date('Y-m-d H:i:s') . "] Insert successful! ID: $insertId\n", 3, '/home4/uchibada/public_html/payslip/logs/payslip_debug.log');
        } else {
            $errorInfo = $stmt->errorInfo();
            error_log("[" . date('Y-m-d H:i:s') . "] Insert failed. Error: " . print_r($errorInfo, true) . "\n", 3, '/home4/uchibada/public_html/payslip/logs/payslip_debug.log');
        }
        
        return $result;
    } catch (PDOException $e) {
        error_log("[" . date('Y-m-d H:i:s') . "] PDO Exception: " . $e->getMessage() . "\n", 3, '/home4/uchibada/public_html/payslip/logs/payslip_debug.log');
        error_log("[" . date('Y-m-d H:i:s') . "] Error Code: " . $e->getCode() . "\n", 3, '/home4/uchibada/public_html/payslip/logs/payslip_debug.log');
        return false;
    }
}

  // Get distinct years from upload_payslip table
  public function getDistinctYears() {
    $query = "SELECT DISTINCT Year FROM upload_payslip ORDER BY Year DESC";
    $stmt = $this->db->prepare($query);
    $stmt->execute();
    
    $years = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $years[] = $row['Year'];
    }
    
    return $years;
}

private function isValidSixDigitIppis($identifier) {
    // Check if it's exactly 6 digits and numeric
    return preg_match('/^[0-9]{6}$/', $identifier);
}

/**
 * Validate if identifier is a GIFMIS number (starts with P)
 */
private function isGifmisNumber($identifier) {
    // Check if it starts with P
    return preg_match('/^P/i', $identifier);
}

// In your Payslip class
public function getAllPayslips($limit = 25, $offset = 0, $search = '') {
    $query = "SELECT p.*, c.Cat_Name as Category, sc.Sub_Cat_Name as Sub_Category 
              FROM upload_payslip p
              LEFT JOIN category c ON p.Cat_Id = c.Id
              LEFT JOIN subcategory sc ON p.Sub_Cat_Id = sc.Id";
    
    // Add WHERE clause only if search term exists
    if (!empty($search)) {
        $query .= " WHERE p.Year LIKE CONCAT('%', :search, '%') 
                    OR p.Month LIKE CONCAT('%', :search, '%')
                    OR p.Doc_Name LIKE CONCAT('%', :search, '%')
                    OR c.Cat_Name LIKE CONCAT('%', :search, '%')
                    OR sc.Sub_Cat_Name LIKE CONCAT('%', :search, '%')";
    }
    
    $query .= " ORDER BY p.Year DESC, p.Month DESC
               LIMIT :limit OFFSET :offset";
    
    $stmt = $this->db->prepare($query);
    
    // Bind parameters
    if (!empty($search)) {
        $stmt->bindValue(':search', $search);
    }
    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
public function countAllPayslips($search = '') {
    $query = "SELECT COUNT(*) 
              FROM upload_payslip p
              LEFT JOIN category c ON p.Cat_Id = c.Id
              LEFT JOIN subcategory sc ON p.Sub_Cat_Id = sc.Id";
    
    if (!empty($search)) {
        $query .= " WHERE p.Year LIKE CONCAT('%', :search, '%') 
                   OR p.Month LIKE CONCAT('%', :search, '%')
                   OR p.Doc_Name LIKE CONCAT('%', :search, '%')
                   OR c.Cat_Name LIKE CONCAT('%', :search, '%')
                   OR sc.Sub_Cat_Name LIKE CONCAT('%', :search, '%')";
    }
    
    $stmt = $this->db->prepare($query);
    
    if (!empty($search)) {
        $stmt->bindValue(':search', $search);
    }
    
    $stmt->execute();
    return $stmt->fetchColumn();
}

// Get distinct categories by joining with categories table
public function getDistinctCategories() {
    $query = "SELECT c.Id, c.Cat_Name 
              FROM category c
              ORDER BY c.Cat_Name";
    $stmt = $this->db->prepare($query);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

//Get subcategories by category ID 
public function getSubcategoriesByCategory($categoryId) {
    $query = "SELECT Id, Cat_Id, Sub_Cat_Name 
              FROM subcategory
              WHERE Cat_Id = :cat_id
              ORDER BY Sub_Cat_Name";
    
    $stmt = $this->db->prepare($query);
    $stmt->bindParam(':cat_id', $categoryId, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

public function getCategoryNameById($catId) {
    try {
        $query = "SELECT Cat_Name FROM category WHERE Id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$catId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['Cat_Name'] : 'Unknown Category';
    } catch (PDOException $e) {
        error_log("Category name error: " . $e->getMessage());
        return 'Category Error';
    }
}

public function getSubCategoryNameById($subCatId) {
    try {
        $query = "SELECT Sub_Cat_Name FROM subcategory WHERE Id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$subCatId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['Sub_Cat_Name'] : 'Unknown Sub-Category';
    } catch (PDOException $e) {
        error_log("Sub-category name error: " . $e->getMessage());
        return 'Sub-Category Error';
    }
}

public function getPayslipById($id) {
    try {
        $query = "SELECT * FROM upload_payslip WHERE Id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Payslip getById error: " . $e->getMessage());
        return false;
    }
}

public function deletePayslip($id) {
    $query = "DELETE FROM upload_payslip WHERE Id = ?";
    $stmt = $this->db->prepare($query);
    return $stmt->execute([$id]);
}


private function logEmailAttempt($payslipId, $staffId, $email, $status, $errorMessage, $month, $year, $identifier) {
    $sql = "INSERT INTO payslip_email_log (
                payslip_id, 
                staff_id, 
                email, 
                status, 
                error_message,
                month,
                year,
                identifier
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $this->db->prepare($sql);
    return $stmt->execute([
        $payslipId,
        $staffId,
        $email,
        $status,
        $errorMessage,
        $month,
        $year,
        $identifier
    ]);
}

      public function sendIndividualPayslip($year, $month, $category, $subcategory, $identifier) {
        // Start logging this request
        $this->logger->logStep("START sendIndividualPayslip", [
            'year' => $year,
            'month' => $month,
            'category' => $category,
            'subcategory' => $subcategory,
            'identifier' => $identifier,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        
        // Add memory management
        ini_set('memory_limit', '512M');
        set_time_limit(300);
        
        $tempPdfPath = null;
        
        try {
            // 1. Find the uploaded document
            $this->logger->info("Looking for payslip document...");
            $document = $this->findPayslipDocument($year, $month, $category, $subcategory);
            
            if (!$document) {
                $this->logger->error("No payslip document found", [
                    'year' => $year,
                    'month' => $month,
                    'category' => $category,
                    'subcategory' => $subcategory
                ]);
                return "No payslip document found for $month $year";
            }
            
            $this->logger->info("Document found", [
                'document_id' => $document['Id'] ?? 'N/A',
                'file_path' => $document['Doc_Upload'],
                'file_exists' => file_exists($document['Doc_Upload']),
                'file_size' => file_exists($document['Doc_Upload']) ? filesize($document['Doc_Upload']) : 0
            ]);

            // 2. Find the page with the identifier
            $this->logger->info("Searching for identifier in PDF...");
            $pageNumber = $this->findPageWithIdentifierOptimized($document['Doc_Upload'], $identifier);
            
            if ($pageNumber === false) {
                // Fallback to standard method
                $this->logger->warning("Optimized search failed, trying standard method");
                $pageNumber = $this->findPageWithIdentifier($document['Doc_Upload'], $identifier);
            }
            
            if ($pageNumber === false) {
                $this->logger->error("Identifier not found in PDF", [
                    'identifier' => $identifier,
                    'file_path' => $document['Doc_Upload']
                ]);
                return "No payslip found for identifier $identifier";
            }
            
            $this->logger->info("Identifier found on page", ['page_number' => $pageNumber]);

            // 3. Extract the specific page
            $this->logger->info("Extracting PDF page...");
            $tempPdfPath = $this->extractPdfPage($document['Doc_Upload'], $pageNumber, $identifier);
            
            if (!$tempPdfPath) {
                $this->logger->error("Failed to extract PDF page");
                return "Failed to extract PDF page for $identifier";
            }
            
            $this->logger->info("PDF extracted successfully", ['temp_file' => $tempPdfPath]);

            // 4. Find staff details
            $this->logger->info("Looking up staff details...");
            $staffData = $this->findStaffDetails($identifier);
            
            if (!$staffData || !$staffData['email']) {
                $this->logger->error("Staff not found or no email", [
                    'identifier' => $identifier,
                    'staff_found' => !empty($staffData),
                    'has_email' => !empty($staffData['email'])
                ]);
                
                if ($tempPdfPath && file_exists($tempPdfPath)) {
                    unlink($tempPdfPath);
                }
                return "No staff found with the provided IPPIS/File number";
            }
            
            $this->logger->info("Staff found", [
                'staff_id' => $staffData['Id'] ?? 'N/A',
                'name' => $staffData['FirstName'] ?? 'N/A',
                'email' => $staffData['email']
            ]);

            // 5. Prepare email content
            $subject = "Payslip $identifier for $month $year";
            $greeting = isset($staffData['FirstName']) ? "Dear {$staffData['FirstName']}" : "Dear Staff";
            $body = "$greeting,\n\nPlease find attached your payslip for $month $year.\n\nBest regards,\n\nFinance and Accounts Department\nUCH, Ibadan.\n\nPowered By Information Technology Department.\nUCH, Ibadan.";
            $filename = "payslip_" . preg_replace('/[^a-zA-Z0-9]/', '', $month) . "_$year.pdf";
            
            $this->logger->info("Prepared email content", [
                'subject' => $subject,
                'filename' => $filename
            ]);

            // 6. Send email
            $this->logger->info("Sending email...");
            $result = $this->sendEmailWithAttachment(
                $staffData['email'],
                $subject,
                $body,
                $tempPdfPath,
                $filename
            );

            // 7. Log the result
            $this->logger->info("Email sending result", [
                'success' => $result === true,
                'result' => is_string($result) ? $result : 'boolean result'
            ]);
            
            try {
                $this->logEmailAttempt(
                    $document['Id'] ?? null,
                    $staffData['Id'] ?? null,
                    $staffData['email'] ?? null,
                    $result === true ? 'success' : 'failed',
                    $result === true ? null : $result,
                    $month,
                    $year,
                    $identifier
                );
                $this->logger->info("Email attempt logged to database");
            } catch (Exception $e) {
                $this->logger->logException($e, "Failed to log email attempt");
            }

            if ($result === true) {
                $this->logger->logStep("COMPLETE sendIndividualPayslip - SUCCESS", [
                    'identifier' => $identifier,
                    'email' => $staffData['email'],
                    'page' => $pageNumber
                ]);
                return true;
            } else {
                $this->logger->error("Email sending failed", ['error' => $result]);
                return "Failed to send email: " . $result;
            }
            
        } catch (Exception $e) {
            $this->logger->logException($e, "sendIndividualPayslip failed");
            return "System error processing payslip: " . $e->getMessage();
        } finally {
            // Clean up temp file
            if ($tempPdfPath && file_exists($tempPdfPath)) {
                if (unlink($tempPdfPath)) {
                    $this->logger->info("Temp file cleaned up", ['file' => $tempPdfPath]);
                } else {
                    $this->logger->warning("Failed to delete temp file", ['file' => $tempPdfPath]);
                }
            }
        }
    }


/**
 * Find staff details by identifier (IPPIS or File number)
 * @param string $identifier IPPIS or File number
 * @return array|false Staff data or false if not found
 */
private function findStaffDetails($identifier) {
        // First try IPPIS number
        $query = "SELECT Id, FirstName, Email as email FROM staff WHERE IppisNo = :identifier LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':identifier', $identifier);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($result) {
            return $result;
        }
        
        // If not found, try File number (for GIFMIS)
        $query = "SELECT Id, FirstName, Email as email FROM staff WHERE FileNo = :identifier LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':identifier', $identifier);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }


 public function findPayslipDocument($year, $month, $category, $subcategory) {
        // FIXED: Added Id field to SELECT
        $query = "SELECT Id, Doc_Upload FROM upload_payslip 
                  WHERE Year = ? AND Month = ? AND Cat_Id = ? AND Sub_Cat_Id = ? LIMIT 1";
        
        error_log("Executing query: $query with params: $year, $month, $category, $subcategory");

        $stmt = $this->db->prepare($query);
        $stmt->execute([$year, $month, $category, $subcategory]);
        $document = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$document) {
            error_log("NO DOCUMENT FOUND IN THE DATABASE for $month $year, cat: $category, subcat: $subcategory");
            return false;
        }

        // FIXED: Check both relative and absolute paths
        $uploadBase = __DIR__ . '/../../admin/uploads/payslips/';
        $filename = basename($document['Doc_Upload']);
        
        // Try absolute path first
        if (file_exists($document['Doc_Upload'])) {
            $filepath = $document['Doc_Upload'];
        } 
        // Try relative path from uploads directory
        elseif (file_exists($uploadBase . $filename)) {
            $filepath = realpath($uploadBase . $filename);
        }
        // Try the path as stored in database
        elseif (file_exists($filename)) {
            $filepath = realpath($filename);
        } else {
            error_log("FILE NOT FOUND ON DISK: " . $document['Doc_Upload']);
            error_log("Tried paths: " . $document['Doc_Upload'] . ", " . $uploadBase . $filename . ", " . $filename);
            return false;
        }

        error_log("Found document: " . print_r($document, true));
        $document['Doc_Upload'] = $filepath;
        return $document;
    }

public function debugFindDocument($year, $month, $category, $subcategory) {
    echo "Debug: Searching for document with:<br>";
    echo "Year: $year<br>";
    echo "Month: $month<br>";
    echo "Category: $category<br>";
    echo "Subcategory: $subcategory<br><br>";
    
    // Check what's in the database
    $query = "SELECT * FROM upload_payslip WHERE Year = ? AND Month = ? AND Cat_Id = ? AND Sub_Cat_Id = ?";
    $stmt = $this->db->prepare($query);
    $stmt->execute([$year, $month, $category, $subcategory]);
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Database results: " . count($result) . " records found<br>";
    
    if (count($result) > 0) {
        echo "<pre>";
        print_r($result);
        echo "</pre>";
        
        // Check file existence
        foreach ($result as $doc) {
            $filePath = $doc['Doc_Upload'];
            echo "File path: $filePath<br>";
            echo "File exists: " . (file_exists($filePath) ? 'YES' : 'NO') . "<br><br>";
        }
    }
    
    return $result;
}


/**
 * Find page containing identifier in PDF using FPDI/TCPDF (memory efficient)
 * @param string $filePath Path to the PDF file
 * @param string $identifier Staff IPPIS/File number to search for
 * @return int|false Page number if found, false if not found
 */
 private function findPageWithIdentifier($filePath, $identifier) {
   $this->logger->info("Searching for identifier in PDF", [
        'identifier' => $identifier,
        'file' => basename($filePath),
        'note' => 'Using command-line pdftotext for text extraction'
    ]);
    
    // Use command-line pdftotext with fixed library path (most reliable and compatible)
    $pageNumber = $this->searchWithFixedPdftotextOptimized($filePath, $identifier);
    
    if ($pageNumber !== false) {
        return $pageNumber;
    }
    
    // Fallback to alternative method
    $pageNumber = $this->searchWithFixedPdftotext($filePath, $identifier);
    
    if ($pageNumber !== false) {
        return $pageNumber;
    }
    
    return false;
}

/**
 * Pure PHP method using TCPDF/FPDI (no external commands)
 */
private function findWithPurePHP($filePath, $identifier) {
    try {
        require_once __DIR__ . '/../../vendor/tecnickcom/tcpdf/tcpdf.php';
        
        // Create TCPDF instance
        $pdf = new TCPDF();
        
        // For TCPDF, we need to use a different approach to get page count
        // Method 1: Try to get page count using FPDI (which extends TCPDF)
        if (class_exists('setasign\Fpdi\Tcpdf\Fpdi')) {
            $fpdi = new setasign\Fpdi\Tcpdf\Fpdi();
            $pageCount = $fpdi->setSourceFile($filePath);
            $this->logger->info("Pure PHP (FPDI-TCPDF): PDF has $pageCount pages");
            
            // Use FPDI-TCPDF for searching
            return $this->searchWithFpdiTcpdf($fpdi, $filePath, $identifier, $pageCount);
        }
        
        // Method 2: Use regular FPDI if available
        if (class_exists('setasign\Fpdi\Fpdi')) {
            $fpdi = new setasign\Fpdi\Fpdi();
            $pageCount = $fpdi->setSourceFile($filePath);
            $this->logger->info("Pure PHP (FPDI): PDF has $pageCount pages");
            
            return $this->searchWithFpdi($fpdi, $filePath, $identifier, $pageCount);
        }
        
        // Method 3: Fallback - use command line to get page count
        $pageCount = $this->getPdfPageCountViaCommandLine($filePath);
        if (!$pageCount) {
            $pageCount = 100; // Default
        }
        
        $this->logger->info("Pure PHP (fallback): Assuming $pageCount pages");
        
        // Search using TCPDF's text extraction on each page
        return $this->searchWithTcpdfNative($filePath, $identifier, $pageCount);
        
    } catch (Exception $e) {
        $this->logger->error("Pure PHP method failed", ['error' => $e->getMessage()]);
    }
    
    return false;
}

/**
 * Search using FPDI-TCPDF
 */
private function searchWithFpdiTcpdf($fpdi, $filePath, $identifier, $pageCount) {
    $searchLimit = min(100, $pageCount);
    
    for ($pageNo = 1; $pageNo <= $searchLimit; $pageNo++) {
        try {
            // Import page
            $templateId = $fpdi->importPage($pageNo);
            
            // Add page with imported template
            $size = $fpdi->getTemplateSize($templateId);
            $fpdi->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $fpdi->useTemplate($templateId);
            
            // Extract text
            $text = $fpdi->getPageText();
            $text = preg_replace('/\s+/', ' ', $text);
            
            // Check for identifier
            if (preg_match('/IPPIS\s*Number\s*:\s*(\d{6})/i', $text, $matches)) {
                if (trim($matches[1]) === $identifier) {
                    return $pageNo;
                }
            }
            
            // Close page
            $fpdi->Close();
            
        } catch (Exception $e) {
            $this->logger->warning("Error on page $pageNo", ['error' => $e->getMessage()]);
            continue;
        }
        
        if ($pageNo % 20 === 0) {
            gc_collect_cycles();
        }
    }
    
    return false;
}

/**
 * Search using regular FPDI
 */
private function searchWithFpdi($fpdi, $filePath, $identifier, $pageCount) {
    $searchLimit = min(100, $pageCount);
    
    for ($pageNo = 1; $pageNo <= $searchLimit; $pageNo++) {
        try {
            // Import page
            $templateId = $fpdi->importPage($pageNo);
            
            // Create new FPDI instance for this page
            $pagePdf = new setasign\Fpdi\Fpdi();
            $pagePdf->AddPage();
            $pagePdf->useTemplate($templateId);
            
            // Extract text - FPDI doesn't have getPageText(), so we need to use TCPDF
            // We'll use a different approach
            
            // Instead, let's use the original approach with command line
            // but for now, skip to next method
            return false;
            
        } catch (Exception $e) {
            continue;
        }
    }
    
    return false;
}

/**
 * Search using TCPDF's native capabilities
 */
private function searchWithTcpdfNative($filePath, $identifier, $pageCount) {
    // This is tricky because TCPDF doesn't easily extract text from existing PDFs
    // Let's use a different approach entirely
    return $this->searchWithCommandLineWorkaround($filePath, $identifier);
}

/**
 * Get page count via command line with library fix
 */
private function getPdfPageCountViaCommandLine($filePath) {
    // Try with fixed library path
    $commands = [
        "LD_LIBRARY_PATH=/usr/lib/x86_64-linux-gnu pdftotext -f 1 -l 1000 '{$filePath}' /dev/null 2>&1 | grep -o '([0-9]*) pages' | grep -o '[0-9]*'",
        "LD_LIBRARY_PATH=/usr/lib/x86_64-linux-gnu pdfinfo '{$filePath}' 2>/dev/null | grep Pages: | awk '{print \$2}'",
        "LD_LIBRARY_PATH=/usr/lib/x86_64-linux-gnu qpdf --show-npages '{$filePath}' 2>/dev/null",
    ];
    
    foreach ($commands as $command) {
        exec($command, $output, $returnCode);
        if ($returnCode === 0 && isset($output[0]) && is_numeric($output[0])) {
            return (int)$output[0];
        }
    }
    
    return false;
}

/**
 * Search using command line with library fix (most reliable)
 */
private function searchWithCommandLineWorkaround($filePath, $identifier) {
    $this->logger->info("Using command line workaround for search");
    
    // Create a temporary file for output
    $tempFile = tempnam(sys_get_temp_dir(), 'pdf_text_');
    
    // Use pdftotext with fixed library path
    $command = "LD_LIBRARY_PATH=/usr/lib/x86_64-linux-gnu pdftotext -layout '" . 
               escapeshellarg($filePath) . "' '" . escapeshellarg($tempFile) . "' 2>&1";
    
    exec($command, $output, $returnCode);
    
    if ($returnCode !== 0 || !file_exists($tempFile)) {
        $this->logger->error("pdftotext command failed", [
            'command' => $command,
            'output' => $output,
            'return_code' => $returnCode
        ]);
        return false;
    }
    
    // Read the extracted text
    $fullText = file_get_contents($tempFile);
    $pages = explode("\f", $fullText);
    
    $this->logger->info("Extracted " . count($pages) . " pages");
    
    // Search each page
    foreach ($pages as $pageIndex => $pageText) {
        $pageNo = $pageIndex + 1;
        $text = preg_replace('/\s+/', ' ', $pageText);
        
        // Log first few pages for debugging
        if ($pageNo <= 3) {
            $this->logger->debug("Page $pageNo sample", ['sample' => substr($text, 0, 200)]);
        }
        
        // Your working regex
        if (preg_match('/IPPIS\s*Number\s*:\s*(\d{6})/i', $text, $matches)) {
            $extractedId = trim($matches[1]);
            $this->logger->info("Found IPPIS pattern on page $pageNo", [
                'extracted' => $extractedId,
                'full_match' => $matches[0]
            ]);
            
            if ($extractedId === $identifier) {
                $this->logger->info("✅ MATCH FOUND on page $pageNo!");
                unlink($tempFile);
                return $pageNo;
            }
        }
        
        // Also try direct search
        if (strpos($text, $identifier) !== false) {
            $this->logger->info("Direct match found on page $pageNo");
            unlink($tempFile);
            return $pageNo;
        }
        
        // Limit search to first 6000 pages
        if ($pageNo >= 6000) {
            break;
        }
    }
    
    unlink($tempFile);
    $this->logger->warning("Identifier not found in PDF");
    return false;
}

private function searchWithFixedPdftotextOptimized($filePath, $identifier) {
    $this->logger->info("Searching for '$identifier' with flexible patterns");
    
    // Extract ALL text once
    $tempFile = tempnam(sys_get_temp_dir(), 'pdf_all_');
    $command = sprintf('pdftotext -layout "%s" "%s"', $filePath, $tempFile);
    exec($command, $output, $returnCode);
    
    if ($returnCode !== 0 || !file_exists($tempFile)) {
        $this->logger->error("Failed to extract text");
        return false;
    }
    
    $fullText = file_get_contents($tempFile);
    $lines = explode("\n", $fullText);
    
    // DEBUG: Find the exact line
    foreach ($lines as $lineNumber => $line) {
        if (strpos($line, $identifier) !== false) {
            $this->logger->info("DEBUG: Found identifier on line $lineNumber", [
                'line' => $line,
                'line_length' => strlen($line),
                'has_ippis' => stripos($line, 'ippis') !== false
            ]);
            
            // Check what's actually on this line
            $cleanLine = preg_replace('/\s+/', ' ', $line);
            $this->logger->info("DEBUG: Cleaned line", ['clean_line' => $cleanLine]);
            
            // Try to match with regex
            if (preg_match('/IPPIS\s*Number\s*:\s*(\d{6})/i', $line, $matches)) {
                $this->logger->info("✅ Line regex matches!", ['match' => $matches[0]]);
            } else {
                $this->logger->warning("Line regex does NOT match");
                
                // Try different patterns
                $patterns = [
                    '/IPPIS\s*Number\s*:(\s+)(\d{6})/i',
                    '/IPPIS\s*Number\s*:\s{2,}(\d{6})/i',
                    '/IPPIS.*Number.*:.*(\d{6})/i',
                    '/IPPIS\s*Number[:\s]+(\d{6})/i',
                ];
                
                foreach ($patterns as $pattern) {
                    if (preg_match($pattern, $line, $matches)) {
                        $this->logger->info("Pattern matched: $pattern", ['match' => $matches[0]]);
                    }
                }
            }
        }
    }
    
    // Now search page by page
    $pages = explode("\f", $fullText);
    $this->logger->info("Searching " . count($pages) . " pages");
    
    foreach ($pages as $pageIndex => $pageText) {
        $pageNo = $pageIndex + 1;
        $text = preg_replace('/\s+/', ' ', $pageText);
        
        // Try multiple patterns
        $patterns = [
            '/IPPIS\s*Number\s*:\s*' . preg_quote($identifier, '/') . '/i',  // Original
            '/IPPIS\s*Number\s*:\s{2,}' . preg_quote($identifier, '/') . '/i', // 2+ spaces
            '/IPPIS\s*Number[:\s]+' . preg_quote($identifier, '/') . '/i',  // Colon optional with spaces
            '/IPPIS.*Number.*' . preg_quote($identifier, '/') . '/i',       // Anything between
        ];
        
        foreach ($patterns as $patternIndex => $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $this->logger->info("✅ Pattern #$patternIndex matched on page $pageNo", [
                    'pattern' => $pattern,
                    'match' => $matches[0],
                    'page_sample' => substr($text, 0, 200)
                ]);
                @unlink($tempFile);
                return $pageNo;
            }
        }
        
        // Also try simple string search
        if (stripos($text, "IPPIS Number: $identifier") !== false ||
            stripos($text, "IPPIS Number:  $identifier") !== false ||
            stripos($text, "IPPIS Number:$identifier") !== false) {
            $this->logger->info("✅ String match on page $pageNo");
            @unlink($tempFile);
            return $pageNo;
        }
        
        // Progress
        if ($pageNo % 100 === 0) {
            $this->logger->debug("Processed $pageNo pages");
        }
    }
    
    @unlink($tempFile);
    $this->logger->error("Identifier '$identifier' not found");
    return false;
}
/**
 * Use system pdftotext with fixed library path
 */
private function findWithSystemPdftotext($filePath, $identifier) {
    // Create a shell script with proper environment
    $shellScript = <<<SHELL
#!/bin/bash
# Fix library path for pdftotext
export LD_LIBRARY_PATH=/usr/lib/x86_64-linux-gnu:\$LD_LIBRARY_PATH
pdftotext -layout "$filePath" -
SHELL;
    
    $tempScript = tempnam(sys_get_temp_dir(), 'pdf_search_');
    file_put_contents($tempScript, $shellScript);
    chmod($tempScript, 0755);
    
    // Execute the script
    $output = shell_exec($tempScript);
    unlink($tempScript);
    
    if ($output) {
        $pages = explode("\f", $output);
        
        foreach ($pages as $pageIndex => $pageText) {
            $pageNo = $pageIndex + 1;
            $text = preg_replace('/\s+/', ' ', $pageText);
            
            if (preg_match('/IPPIS\s*Number\s*:\s*(\d{6})/i', $text, $matches)) {
                if (trim($matches[1]) === $identifier) {
                    return $pageNo;
                }
            }
            
            // Limit search to first 100 pages
            if ($pageNo >= 100) break;
        }
    }
    
    return false;
}

private function searchWithFixedPdftotext($filePath, $identifier) {
    $this->logger->info("Using fixed pdftotext method");
    
    // Create temp output file
    $tempFile = tempnam(sys_get_temp_dir(), 'pdf_extract_');
    
    // Build command with fixed library path
    $command = sprintf(
        'LD_LIBRARY_PATH=/usr/lib/x86_64-linux-gnu pdftotext -layout "%s" "%s" 2>&1',
        $filePath,
        $tempFile
    );
    
    exec($command, $output, $returnCode);
    
    if ($returnCode !== 0) {
        $this->logger->error("pdftotext failed", [
            'command' => $command,
            'output' => $output,
            'return_code' => $returnCode
        ]);
        
        // Try without LD_LIBRARY_PATH (might work if library was fixed)
        $command = sprintf('pdftotext -layout "%s" "%s"', $filePath, $tempFile);
        exec($command, $output, $returnCode);
        
        if ($returnCode !== 0) {
            @unlink($tempFile);
            return false;
        }
    }
    
    if (!file_exists($tempFile)) {
        $this->logger->error("Output file not created");
        return false;
    }
    
    // Read and process the text
    $fullText = file_get_contents($tempFile);
    @unlink($tempFile);
    
    if (empty($fullText)) {
        $this->logger->error("No text extracted from PDF");
        return false;
    }
    
    // Split by pages (form feed character)
    $pages = explode("\f", $fullText);
    $this->logger->info("Extracted " . count($pages) . " pages");
    
    // Search each page
    foreach ($pages as $pageIndex => $pageText) {
        $pageNo = $pageIndex + 1;
        
        // Clean the text
        $text = preg_replace('/\s+/', ' ', $pageText);
        
        // DEBUG: Log first 3 pages
        if ($pageNo <= 3) {
            $this->logger->debug("Page $pageNo sample", [
                'sample' => substr($text, 0, 300)
            ]);
        }
        
        // Your working regex pattern
        if (preg_match('/IPPIS\s*Number\s*:\s*(\d{6})/i', $text, $matches)) {
            $extractedId = trim($matches[1]);
            $this->logger->info("Found IPPIS on page $pageNo", [
                'extracted' => $extractedId,
                'full_match' => $matches[0]
            ]);
            
            if ($extractedId === $identifier) {
                $this->logger->info("✅ EXACT MATCH on page $pageNo!");
                return $pageNo;
            }
        }
        
        // Also check for direct number match
        if (preg_match('/\b' . preg_quote($identifier, '/') . '\b/', $text)) {
            $this->logger->info("Direct number match on page $pageNo");
            return $pageNo;
        }
        
        // Limit search for performance
        if ($pageNo >= 6000) {
            break;
        }
    }
    
    $this->logger->warning("Identifier '$identifier' not found in PDF");
    return false;
}
/**
 * Try using XAMPP's environment
 */
private function findWithXamppPdftotext($filePath, $identifier) {
    // First, check if we can run pdftotext from XAMPP's env
    $xamppPdftotext = '/opt/lampp/bin/pdftotext';
    
    if (!file_exists($xamppPdftotext)) {
        // Try to find system pdftotext with XAMPP library workaround
        $command = 'LD_LIBRARY_PATH=/usr/lib/x86_64-linux-gnu:/opt/lampp/lib pdftotext -layout ' . 
                   escapeshellarg($filePath) . ' - 2>/dev/null';
    } else {
        $command = escapeshellarg($xamppPdftotext) . ' -layout ' . 
                   escapeshellarg($filePath) . ' - 2>/dev/null';
    }
    
    $output = shell_exec($command);
    
    if ($output) {
        $pages = explode("\f", $output);
        
        foreach ($pages as $pageIndex => $pageText) {
            $pageNo = $pageIndex + 1;
            $text = preg_replace('/\s+/', ' ', $pageText);
            
            if (preg_match('/IPPIS\s*Number\s*:\s*(\d{6})/i', $text, $matches)) {
                if (trim($matches[1]) === $identifier) {
                    return $pageNo;
                }
            }
            
            if ($pageNo >= 100) break;
        }
    }
    
    return false;
}
    private function debugTextExtraction($filePath, $pageNumber) {
    $this->logger->info("Debugging text extraction for page $pageNumber");
    
    try {
        // Method 1: Using Spatie (what we're currently using)
        if (class_exists('Spatie\PdfToText\Pdf')) {
            $text = (new Spatie\PdfToText\Pdf())
                ->setPdf($filePath)
                ->setOptions(['-f', $pageNumber, '-l', $pageNumber, '-layout'])
                ->text();
            
            $this->logger->info("Spatie extracted text (first 500 chars):", [
                'text' => substr($text, 0, 500)
            ]);
            
            // Test the regex on this text
            if (preg_match('/IPPIS\s*Number\s*:\s*(\d{6})/i', $text, $matches)) {
                $this->logger->info("✅ Regex matches Spatie text!", [
                    'match' => $matches[0],
                    'extracted_id' => $matches[1]
                ]);
            } else {
                $this->logger->warning("❌ Regex does NOT match Spatie text");
                
                // Check what's actually in the text
                $cleanText = preg_replace('/\s+/', ' ', $text);
                $this->logger->debug("Cleaned text sample:", [
                    'sample' => substr($cleanText, 0, 300)
                ]);
            }
        }
        
        // Method 2: Try pdftotext command line (often more reliable)
        $tempFile = tempnam(sys_get_temp_dir(), 'pdf_page_');
        $command = "pdftotext -f $pageNumber -l $pageNumber -layout '" . 
                   escapeshellarg($filePath) . "' '" . escapeshellarg($tempFile) . "' 2>&1";
        exec($command, $output, $returnCode);
        
        if ($returnCode === 0 && file_exists($tempFile)) {
            $cmdText = file_get_contents($tempFile);
            $this->logger->info("pdftotext extracted text (first 500 chars):", [
                'text' => substr($cmdText, 0, 500)
            ]);
            
            // Test the regex
            if (preg_match('/IPPIS\s*Number\s*:\s*(\d{6})/i', $cmdText, $matches)) {
                $this->logger->info("✅ Regex matches pdftotext text!", [
                    'match' => $matches[0],
                    'extracted_id' => $matches[1]
                ]);
            }
            
            unlink($tempFile);
        }
        
    } catch (Exception $e) {
        $this->logger->error("Debug extraction failed", ['error' => $e->getMessage()]);
    }
}

/**
 * Optimized version using spatie/pdf-to-text for faster searching
 * Install first: composer require spatie/pdf-to-text
 */
private function findPageWithIdentifierOptimized($filePath, $identifier) {
    error_log("Using optimized search for identifier [$identifier]");
    
    // Check if spatie/pdf-to-text is available
    if (!class_exists('Spatie\PdfToText\Pdf')) {
        error_log("Spatie PDF-to-text not available, using standard method");
        return $this->findPageWithIdentifier($filePath, $identifier);
    }
    
    $cleanIdentifier = preg_replace('/[^A-Z0-9]/', '', strtoupper($identifier));
    
    try {
        // First, try to get total pages
        $totalPages = $this->getPdfPageCount($filePath);
        if (!$totalPages) {
            $totalPages = 500; // Safe default
        }
        
        error_log("PDF has approximately $totalPages pages");
        
        // Search in batches to be memory efficient
        $batchSize = 20;
        
        for ($startPage = 1; $startPage <= $totalPages; $startPage += $batchSize) {
            $endPage = min($startPage + $batchSize - 1, $totalPages);
            
            error_log("Searching pages $startPage to $endPage");
            
            try {
                $text = (new \Spatie\PdfToText\Pdf())
                    ->setPdf($filePath)
                    ->setOptions(['-f', $startPage, '-l', $endPage, '-layout'])
                    ->text();
                
                // Split by page (form feed character \f)
                $pages = explode("\f", $text);
                
                foreach ($pages as $index => $pageText) {
                    $currentPage = $startPage + $index;
                    $cleanText = preg_replace('/\s+/', ' ', $pageText);
                    
                    // Check all patterns
                    $patterns = [
                        '/IPPIS\s*Number\s*:\s*(\d{6})/i',
                        '/Employee\s*Number\s*:\s*(\d{4,6})/i',
                        '/File\s*Number\s*:\s*([A-Z]*[\.\s]*\d+)/i'
                    ];
                    
                    foreach ($patterns as $pattern) {
                        if (preg_match($pattern, $cleanText, $matches)) {
                            $extractedId = trim($matches[1]);
                            $cleanExtracted = preg_replace('/[^A-Z0-9]/', '', strtoupper($extractedId));
                            
                            if ($cleanExtracted === $cleanIdentifier || $extractedId === $identifier) {
                                error_log("✅ Match found on page $currentPage");
                                return $currentPage;
                            }
                        }
                    }
                    
                    // Direct search as fallback
                    if (strpos($cleanText, $identifier) !== false) {
                        error_log("✅ Direct text match on page $currentPage");
                        return $currentPage;
                    }
                }
                
                // Free memory
                unset($text, $pages);
                gc_collect_cycles();
                
            } catch (\Exception $e) {
                error_log("Warning: Failed batch $startPage-$endPage: " . $e->getMessage());
                continue;
            }
        }
        
        error_log("❌ Identifier not found with optimized search");
        return false;
        
    } catch (\Exception $e) {
        error_log("ERROR: Optimized search failed: " . $e->getMessage());
        return $this->findPageWithIdentifier($filePath, $identifier); // Fallback
    }
}

/**
 * Get PDF page count using command line tools
 */
private function getPdfPageCount($filePath) {
    // Try different command line tools
    $commands = [
        "pdftk '" . escapeshellarg($filePath) . "' dump_data 2>/dev/null | grep NumberOfPages | awk '{print \$2}'",
        "qpdf --show-npages '" . escapeshellarg($filePath) . "' 2>/dev/null",
        "pdfinfo '" . escapeshellarg($filePath) . "' 2>/dev/null | grep Pages: | awk '{print \$2}'"
    ];
    
    foreach ($commands as $command) {
        exec($command, $output, $returnCode);
        if ($returnCode === 0 && isset($output[0]) && is_numeric($output[0])) {
            return (int)$output[0];
        }
    }
    
    return false;
}

/**
 * Helper method to extract a single page from PDF (already correct, just ensuring compatibility)
 */
private function extractPdfPage($filePath, $pageNumber, $identifier) {
    $this->logger->info("Extracting page $pageNumber using pure PHP method");
    
    try {
        // Use FPDI with TCPDF
        require_once __DIR__ . '/../../vendor/tecnickcom/tcpdf/tcpdf.php';
        
        // Try FPDI-TCPDF first
        if (class_exists('setasign\Fpdi\Tcpdf\Fpdi')) {
            $pdf = new \setasign\Fpdi\Tcpdf\Fpdi();
        } 
        // Fallback to regular FPDI
        elseif (class_exists('setasign\Fpdi\Fpdi')) {
            $pdf = new \setasign\Fpdi\Fpdi();
        } else {
            $this->logger->error("FPDI classes not found");
            return false;
        }
        
        // Set source file
        $pageCount = $pdf->setSourceFile($filePath);
        $this->logger->info("PDF has $pageCount pages, extracting page $pageNumber");
        
        if ($pageNumber > $pageCount || $pageNumber < 1) {
            $this->logger->error("Invalid page number: $pageNumber (total pages: $pageCount)");
            return false;
        }
        
        // Import the page
        $templateId = $pdf->importPage($pageNumber);
        $size = $pdf->getTemplateSize($templateId);
        
        // Determine orientation
        $orientation = ($size['width'] > $size['height']) ? 'L' : 'P';
        
        // Create new PDF
        $pdf->AddPage($orientation, [$size['width'], $size['height']]);
        $pdf->useTemplate($templateId);
        
        // Set PDF metadata
        $pdf->SetCreator('UCH Payslip System');
        $pdf->SetAuthor('UCH Ibadan');
        $pdf->SetTitle("Payslip $identifier");
        $pdf->SetSubject("Extracted payslip for staff $identifier");
        
        // Save to temp file - use absolute path
        $tempDir = '/opt/lampp/htdocs/payslip/temp/';
        
        // Ensure temp directory exists and is writable
        if (!file_exists($tempDir)) {
            if (!mkdir($tempDir, 0777, true)) {
                $this->logger->error("Failed to create temp directory: $tempDir");
                // Try system temp as fallback
                $tempDir = sys_get_temp_dir() . '/';
            }
        }
        
        // Check if directory is writable
        if (!is_writable($tempDir)) {
            $this->logger->error("Temp directory not writable: $tempDir");
            // Try to fix permissions
            @chmod($tempDir, 0777);
            if (!is_writable($tempDir)) {
                // Use PHP's temp directory
                $tempDir = sys_get_temp_dir() . '/';
            }
        }
        
        $tempPdfPath = $tempDir . 'payslip_' . $identifier . '_' . time() . '.pdf';
        $this->logger->info("Saving to: $tempPdfPath");
        
        // Output to file
        $pdf->Output($tempPdfPath, 'F');
        
        // Verify the file was created
        if (file_exists($tempPdfPath)) {
            $fileSize = filesize($tempPdfPath);
            $this->logger->info("✅ PDF extracted successfully", [
                'size' => $fileSize,
                'path' => $tempPdfPath
            ]);
            
            if ($fileSize > 0) {
                return $tempPdfPath;
            } else {
                $this->logger->error("Extracted file is empty (0 bytes)");
                @unlink($tempPdfPath);
                return false;
            }
        } else {
            $this->logger->error("File was not created");
            return false;
        }
        
    } catch (Exception $e) {
        $this->logger->error("Extraction failed with exception", [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        return false;
    }
}
// Helper method to find staff email by identifier (IPPIS or File number)
private function findStaffEmail($identifier) {
    // First try IPPIS number
    $query = "SELECT email FROM staff WHERE IppisNo = :identifier LIMIT 1";
    $stmt = $this->db->prepare($query);
    $stmt->bindParam(':identifier', $identifier);
    $stmt->execute();
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($result) {
        return $result['email'];
    }
    
    // If not found, try File number (for GIFMIS)
    $query = "SELECT email FROM staff WHERE IppisNo = :identifier LIMIT 1";
    $stmt = $this->db->prepare($query);
    $stmt->bindParam(':identifier', $identifier);
    $stmt->execute();
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($result) {
        return $result['email'];
    }
    
    return false;
}

// In your Payslip class
public function logEmailSent($payslipId, $staffId, $email, $status, $error = null) {
    $sql = "INSERT INTO payslip_email_log (payslip_id, staff_id, email, status, error_message) 
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute([$payslipId, $staffId, $email, $status, $error]);
}


/**
 * Send email with PDF attachment
 * 
 * @param string $to Recipient email
 * @param string $subject Email subject
 * @param string $message Email body
 * @param string $attachmentPath Full path to PDF file
 * @param string $attachmentName Display name for attachment
 * @param bool $useRealSMTP Whether to use real Gmail SMTP (false for MailHog)
 * @return bool True on success, false on failure
 */
public function sendEmailWithAttachment($to, $subject, $message, $attachmentPath, $attachmentName) {
    require_once APP_ROOT . '/vendor/autoload.php';
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        // ===== cPanel SMTP Configuration =====
        $mail->isSMTP();
        $mail->Host       = 'mail.uch-ibadan.org.ng';  // Your domain's mail server
        $mail->Port       = 465;                      // SSL port (recommended)
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        $mail->SMTPAuth   = true;
        $mail->Username   = 'sendpayslip@uch-ibadan.org.ng'; // Your cPanel email
        // Store password securely (NOT in code)
      

       $mail->Password = $_ENV['PAYSLIP_EMAIL_PASSWORD']; // Recommended

        //$mail->Password   = 'UchItdPayslip!@';     // The password you set
        
        // ===== Email Content =====
        $mail->setFrom('sendpayslip@uch-ibadan.org.ng', 'UCH-Ibadan Payslip Sender');
        $mail->addAddress($to);
        $mail->addReplyTo('itd@uch-ibadan.org.ng', 'IT Department');
        
        // Attachments
        $mail->addAttachment($attachmentPath, $attachmentName);
        
        // Content
        $mail->isHTML(false); // Set to true if you want HTML emails
        $mail->Subject = $subject;
        $mail->Body    = $message;
        
        return $mail->send();
        
    } catch (\Exception $e) {
        error_log("[Payslip Email Error] " . date('Y-m-d H:i:s') . " - " . $e->getMessage());
        return false;
    }
}
    
}