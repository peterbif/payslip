<?php
// LocalPayslipSender.php - Save on localhost
require_once 'config_local.php';
require_once 'DatabaseLocal.php';
require_once 'Logger.php';

class LocalPayslipSender {
    private $db;
    private $logger;
    private $ftp;
    
    public function __construct() {
        // Connect to REMOTE cPanel database
        $this->db = new DatabaseLocal(
            REMOTE_DB_HOST,
            REMOTE_DB_NAME,
            REMOTE_DB_USER,
            REMOTE_DB_PASS
        );
        
        $this->setupLogger();
        $this->checkLocalTools();
    }
    
    private function setupLogger() {
        $logFile = LOCAL_APP_ROOT . '/logs/local_sender.log';
        if (!file_exists(dirname($logFile))) {
            mkdir(dirname($logFile), 0755, true);
        }
        
        $this->logger = function($message, $type = 'INFO') use ($logFile) {
            $timestamp = date('Y-m-d H:i:s');
            $logMessage = "[{$timestamp}] [{$type}] {$message}\n";
            file_put_contents($logFile, $logMessage, FILE_APPEND);
            echo $logMessage;
        };
    }
    
    private function checkLocalTools() {
        $tools = ['pdftotext', 'qpdf', 'pdftk'];
        foreach ($tools as $tool) {
            exec("which $tool 2>/dev/null", $output, $returnCode);
            if ($returnCode !== 0) {
                $this->logger("⚠️ Tool not found: $tool - Install with:");
                if (PHP_OS_FAMILY === 'Linux') {
                    $this->logger("    sudo apt-get install poppler-utils qpdf pdftk");
                } elseif (PHP_OS_FAMILY === 'Darwin') {
                    $this->logger("    brew install poppler qpdf");
                }
            } else {
                $this->logger("✅ Tool available: $tool");
            }
        }
    }
    
    /**
     * Get pending payslips from remote database
     */
    public function getPendingPayslips($limit = 20) {
        $query = "SELECT 
                    up.Id as payslip_id,
                    up.Doc_Upload,
                    up.Year,
                    up.Month,
                    s.Email,
                    s.FirstName,
                    s.IppisNo,
                    s.FileNo
                  FROM upload_payslip up
                  INNER JOIN staff s ON (s.IppisNo = :identifier OR s.FileNo = :identifier)
                  WHERE up.Id NOT IN (
                      SELECT payslip_id 
                      FROM payslip_email_log 
                      WHERE status = 'success'
                  )
                  ORDER BY up.Year DESC, up.Month DESC
                  LIMIT :limit";
        
        // You'll need to run this for each identifier
        // Or modify to get all pending
        return [];
    }
    
