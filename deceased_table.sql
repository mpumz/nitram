-- Create deceased table for tracking deceased warvets and beneficiaries
CREATE TABLE IF NOT EXISTS `deceased` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `originalId` int(11) NOT NULL,
  `type` enum('warvet','beneficiary') NOT NULL,
  `markedBy` varchar(255) NOT NULL,
  `dateMarked` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `originalId_type` (`originalId`, `type`),
  KEY `type` (`type`),
  KEY `dateMarked` (`dateMarked`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
