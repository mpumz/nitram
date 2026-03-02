-- Create contributions table
CREATE TABLE IF NOT EXISTS `contributions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `payee_id` int(11) NOT NULL,
  `payee_type` enum('warvet','beneficiary') NOT NULL,
  `payee_name` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `contribution_date` date NOT NULL,
  `payment_method` enum('cash','bank_transfer','check','mobile_money') NOT NULL,
  `description` text DEFAULT NULL,
  `created_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_date` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `created_by` varchar(100) DEFAULT NULL,
  `updated_by` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_payee` (`payee_id`, `payee_type`),
  KEY `idx_contribution_date` (`contribution_date`),
  KEY `idx_created_date` (`created_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert some sample data for testing
INSERT INTO `contributions` (`payee_id`, `payee_type`, `payee_name`, `amount`, `contribution_date`, `payment_method`, `description`, `created_by`) VALUES
(1, 'warvet', 'John Doe', 5000.00, '2024-06-10', 'bank_transfer', 'Monthly contribution', 'admin'),
(2, 'beneficiary', 'Jane Smith', 3000.00, '2024-06-11', 'cash', 'Emergency support', 'admin'),
(3, 'warvet', 'Bob Johnson', 7500.00, '2024-06-12', 'check', 'Annual contribution', 'admin'),
(4, 'warvet', 'Alice Brown', 4500.00, '2024-06-13', 'mobile_money', 'Monthly support', 'admin'),
(5, 'beneficiary', 'Charlie Wilson', 2000.00, '2024-06-14', 'cash', 'Food assistance', 'admin');