    /**
     * Get payslips for specific identifier
     */
    public function getPayslipsByIdentifier($identifier, $limit = 10) {
        $query = "SELECT 
                    up.Id as payslip_id,
                    up.Doc_Upload as remote_path,
                    up.Doc_Name,
                    up.Year,
                    up.Month,
                    c.Cat_Name as category,
                    sc.Sub_Cat_Name as subcategory,
                    s.Email,
                    s.FirstName,
                    s.IppisNo,
                    s.FileNo
                  FROM upload_payslip up
                  LEFT JOIN category c ON up.Cat_Id = c.Id
                  LEFT JOIN subcategory sc ON up.Sub_Cat_Id = sc.Id
                  INNER JOIN staff s ON (s.IppisNo = :identifier OR s.FileNo = :identifier)
                  WHERE up.Id NOT IN (
                      SELECT payslip_id 
                      FROM payslip_email_log 
                      WHERE status = 'success' 
                      AND identifier = :identifier
                  )
                  ORDER BY up.Year DESC, up.Month DESC
                  LIMIT :limit";
        
        try {
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':identifier', $identifier);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (Exception $e) {
            $this->logger("Database error: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Process and send a single payslip
     */
    public function sendPayslip($payslipData, $identifier) {
        $payslipId = $payslipData['payslip_id'];
        $remotePath = $payslipData['remote_path'];
        $email = $payslipData['Email'];
        $name = $payslipData['FirstName'];
        $year = $payslipData['Year'];
        $month = $payslipData['Month'];
        
        $this->logger("Processing payslip {$payslipId} for {$name} ({$identifier})");
        
        // 1. Download PDF from cPanel
        $localPdfPath = $this->downloadPdf($remotePath, $payslipId);
        if (!$localPdfPath) {
            return "Failed to download PDF";
        }
        
        // 2. Find page with identifier
        $pageNumber = $this->findPage($localPdfPath, $identifier);
        if ($pageNumber === false) {
            $this->cleanupFile($localPdfPath);
            return "Identifier {$identifier} not found in PDF";
        }
        
        // 3. Extract the page
        $extractedPath = $this->extractPage($localPdfPath, $pageNumber, $identifier);
        if (!$extractedPath) {
            $this->cleanupFile($localPdfPath);
            return "Failed to extract page";
        }
        
        // 4. Send email
        $result = $this->sendEmail($email, $name, $extractedPath, $identifier, $month, $year);
        
        // 5. Log success on remote database
        if ($result === true) {
            $this->logSuccess($payslipId, $identifier, $email, $month, $year);
        }
        
        // 6. Cleanup
        $this->cleanupFile($localPdfPath);
        $this->cleanupFile($extractedPath);
        
        return $result === true ? true : "Email failed: " . $result;
    }
    
    /**
     * Download PDF from cPanel to localhost
     */
    private function downloadPdf($remotePath, $payslipId) {
        $filename = basename($remotePath);
        $localPath = LOCAL_TEMP_DIR . '/payslip_' . $payslipId . '_' . $filename;
        
        $this->logger("Downloading: {$filename}");
        
        // Method 1: Try FTP
        if ($this->downloadViaFtp($filename, $localPath)) {
            return $localPath;
        }
        
        // Method 2: Try SSH/SCP (if you have SSH access)
        if ($this->downloadViaScp($filename, $localPath)) {
            return $localPath;
        }
        
        // Method 3: Use cPanel API or direct download link
        $this->logger("⚠️ Manual download needed: {$filename}");
        $this->logger("   Download from: https://payslip.uch-ibadan.org.ng/admin/uploads/payslips/{$filename}");
        $this->logger("   Save to: {$localPath}");
        
        return file_exists($localPath) ? $localPath : false;
    }
    
    private function downloadViaFtp($filename, $localPath) {
        try {
            $ftp = ftp_connect(FTP_HOST);
            if (!$ftp) return false;
            
            if (!@ftp_login($ftp, FTP_USER, FTP_PASS)) {
                ftp_close($ftp);
                return false;
            }
            
            ftp_pasv($ftp, true); // Enable passive mode
            
            $remoteFile = REMOTE_UPLOADS_PATH . $filename;
            
            if (ftp_get($ftp, $localPath, $remoteFile, FTP_BINARY)) {
                ftp_close($ftp);
                $this->logger("✅ Downloaded via FTP: {$filename}");
                return true;
            }
            
            ftp_close($ftp);
            return false;
        } catch (Exception $e) {
            $this->logger("FTP error: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }
    
    private function downloadViaScp($filename, $localPath) {
        // Only works if you have SSH access
        $remoteFile = REMOTE_UPLOADS_PATH . $filename;
        $command = "scp " . FTP_USER . "@" . FTP_HOST . ":{$remoteFile} {$localPath} 2>&1";
        
        exec($command, $output, $returnCode);
        
        if ($returnCode === 0 && file_exists($localPath)) {
            $this->logger("✅ Downloaded via SCP: {$filename}");
            return true;
        }
        
        return false;
    }
    
    /**
     * Find page using local pdftotext
     */
    private function findPage($pdfPath, $identifier) {
        $this->logger("Searching for identifier: {$identifier}");
        
        $tempFile = tempnam(LOCAL_TEMP_DIR, 'pdf_text_');
        $command = "pdftotext -layout \"{$pdfPath}\" \"{$tempFile}\" 2>&1";
        
        exec($command, $output, $returnCode);
        
        if ($returnCode !== 0) {
            $this->logger("pdftotext failed: " . implode("\n", $output), 'ERROR');
            unlink($tempFile);
            return false;
        }
        
        if (!file_exists($tempFile)) {
            $this->logger("Text file not created", 'ERROR');
            return false;
        }
        
        $text = file_get_contents($tempFile);
        unlink($tempFile);
        
        if (empty($text)) {
            $this->logger("No text extracted from PDF", 'ERROR');
            return false;
        }
        
        // Split by pages
        $pages = explode("\f", $text);
        $this->logger("Found " . count($pages) . " pages in PDF");
        
        foreach ($pages as $index => $pageText) {
            $pageNo = $index + 1;
            
            // Try different patterns
            $patterns = [
                '/IPPIS\s*Number\s*:\s*' . preg_quote($identifier, '/') . '/i',
                '/\b' . preg_quote($identifier, '/') . '\b/',
                '/Employee.*' . preg_quote($identifier, '/') . '/i'
            ];
            
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $pageText)) {
                    $this->logger("✅ Found on page {$pageNo}");
                    return $pageNo;
                }
            }
            
            // Also try simple string search
            if (strpos($pageText, $identifier) !== false) {
                $this->logger("✅ Found (direct match) on page {$pageNo}");
                return $pageNo;
            }
        }
        
        $this->logger("❌ Identifier not found in any page", 'ERROR');
        return false;
    }
    
    /**
     * Extract single page using local tools
     */
    private function extractPage($pdfPath, $pageNumber, $identifier) {
        $outputPath = LOCAL_TEMP_DIR . "/payslip_extracted_{$identifier}.pdf";
        
        // Try qpdf first
        $command = "qpdf \"{$pdfPath}\" --pages . {$pageNumber} -- \"{$outputPath}\" 2>&1";
        exec($command, $output, $returnCode);
        
        if ($returnCode === 0 && file_exists($outputPath) && filesize($outputPath) > 0) {
            $this->logger("✅ Extracted page with qpdf");
            return $outputPath;
        }
        
        // Try pdftk
        $command = "pdftk \"{$pdfPath}\" cat {$pageNumber} output \"{$outputPath}\" 2>&1";
        exec($command, $output, $returnCode);
        
        if ($returnCode === 0 && file_exists($outputPath) && filesize($outputPath) > 0) {
            $this->logger("✅ Extracted page with pdftk");
            return $outputPath;
        }
        
        $this->logger("❌ Page extraction failed", 'ERROR');
        return false;
    }
    
    /**
     * Send email using cPanel SMTP
     */
    private function sendEmail($to, $name, $attachmentPath, $identifier, $month, $year) {
        $this->logger("Sending email to: {$to}");
        
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        
        try {
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->Port = SMTP_PORT;
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USER;
            $mail->Password = SMTP_PASS;
            
            $mail->setFrom(SMTP_USER, 'UCH Payslip System');
            $mail->addAddress($to, $name);
            $mail->addReplyTo('itd@uch-ibadan.org.ng', 'IT Department');
            
            $mail->addAttachment($attachmentPath, "payslip_{$month}_{$year}_{$identifier}.pdf");
            
            $subject = "Payslip {$identifier} for {$month} {$year}";
            $greeting = !empty($name) ? "Dear {$name}" : "Dear Staff";
            
            $mail->Subject = $subject;
            $mail->Body = "{$greeting},\n\nPlease find attached your payslip for {$month} {$year}.\n\nBest regards,\n\nFinance and Accounts Department\nUCH, Ibadan.\n\nPowered By Information Technology Department.\nUCH, Ibadan.";
            
            if ($mail->send()) {
                $this->logger("✅ Email sent successfully");
                return true;
            } else {
                $this->logger("❌ Email sending failed: " . $mail->ErrorInfo, 'ERROR');
                return $mail->ErrorInfo;
            }
        } catch (Exception $e) {
            $this->logger("❌ Email exception: " . $e->getMessage(), 'ERROR');
            return $e->getMessage();
        }
    }
    
    /**
     * Log success on remote database
     */
    private function logSuccess($payslipId, $identifier, $email, $month, $year) {
        $query = "INSERT INTO payslip_email_log 
                  (payslip_id, staff_id, email, status, month, year, identifier, sent_at) 
                  VALUES (?, ?, ?, 'success', ?, ?, ?, NOW())";
        
        try {
            // First get staff_id
            $staffQuery = "SELECT Id FROM staff WHERE Email = ? OR IppisNo = ? OR FileNo = ? LIMIT 1";
            $stmt = $this->db->prepare($staffQuery);
            $stmt->execute([$email, $identifier, $identifier]);
            $staff = $stmt->fetch();
            
            $staffId = $staff ? $staff['Id'] : null;
            
            // Insert log
            $stmt = $this->db->prepare($query);
            $stmt->execute([$payslipId, $staffId, $email, $month, $year, $identifier]);
            
            $this->logger("✅ Success logged to database");
            return true;
        } catch (Exception $e) {
            $this->logger("❌ Database log error: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }
    
    private function cleanupFile($path) {
        if (file_exists($path)) {
            @unlink($path);
        }
    }
    
    /**
     * Test connection to remote database
     */
    public function testConnection() {
        try {
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM upload_payslip");
            $result = $stmt->fetch();
            $this->logger("✅ Database connection successful. Payslips in DB: " . $result['count']);
            return true;
        } catch (Exception $e) {
            $this->logger("❌ Database connection failed: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }
}