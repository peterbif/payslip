
    <style>
          /* Footer Styles */
        .admin-footer {
            margin-top: auto;
            padding: 1.5rem 1rem;
            background: var(--card-bg);
            border-top: 1px solid var(--border-color);
            color: var(--text-secondary);
            font-size: 0.875rem;
            text-align: center;
            transition: all var(--transition);
        }

        .admin-footer .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.75rem;
        }

        .admin-footer .footer-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            color: var(--text-primary);
        }

        .admin-footer .footer-brand img {
            width: 24px;
            height: 24px;
            border-radius: 4px;
        }

        .admin-footer .footer-info {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
            gap: 1.5rem;
        }

        .admin-footer .footer-divider {
            color: var(--text-muted);
            opacity: 0.5;
        }

        .admin-footer .version-badge {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.5px;
            box-shadow: 0 2px 8px rgba(14, 167, 91, 0.2);
        }

        .admin-footer .footer-links {
            display: flex;
            gap: 1.5rem;
            margin-top: 0.5rem;
        }

        .admin-footer .footer-links a {
            color: var(--text-secondary);
            text-decoration: none;
            transition: color 0.2s;
            font-size: 0.8rem;
        }

        .admin-footer .footer-links a:hover {
            color: var(--primary-color);
        }

        /* Mobile toggle */
        .mobile-toggle {
            display: none;
            position: fixed;
            top: 1rem;
            left: 1rem;
            z-index: 1002;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 8px;
            width: 44px;
            height: 44px;
            font-size: 1.3rem;
        }

        /* Responsive Footer */
        @media (max-width: 768px) {
            .admin-footer {
                padding: 1rem 0.75rem;
            }
            
            .admin-footer .footer-content {
                gap: 0.5rem;
            }
            
            .admin-footer .footer-info {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .admin-footer .footer-divider {
                display: none;
            }
            
            .admin-footer .footer-links {
                flex-wrap: wrap;
                justify-content: center;
                gap: 1rem;
            }
            
            .admin-footer .version-badge {
                margin-top: 0.25rem;
            }
        }

        @media (max-width: 576px) {
            .admin-footer {
                font-size: 0.8rem;
                padding: 0.75rem 0.5rem;
            }
            
            .admin-footer .footer-brand {
                flex-direction: column;
                gap: 5px;
            }
            
            .admin-footer .footer-links {
                gap: 0.75rem;
            }
        }

        /* Mobile adjustments */
        @media (max-width: 992px) {
            body {
                flex-direction: column;
            }
            
            .sidebar {
                transform: translateX(-100%);
                width: 280px !important;
                z-index: 1001;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content-wrapper {
                margin-left: 0 !important;
                width: 100%;
            }
            
            .mobile-toggle {
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .content-area {
                padding-top: 4rem;
            }
        }

        /* Print styles */
        @media print {
            .admin-footer {
                display: none !important;
            }
        }
    </style>
    
    <!-- Footer -->
    <footer class="admin-footer mt-auto">
        <div class="footer-content">
            <div class="footer-brand">
                <img src="../img/UCHLOGO.png" alt="UCH Logo">
                <span>University College Hospital, Ibadan</span>
            </div>
            
            <div class="footer-info">
                <span>Developed by IT Department</span>
                <span class="footer-divider">•</span>
                <span>Payslip Management System</span>
                <span class="footer-divider">•</span>
                <span class="version-badge">v2.17</span>
                <span class="footer-divider">•</span>
                <span><?= date('Y') ?> © All rights reserved</span>
            </div>
        </div>
    </footer>
</body>
</html>