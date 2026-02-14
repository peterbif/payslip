<?php
require_once '/opt/lampp/htdocs/payslip-app/vendor/autoload.php';
require_once 'Admin.php';

use Smalot\PdfParser\Parser;
use setasign\Fpdi\Fpdi;

class Payslip {
    private $db;

    public function __construct() {
        $this->db = new Database();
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
public function uploadPayslip($categoryId, $subCategoryId, $year, $month, $docPath, $docName) {
    // Check for duplicate
    if ($this->payslipExists($docName, $year, $month, $categoryId, $subCategoryId)) {
        return "duplicate";
    }

    $query = "INSERT INTO upload_payslip 
             (Cat_Id, Sub_Cat_Id, Year, Month, Doc_Upload, Doc_Name) 
             VALUES (:cat_id, :sub_cat_id, :year, :month, :doc_upload, :doc_name)";

    try {
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':cat_id', $categoryId, PDO::PARAM_INT);
        $stmt->bindParam(':sub_cat_id', $subCategoryId, PDO::PARAM_INT);
        $stmt->bindParam(':year', $year);
        $stmt->bindParam(':month', $month);
        $stmt->bindParam(':doc_upload', $docPath);
        $stmt->bindParam(':doc_name', $docName);
        
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Payslip upload error: " . $e->getMessage());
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
    
    $stmt = $this->conn->prepare($query);
    $stmt->bindParam(':cat_id', $categoryId, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

public function deletePayslip($id) {
    $query = "DELETE FROM upload_payslip WHERE Id = ?";
    $stmt = $this->db->prepare($query);
    return $stmt->execute([$id]);
}



public function sendIndividualPayslip($year, $month, $category, $subcategory, $identifier) {
    // 1. Find the uploaded document
    $document = $this->findPayslipDocument($year, $month, $category, $subcategory);
    if (!$document) {
        error_log("Payslip document not found for $year/$month");
        return "No payslip document found for the selected criteria.";
    }

    // 2. Find the page with the identifier
    $pageNumber = $this->findPageWithIdentifier($document['Doc_Upload'], $identifier);
    if ($pageNumber === false) {
        error_log("No payslip found for identifier: $identifier");
        return "No payslip found for the provided IPPIS/File number in the document.";
    }

    // 3. Extract the specific page
    $tempPdfPath = $this->extractPdfPage($document['Doc_Upload'], $pageNumber, $identifier);
    if (!$tempPdfPath) {
        error_log("Failed to extract PDF page for $identifier");
        return "Failed to extract the payslip page.";
    }

    // 4. Find staff details (UPDATED to get first name)
    $staffData = $this->findStaffDetails($identifier); // New method
    if (!$staffData || !$staffData['email']) {
        unlink($tempPdfPath);
        error_log("No staff found for identifier: $identifier");
        return "No staff found with the provided IPPIS/File number.";
    }

    // 5. Prepare email content (NOW WITH FIRST NAME)
    $subject = "Payslip $identifier for $month $year";
    $greeting = isset($staffData['FirstName']) ? "Dear {$staffData['FirstName']}" : "Dear Staff";
    $body = "$greeting,\n\nPlease find attached your payslip for $month $year.\n\nBest regards,\n\nFinance and Accounts Department\nUCH, Ibadan.\n\nPowered By Information Technology Department.\nUCH, Ibadan.";
    $filename = "payslip_".preg_replace('/[^a-zA-Z0-9]/', '', $month)."_$year.pdf";

    // 6. Send email
    $result = $this->sendEmailWithAttachment(
        $staffData['email'],
        $subject,
        $body,
        $tempPdfPath,
        $filename,
        false // ← Change to TRUE for production
    );

    // Clean up temp file
    unlink($tempPdfPath);

    return $result ? true : "Failed to send email. Check error logs.";
}

/**
 * Find staff details by identifier (IPPIS or File number)
 * @param string $identifier IPPIS or File number
 * @return array|false Staff data or false if not found
 */
private function findStaffDetails($identifier) {
    // First try IPPIS number
    $query = "SELECT FirstName, Email as email FROM staff WHERE IppisNo = :identifier LIMIT 1";
    $stmt = $this->db->prepare($query);
    $stmt->bindParam(':identifier', $identifier);
    $stmt->execute();
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($result) {
        return $result;
    }
    
    // If not found, try File number (for GIFMIS)
    $query = "SELECT FirstName, Email as email FROM staff WHERE file_number = :identifier LIMIT 1";
    $stmt = $this->db->prepare($query);
    $stmt->bindParam(':identifier', $identifier);
    $stmt->execute();
    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
// Helper method to find the payslip document
public function findPayslipDocument($year, $month, $category, $subcategory) {
    // Use absolute path instead of relative path
    $uploadBase = __DIR__ . '/../../admin/uploads/payslips/'; // Adjusted path
    
    // Your existing query to find the document
    $query = "SELECT Doc_Upload FROM upload_payslip 
              WHERE Year = ? AND Month = ? AND Cat_Id = ? AND Sub_Cat_Id = ?";
    $stmt = $this->db->prepare($query);
    $stmt->execute([$year, $month, $category, $subcategory]);
    $document = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$document) {
        return false;
    }
    
    // Verify the file exists at the correct location
    $filepath = realpath($uploadBase . basename($document['Doc_Upload']));
    if (!file_exists($filepath)) {
        error_log("Payslip file not found at: " . $filepath);
        return false;
    }
    
    // Update the document path to absolute path
    $document['Doc_Upload'] = $filepath;
    return $document;
}

// Helper method to find the page with the identifier
private function findPageWithIdentifier($filePath, $identifier) {
    $parser = new Parser();
    $pdf = $parser->parseFile($filePath);
    $pages = $pdf->getPages();
    
    foreach ($pages as $pageIndex => $page) {
        $text = $page->getText();
        
        // Search for IPPIS number pattern (adjust based on your document format)
        if (preg_match('/IPPIS\s*Number:\s*' . preg_quote($identifier, '/') . '/i', $text) || 
            preg_match('/File\s*Number:\s*' . preg_quote($identifier, '/') . '/i', $text)) {
            return $pageIndex + 1; // Pages are 1-indexed
        }
    }
    
    return false;
}

// Helper method to extract a single page from PDF
private function extractPdfPage($filePath, $pageNumber, $identifier) {
    // 1. First verify the input file exists (using correct parameter name $filePath)
    if (!file_exists($filePath)) {
        error_log("PDF file not found for extraction: " . $filePath);
        return false;
    }

    try {
        // 2. Create temp directory if it doesn't exist
        $tempDir = __DIR__ . '/../../temp/';

        if (!file_exists($tempDir)) {
            if (!mkdir($tempDir, 0755, true)) {
                throw new Exception("Failed to create temp directory");
            }
        }

        // 3. Verify temp directory is writable
        if (!is_writable($tempDir)) {
            throw new Exception("Temp directory not writable");
        }

        // 4. Initialize FPDI
        $pdf = new \setasign\Fpdi\Fpdi();
        
        // 5. Set source file and validate page number
        $pageCount = $pdf->setSourceFile($filePath);
        
        if ($pageNumber < 1 || $pageNumber > $pageCount) {
            throw new Exception("Invalid page number: $pageNumber (document has $pageCount pages)");
        }

        // 6. Import the specific page
        $templateId = $pdf->importPage($pageNumber);
        $pdf->AddPage();
        $pdf->useTemplate($templateId);

        // 7. Generate unique output filename
        $tempPdfPath = $tempDir . 'payslip_' . $identifier . '_' . time() . '.pdf';
        
        // 8. Save the extracted page
        $pdf->Output($tempPdfPath, 'F');

        // 9. Verify the output file was created
        if (!file_exists($tempPdfPath)) {
            throw new Exception("Failed to create output file");
        }

        return $tempPdfPath;
    } catch (\Exception $e) {
        error_log("PDF extraction error: " . $e->getMessage());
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
    $query = "SELECT email FROM staff WHERE file_number = :identifier LIMIT 1";
    $stmt = $this->db->prepare($query);
    $stmt->bindParam(':identifier', $identifier);
    $stmt->execute();
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($result) {
        return $result['email'];
    }
    
    return false;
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
        $mail->Password = getenv('PAYSLIP_EMAIL_PASSWORD'); // Recommended
        // $mail->Password   = 'your-actual-email-password';     // The password you set
        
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